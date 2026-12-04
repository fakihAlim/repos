<?php

namespace App\Http\Controllers;

use App\Models\Certificate;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class CertificateController extends Controller
{
    public function verify(string $uuid): View
    {
        $certificate = Certificate::query()
            ->with(['submission', 'issuedTo', 'issuedBy'])
            ->where('uuid', $uuid)
            ->first();

        return view('certificates.verify', [
            'certificate' => $certificate,
            'searchedUuid' => $uuid,
        ]);
    }

    public function download(Certificate $certificate): StreamedResponse
    {
        $certificate->load('submission');
        Gate::authorize('download', $certificate);

        $disk = Storage::disk(config('repository.storage_disk', 'private'));
        abort_unless($disk->exists($certificate->file_path), 404);

        $safeFileName = 'Surat-Keterangan-'.preg_replace('/[^A-Za-z0-9\-]/', '-', $certificate->certificate_number).'.pdf';

        activity('certificate')
            ->causedBy(request()->user())
            ->performedOn($certificate)
            ->withProperties(['certificate_number' => $certificate->certificate_number, 'ip' => request()->ip()])
            ->log('Mengunduh PDF Surat Keterangan');

        return $disk->download($certificate->file_path, $safeFileName, [
            'Content-Type' => 'application/pdf',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }
}
