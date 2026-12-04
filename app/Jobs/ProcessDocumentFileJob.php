<?php

namespace App\Jobs;

use App\Models\DocumentFile;
use App\Services\DocumentRenderingService;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

class ProcessDocumentFileJob implements ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    public int $timeout = 180;

    public function __construct(public readonly int $documentFileId)
    {
        $this->onQueue('media');
    }

    public function handle(DocumentRenderingService $renderingService): void
    {
        $documentFile = DocumentFile::query()->find($this->documentFileId);
        if (! $documentFile) {
            return;
        }

        $renderingService->processDocumentFile($documentFile);
    }
}
