<?php

namespace App\Http\Controllers;

use App\Enums\AccessLevel;
use App\Enums\SubmissionStatus;
use App\Enums\SubmissionType;
use App\Models\DocumentFile;
use App\Models\Faculty;
use App\Models\PortalSetting;
use App\Models\Submission;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class PublicRepositoryController extends Controller
{
    public function index(Request $request): View
    {
        $search = trim((string) $request->query('q', ''));
        $type = (string) $request->query('type', '');
        $year = $request->integer('year') ?: null;
        $fakultas = trim((string) $request->query('fakultas', ''));
        $prodi = trim((string) $request->query('prodi', ''));
        $sort = (string) $request->query('sort', 'latest');

        $isDefaultHome = $search === ''
            && $type === ''
            && $year === null
            && $fakultas === ''
            && $prodi === ''
            && $sort === 'latest'
            && (int) $request->query('page', 1) === 1;

        if ($isDefaultHome) {
            $submissions = Cache::remember('repository:home:latest:page1', 120, function () {
                return Submission::query()
                    ->published()
                    ->with(['author:id,name,nim_nidn,prodi,fakultas'])
                    ->latest('published_at')
                    ->paginate(5);
            });
        } else {
            $query = Submission::query()
                ->published()
                ->with(['author:id,name,nim_nidn,prodi,fakultas'])
                ->search($search);

            if ($type !== '' && SubmissionType::tryFrom($type)) {
                $query->where('type', $type);
            }

            if ($year !== null) {
                $query->where('year', $year);
            }

            if ($fakultas !== '') {
                $query->whereHas('author', fn ($q) => $q->where('fakultas', $fakultas));
            }

            if ($prodi !== '') {
                $query->whereHas('author', fn ($q) => $q->where('prodi', $prodi));
            }

            match ($sort) {
                'year_desc' => $query->orderByDesc('year')->latest('published_at'),
                'year_asc' => $query->orderBy('year')->latest('published_at'),
                'title_asc' => $query->orderBy('title'),
                default => $query->latest('published_at'),
            };

            $submissions = $query->paginate(5)->withQueryString();
        }

        $facets = Cache::remember('repository:public:facets', 300, function () {
            $base = Submission::query()->published();

            $years = (clone $base)
                ->select('year')
                ->distinct()
                ->orderByDesc('year')
                ->pluck('year');

            $typeCounts = (clone $base)
                ->selectRaw('type, COUNT(*) as total')
                ->groupBy('type')
                ->pluck('total', 'type');

            $facultyCounts = Submission::query()
                ->published()
                ->join('users', 'submissions.author_id', '=', 'users.id')
                ->whereNotNull('users.fakultas')
                ->selectRaw('users.fakultas, COUNT(*) as total')
                ->groupBy('users.fakultas')
                ->pluck('total', 'users.fakultas');

            $prodis = Submission::query()
                ->published()
                ->join('users', 'submissions.author_id', '=', 'users.id')
                ->whereNotNull('users.prodi')
                ->select('users.prodi')
                ->distinct()
                ->orderBy('users.prodi')
                ->pluck('users.prodi');

            return [
                'years' => $years,
                'typeCounts' => $typeCounts,
                'totalPublished' => (int) $typeCounts->sum(),
                'facultyCounts' => $facultyCounts,
                'prodis' => $prodis,
            ];
        });

        $managedFaculties = Cache::remember('repository:portal:faculties', 300, function () {
            return Faculty::query()
                ->where('is_active', true)
                ->orderBy('sort_order')
                ->orderBy('name')
                ->get();
        });

        $facultyNames = $managedFaculties->pluck('name')
            ->merge($facets['facultyCounts']->keys())
            ->unique()
            ->values();

        return view('public.index', [
            'portal' => PortalSetting::current(),
            'submissions' => $submissions,
            'years' => $facets['years'],
            'typeCounts' => $facets['typeCounts'],
            'totalPublished' => $facets['totalPublished'],
            'facultyCounts' => $facets['facultyCounts'],
            'managedFaculties' => $managedFaculties,
            'facultyNames' => $facultyNames,
            'prodis' => $facets['prodis'],
            'search' => $search,
            'selectedType' => $type,
            'selectedYear' => $year,
            'selectedFakultas' => $fakultas,
            'selectedProdi' => $prodi,
            'selectedSort' => $sort,
        ]);
    }

    public function show(Submission $submission): View
    {
        Gate::authorize('view', $submission);

        $submission = Cache::remember("repository:work:{$submission->uuid}", 120, function () use ($submission) {
            return Submission::query()
                ->with(['author', 'files'])
                ->findOrFail($submission->id);
        });

        $publicPdfUrl = null;
        if ($submission->status === SubmissionStatus::Published) {
            $firstPublicFile = $submission->files->first(
                fn (DocumentFile $file): bool => $file->access_level === AccessLevel::Public
            );

            if ($firstPublicFile) {
                $publicPdfUrl = route('works.public-pdf', [
                    'submission' => $submission->uuid,
                    'documentFile' => $firstPublicFile->uuid,
                ]);
            }
        }

        $relatedWorks = Submission::query()
            ->published()
            ->with('author:id,name,prodi')
            ->where('id', '!=', $submission->id)
            ->where(function ($q) use ($submission): void {
                $q->where('type', $submission->type->value);
                if ($submission->author?->prodi) {
                    $q->orWhereHas('author', fn ($aq) => $aq->where('prodi', $submission->author->prodi));
                }
            })
            ->latest('published_at')
            ->limit(4)
            ->get();

        return view('public.show', [
            'portal' => PortalSetting::current(),
            'submission' => $submission,
            'publicPdfUrl' => $publicPdfUrl,
            'relatedWorks' => $relatedWorks,
        ]);
    }

    public function publicPdf(Submission $submission, DocumentFile $documentFile): StreamedResponse
    {
        abort_if($documentFile->submission_id !== $submission->id, 404);
        Gate::authorize('downloadPublicPdf', $documentFile);

        $disk = Storage::disk($documentFile->storage_disk);
        abort_unless($disk->exists($documentFile->stored_path), 404);

        return $disk->response($documentFile->stored_path, $documentFile->original_name, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'inline; filename="'.addslashes($documentFile->original_name).'"',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    public function faq(): View
    {
        return view('public.faq', [
            'portal' => PortalSetting::current(),
        ]);
    }

    public function contact(): View
    {
        return view('public.contact', [
            'portal' => PortalSetting::current(),
        ]);
    }

    public function bannerImage(): StreamedResponse
    {
        $portal = PortalSetting::current();
        $path = (string) ($portal->banner_image_path ?? '');
        abort_if($path === '' || ! Storage::disk('public')->exists($path), 404);

        return Storage::disk('public')->response($path, null, [
            'Cache-Control' => 'public, max-age=3600',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }
}
