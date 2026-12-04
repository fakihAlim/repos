<?php

namespace App\Services;

use App\Models\Submission;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class PdfSecurityValidator
{
    public function validateAndStore(UploadedFile $file, Submission $submission, string $field = 'file'): array
    {
        if (! $file->isValid()) {
            throw ValidationException::withMessages([
                $field => 'File unggahan tidak valid atau rusak.',
            ]);
        }

        $maxBytes = config('repository.max_pdf_size_kb', 20480) * 1024;
        $size = (int) $file->getSize();
        if ($size <= 0 || $size > $maxBytes) {
            throw ValidationException::withMessages([
                $field => 'Ukuran file melebihi batas maksimal yang diizinkan.',
            ]);
        }

        $realPath = $file->getRealPath();
        if (! $realPath || ! is_readable($realPath)) {
            throw ValidationException::withMessages([
                $field => 'File sementara tidak dapat dibaca.',
            ]);
        }

        $handle = fopen($realPath, 'rb');
        $header = $handle ? fread($handle, 1024) : '';
        if ($handle) {
            fclose($handle);
        }

        if (! str_starts_with((string) $header, '%PDF-')) {
            throw ValidationException::withMessages([
                $field => 'File ditolak: header magic bytes bukan dokumen PDF yang valid.',
            ]);
        }

        if (str_contains((string) $header, '<?php')) {
            throw ValidationException::withMessages([
                $field => 'File ditolak karena mengandung pola skrip berbahaya.',
            ]);
        }

        $finfo = new \finfo(FILEINFO_MIME_TYPE);
        $detectedMime = (string) $finfo->file($realPath);
        if (! in_array($detectedMime, ['application/pdf', 'application/x-pdf'], true)) {
            throw ValidationException::withMessages([
                $field => 'Tipe MIME asli file harus application/pdf.',
            ]);
        }

        $disk = (string) config('repository.storage_disk', 'private');
        $storedName = Str::uuid()->toString().'.pdf';
        $directory = "documents/{$submission->uuid}";
        $storedPath = $file->storeAs($directory, $storedName, ['disk' => $disk]);

        if (! $storedPath) {
            throw ValidationException::withMessages([
                $field => 'Gagal menyimpan dokumen ke penyimpanan privat.',
            ]);
        }

        return [
            'storage_disk' => $disk,
            'stored_path' => $storedPath,
            'original_name' => basename((string) $file->getClientOriginalName()),
            'mime_type' => $detectedMime,
            'file_size' => $size,
        ];
    }

    public function deleteStoredFile(string $disk, ?string $path): void
    {
        if (! empty($path) && Storage::disk($disk)->exists($path)) {
            Storage::disk($disk)->delete($path);
        }
    }
}
