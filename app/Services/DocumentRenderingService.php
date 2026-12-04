<?php

namespace App\Services;

use App\Enums\RenderStatus;
use App\Models\DocumentFile;
use App\Models\User;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Process;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use RuntimeException;

class DocumentRenderingService
{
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
            $documentFile->update(['page_count' => $pageCount]);

            $this->clearExistingPages($documentFile);

            $dpi = max(72, min(200, (int) config('repository.render_dpi', 130)));
            $quality = max(50, min(95, (int) config('repository.webp_quality', 80)));
            $prefix = $tempDir.'/page';

            $result = Process::timeout(150)->run([
                (string) config('repository.pdftoppm_bin', 'pdftoppm'),
                '-png',
                '-r',
                (string) $dpi,
                $localPdf,
                $prefix,
            ]);

            if (! $result->successful()) {
                throw new RuntimeException('pdftoppm failed: '.$result->errorOutput());
            }

            $pngFiles = glob($tempDir.'/page-*.png') ?: [];
            natsort($pngFiles);

            $pageNumber = 0;
            foreach ($pngFiles as $pngPath) {
                $pageNumber++;
                $webpData = $this->convertPngToWebp($pngPath, $quality);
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
                $fontSize = max(11, (int) round($width / 55));
                $stepX = max(360, (int) round($width / 2.2));
                $stepY = max(220, (int) round($height / 4.2));

                for ($y = 140; $y < $height + 150; $y += $stepY) {
                    for ($x = -120; $x < $width + 100; $x += $stepX) {
                        imagettftext($image, $fontSize, 28, $x, $y, $color, $fontPath, $watermarkText);
                    }
                }
            } else {
                for ($y = 80; $y < $height; $y += 220) {
                    imagestring($image, 3, 40, $y, $watermarkText, $color);
                }
            }

            ob_start();
            imagewebp($image, null, (int) config('repository.webp_quality', 80));

            return (string) ob_get_clean();
        } finally {
            imagedestroy($image);
        }
    }

    private function renderSinglePageOnDemand(DocumentFile $documentFile, int $page): string
    {
        $disk = Storage::disk($documentFile->storage_disk);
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
            $dpi = max(72, min(200, (int) config('repository.render_dpi', 130)));

            $result = Process::timeout(60)->run([
                (string) config('repository.pdftoppm_bin', 'pdftoppm'),
                '-png',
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

            if (! $result->successful() || ! file_exists($outPrefix.'.png')) {
                throw new RuntimeException('On-demand page rendering failed.');
            }

            $webpData = $this->convertPngToWebp(
                $outPrefix.'.png',
                (int) config('repository.webp_quality', 80)
            );

            $disk->put($documentFile->pageWebpPath($page), $webpData);

            return $webpData;
        } finally {
            $this->cleanupDirectory($tempDir);
        }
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

    private function convertPngToWebp(string $pngPath, int $quality): string
    {
        $png = @imagecreatefrompng($pngPath);
        if (! $png) {
            throw new RuntimeException('Failed to read PNG page.');
        }

        try {
            ob_start();
            imagewebp($png, null, $quality);

            return (string) ob_get_clean();
        } finally {
            imagedestroy($png);
        }
    }

    private function clearExistingPages(DocumentFile $documentFile): void
    {
        $disk = Storage::disk($documentFile->storage_disk);
        $dir = $documentFile->pagesDirectory();
        if ($disk->exists($dir)) {
            $disk->deleteDirectory($dir);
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
