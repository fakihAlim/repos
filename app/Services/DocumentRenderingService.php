<?php

namespace App\Services;

use App\Enums\RenderStatus;
use App\Jobs\ProcessDocumentFileJob;
use App\Models\DocumentFile;
use App\Models\User;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Process;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use RuntimeException;

class DocumentRenderingService
{
    public function ensurePageCount(DocumentFile $documentFile): int
    {
        if ($documentFile->page_count > 0) {
            return (int) $documentFile->page_count;
        }

        $disk = Storage::disk($documentFile->storage_disk);
        if (! $disk->exists($documentFile->stored_path)) {
            return 1;
        }

        $tempDir = storage_path('app/temp/info-'.Str::uuid());
        mkdir($tempDir, 0755, true);
        $localPdf = $tempDir.'/source.pdf';

        try {
            file_put_contents($localPdf, $disk->get($documentFile->stored_path));
            $count = $this->detectPageCount($localPdf);
            $documentFile->update(['page_count' => $count]);

            return $count;
        } catch (\Throwable $e) {
            Log::warning('Failed to detect PDF page count.', [
                'document_file_id' => $documentFile->id,
                'error' => $e->getMessage(),
            ]);

            return 1;
        } finally {
            $this->cleanupDirectory($tempDir);
        }
    }

    public function processDocumentFile(DocumentFile $documentFile): void
    {
        $documentFile->update(['render_status' => RenderStatus::Processing]);

        $disk = Storage::disk($documentFile->storage_disk);
        if (! $disk->exists($documentFile->stored_path)) {
            $documentFile->update(['render_status' => RenderStatus::Failed]);

            return;
        }

        $tempDir = storage_path('app/temp/render-'.Str::uuid());
        if (! is_dir($tempDir)) {
            mkdir($tempDir, 0755, true);
        }

        $localPdf = $tempDir.'/source.pdf';

        try {
            file_put_contents($localPdf, $disk->get($documentFile->stored_path));

            $this->optimizePdfIfConfigured($localPdf, $documentFile);

            $pageCount = $this->detectPageCount($localPdf);
            $maxPages = max(1, (int) config('repository.max_pdf_pages', 300));
            if ($pageCount > $maxPages) {
                throw new RuntimeException("PDF exceeds maximum allowed page limit ({$maxPages}).");
            }

            $documentFile->update(['page_count' => $pageCount]);

            $dpi = max(72, min(200, (int) config('repository.render_dpi', 100)));
            $quality = max(50, min(95, (int) config('repository.webp_quality', 72)));
            $prefix = $tempDir.'/page';

            $result = Process::timeout(180)->run([
                (string) config('repository.pdftoppm_bin', 'pdftoppm'),
                '-jpeg',
                '-r',
                (string) $dpi,
                $localPdf,
                $prefix,
            ]);

            if (! $result->successful()) {
                throw new RuntimeException('pdftoppm failed: '.$result->errorOutput());
            }

            $renderedFiles = glob($tempDir.'/page-*.jpg') ?: [];
            natsort($renderedFiles);

            $pageNumber = 0;
            foreach ($renderedFiles as $jpgPath) {
                $pageNumber++;
                $webpData = $this->convertImageToWebp($jpgPath, $quality);
                $disk->put($documentFile->pageWebpPath($pageNumber), $webpData);
            }

            if ($pageNumber === 0) {
                throw new RuntimeException('No pages rendered from PDF.');
            }

            $documentFile->update([
                'page_count' => $pageNumber,
                'render_status' => RenderStatus::Ready,
            ]);
        } catch (\Throwable $e) {
            Log::error('Document rendering failed.', [
                'document_file_id' => $documentFile->id,
                'error' => $e->getMessage(),
            ]);
            $documentFile->update(['render_status' => RenderStatus::Failed]);
        } finally {
            $this->cleanupDirectory($tempDir);
        }
    }

    public function renderWatermarkedPage(DocumentFile $documentFile, int $page, ?User $viewer, string $ipAddress): string
    {
        $disk = Storage::disk($documentFile->storage_disk);
        $webpPath = $documentFile->pageWebpPath($page);

        if ($disk->exists($webpPath)) {
            $rawWebp = $disk->get($webpPath);
        } else {
            if ($documentFile->render_status === RenderStatus::Pending
                && Cache::add("render-queued:{$documentFile->uuid}", true, 120)) {
                ProcessDocumentFileJob::dispatch($documentFile->id);
            }

            $rawWebp = $this->renderSinglePageOnDemand($documentFile, $page);
        }

        $image = @imagecreatefromstring($rawWebp);
        if (! $image) {
            throw new RuntimeException('Unable to decode rendered document page.');
        }

        try {
            $width = imagesx($image);
            $height = imagesy($image);

            $viewerTag = $viewer
                ? ($viewer->nim_nidn ?: $viewer->email).' | '.$viewer->name
                : 'GUEST';
            $watermarkText = $viewerTag.' | '.$ipAddress.' | '.now()->format('Y-m-d H:i:s');

            $color = imagecolorallocatealpha($image, 30, 64, 175, 102);
            $fontPath = $this->resolveFontPath();

            if ($fontPath !== null) {
                $fontSize = max(10, (int) round($width / 58));
                $stepX = max(480, (int) round($width / 1.55));
                $stepY = max(320, (int) round($height / 2.6));

                for ($y = 180; $y < $height + 120; $y += $stepY) {
                    for ($x = -40; $x < $width + 80; $x += $stepX) {
                        imagettftext($image, $fontSize, 28, $x, $y, $color, $fontPath, $watermarkText);
                    }
                }
            } else {
                for ($y = 100; $y < $height; $y += 280) {
                    imagestring($image, 3, 40, $y, $watermarkText, $color);
                }
            }

            ob_start();
            imagewebp($image, null, (int) config('repository.webp_quality', 72));

            return (string) ob_get_clean();
        } finally {
            imagedestroy($image);
        }
    }

    public function clearExistingPages(DocumentFile $documentFile): void
    {
        $disk = Storage::disk($documentFile->storage_disk);
        $dir = $documentFile->pagesDirectory();
        if ($disk->exists($dir)) {
            $disk->deleteDirectory($dir);
        }
    }

    private function renderSinglePageOnDemand(DocumentFile $documentFile, int $page): string
    {
        $disk = Storage::disk($documentFile->storage_disk);
        $webpPath = $documentFile->pageWebpPath($page);

        $lock = Cache::lock("render-page:{$documentFile->uuid}:{$page}", 20);
        if ($lock->get()) {
            try {
                if ($disk->exists($webpPath)) {
                    return (string) $disk->get($webpPath);
                }

                if (! $disk->exists($documentFile->stored_path)) {
                    throw new RuntimeException('Source PDF missing from private storage.');
                }

                $tempDir = storage_path('app/temp/page-'.Str::uuid());
                mkdir($tempDir, 0755, true);
                $localPdf = $tempDir.'/source.pdf';

                try {
                    file_put_contents($localPdf, $disk->get($documentFile->stored_path));
                    if ($documentFile->page_count === 0) {
                        $count = $this->detectPageCount($localPdf);
                        $documentFile->update(['page_count' => $count]);
                    }

                    $outPrefix = $tempDir.'/single';
                    $dpi = max(72, min(200, (int) config('repository.render_dpi', 100)));

                    $result = Process::timeout(60)->run([
                        (string) config('repository.pdftoppm_bin', 'pdftoppm'),
                        '-jpeg',
                        '-r',
                        (string) $dpi,
                        '-f',
                        (string) $page,
                        '-l',
                        (string) $page,
                        '-singlefile',
                        $localPdf,
                        $outPrefix,
                    ]);

                    if (! $result->successful() || ! file_exists($outPrefix.'.jpg')) {
                        throw new RuntimeException('On-demand page rendering failed.');
                    }

                    $webpData = $this->convertImageToWebp(
                        $outPrefix.'.jpg',
                        (int) config('repository.webp_quality', 72)
                    );

                    $disk->put($webpPath, $webpData);

                    return $webpData;
                } finally {
                    $this->cleanupDirectory($tempDir);
                }
            } finally {
                $lock->release();
            }
        }

        if ($disk->exists($webpPath)) {
            return (string) $disk->get($webpPath);
        }

        throw new RuntimeException('Page rendering is currently busy, please retry.');
    }

    private function detectPageCount(string $localPdf): int
    {
        $result = Process::timeout(30)->run([
            (string) config('repository.pdfinfo_bin', 'pdfinfo'),
            $localPdf,
        ]);

        if ($result->successful() && preg_match('/Pages:\s+(\d+)/i', $result->output(), $matches)) {
            return max(1, (int) $matches[1]);
        }

        return 1;
    }

    private function optimizePdfIfConfigured(string $localPdf, DocumentFile $documentFile): void
    {
        $gsBin = trim((string) config('repository.ghostscript_bin', ''));
        if ($gsBin === '') {
            return;
        }

        $compressed = $localPdf.'.opt.pdf';
        $result = Process::timeout(90)->run([
            $gsBin,
            '-sDEVICE=pdfwrite',
            '-dCompatibilityLevel=1.4',
            '-dPDFSETTINGS=/ebook',
            '-dNOPAUSE',
            '-dQUIET',
            '-dBATCH',
            "-sOutputFile={$compressed}",
            $localPdf,
        ]);

        if ($result->successful() && file_exists($compressed) && filesize($compressed) > 0 && filesize($compressed) < filesize($localPdf)) {
            copy($compressed, $localPdf);
            $newBytes = file_get_contents($localPdf);
            if ($newBytes !== false) {
                Storage::disk($documentFile->storage_disk)->put($documentFile->stored_path, $newBytes);
                $documentFile->update(['file_size' => strlen($newBytes)]);
            }
        }
    }

    private function convertImageToWebp(string $imagePath, int $quality): string
    {
        $bytes = @file_get_contents($imagePath);
        $img = $bytes !== false ? @imagecreatefromstring($bytes) : false;
        if (! $img) {
            throw new RuntimeException('Failed to read rendered page image.');
        }

        try {
            ob_start();
            imagewebp($img, null, $quality);

            return (string) ob_get_clean();
        } finally {
            imagedestroy($img);
        }
    }

    private function resolveFontPath(): ?string
    {
        $bundled = base_path('vendor/dompdf/dompdf/lib/fonts/DejaVuSans.ttf');

        return file_exists($bundled) ? $bundled : null;
    }

    private function cleanupDirectory(string $dir): void
    {
        if (! is_dir($dir)) {
            return;
        }

        $items = glob($dir.'/*') ?: [];
        foreach ($items as $item) {
            if (is_file($item)) {
                @unlink($item);
            }
        }

        @rmdir($dir);
    }
}
