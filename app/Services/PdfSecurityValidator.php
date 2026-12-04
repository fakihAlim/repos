<?php

namespace App\Services;

use App\Models\Submission;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class PdfSecurityValidator
{
    private const DANGEROUS_PDF_PATTERN = '/\/(?:JavaScript|JS|Launch|OpenAction|RichMedia|EmbeddedFile)\b/i';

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

        $finfo = new \finfo(FILEINFO_MIME_TYPE);
        $detectedMime = (string) $finfo->file($realPath);
        if (! in_array($detectedMime, ['application/pdf', 'application/x-pdf'], true)) {
            throw ValidationException::withMessages([
                $field => 'Tipe MIME asli file harus application/pdf.',
            ]);
        }

        $this->scanPdfContents($realPath, $field);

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

    private function scanPdfContents(string $realPath, string $field): void
    {
        $handle = fopen($realPath, 'rb');
        if (! $handle) {
            throw ValidationException::withMessages([
                $field => 'File sementara tidak dapat dibaca.',
            ]);
        }

        try {
            $chunkSize = 1048576; // 1 MB chunks
            $overlap = '';
            $isFirstChunk = true;

            while (! feof($handle)) {
                $chunk = fread($handle, $chunkSize);
                if ($chunk === false) {
                    break;
                }

                if ($isFirstChunk) {
                    if (! str_starts_with($chunk, '%PDF-')) {
                        throw ValidationException::withMessages([
                            $field => 'File ditolak: header magic bytes bukan dokumen PDF yang valid.',
                        ]);
                    }
                    $isFirstChunk = false;
                }

                $window = $overlap.$chunk;
                if (stripos($window, '<?php') !== false) {
                    throw ValidationException::withMessages([
                        $field => 'File ditolak karena mengandung pola skrip berbahaya.',
                    ]);
                }

                if (preg_match(self::DANGEROUS_PDF_PATTERN, $window) === 1) {
                    throw ValidationException::withMessages([
                        $field => 'File PDF ditolak karena mengandung skrip aktif atau aksi otomatis berbahaya.',
                    ]);
                }

                $overlap = substr($window, -64);
            }
        } finally {
            fclose($handle);
        }
    }
}
