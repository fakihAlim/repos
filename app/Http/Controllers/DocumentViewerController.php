<?php

namespace App\Http\Controllers;

use App\Enums\AccessLevel;
use App\Models\DocumentFile;
use App\Services\DocumentRenderingService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\URL;
use Illuminate\View\View;

class DocumentViewerController extends Controller
{
    public function show(Request $request, DocumentFile $documentFile): View
    {
        $documentFile->load('submission.author');

        Gate::authorize('viewContent', $documentFile);

        if ($documentFile->access_level === AccessLevel::StaffOnly && $request->user()) {
            activity()
                ->causedBy($request->user())
                ->performedOn($documentFile)
                ->withProperties([
                    'submission_uuid' => $documentFile->submission->uuid,
                    'section' => $documentFile->section_type->value,
                    'ip' => $request->ip(),
                ])
                ->log('Mengakses dokumen berstatus khusus petugas');
        }

        $ttl = (int) config('repository.signed_url_ttl_seconds', 60);
        $totalPages = max(1, (int) $documentFile->page_count);
        $preloadCount = min(15, $totalPages);
        $signedPageUrls = [];
        $sid = $this->sessionBindingToken($request);

        for ($p = 1; $p <= $preloadCount; $p++) {
            $signedPageUrls[$p] = URL::temporarySignedRoute(
                'documents.page',
                now()->addSeconds($ttl),
                [
                    'documentFile' => $documentFile->uuid,
                    'page' => $p,
                    'sid' => $sid,
                ]
            );
        }

        return view('viewer.show', [
            'documentFile' => $documentFile,
            'submission' => $documentFile->submission,
            'signedPageUrls' => $signedPageUrls,
            'signEndpoint' => route('documents.sign-page', ['documentFile' => $documentFile->uuid]),
            'totalPages' => $totalPages,
        ]);
    }

    public function signPage(Request $request, DocumentFile $documentFile): JsonResponse
    {
        $documentFile->load('submission');
        Gate::authorize('viewContent', $documentFile);

        $page = max(1, (int) $request->integer('page', 1));
        if ($documentFile->page_count > 0 && $page > $documentFile->page_count) {
            abort(404);
        }

        $ttl = (int) config('repository.signed_url_ttl_seconds', 60);
        $signedUrl = URL::temporarySignedRoute(
            'documents.page',
            now()->addSeconds($ttl),
            [
                'documentFile' => $documentFile->uuid,
                'page' => $page,
                'sid' => $this->sessionBindingToken($request),
            ]
        );

        return response()->json([
            'url' => $signedUrl,
            'page' => $page,
            'total_pages' => max(1, (int) $documentFile->page_count),
        ]);
    }

    public function streamPage(
        Request $request,
        DocumentFile $documentFile,
        int $page,
        DocumentRenderingService $renderingService
    ): Response {
        $documentFile->load('submission');
        Gate::authorize('viewContent', $documentFile);

        $providedSid = (string) $request->query('sid', '');
        if ($providedSid === '' || ! hash_equals($this->sessionBindingToken($request), $providedSid)) {
            abort(403, 'Token sesi dokumen tidak valid.');
        }

        if ($page < 1 || ($documentFile->page_count > 0 && $page > $documentFile->page_count)) {
            abort(404);
        }

        $webpBytes = $renderingService->renderWatermarkedPage(
            $documentFile,
            $page,
            $request->user(),
            (string) $request->ip()
        );

        return response($webpBytes, 200, [
            'Content-Type' => 'image/webp',
            'Cache-Control' => 'no-store, no-cache, must-revalidate, private, max-age=0',
            'Pragma' => 'no-cache',
            'X-Content-Type-Options' => 'nosniff',
            'X-Total-Pages' => (string) max(1, (int) $documentFile->fresh()->page_count),
        ]);
    }

    private function sessionBindingToken(Request $request): string
    {
        $sessionId = '';
        if ($request->hasSession()) {
            if (! $request->session()->has('_viewer_sid')) {
                $request->session()->put('_viewer_sid', true);
            }
            $sessionId = $request->session()->getId();
        }

        if ($sessionId === '') {
            $sessionId = 'stateless:'.($request->user()?->id ?? $request->ip());
        }

        return substr(hash_hmac('sha256', $sessionId, (string) config('app.key')), 0, 16);
    }
}
