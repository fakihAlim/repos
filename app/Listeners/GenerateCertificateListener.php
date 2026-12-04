<?php

namespace App\Listeners;

use App\Enums\SubmissionType;
use App\Events\SubmissionApproved;
use App\Services\CertificateGeneratorService;

class GenerateCertificateListener
{
    public function __construct(
        private readonly CertificateGeneratorService $certificateGenerator,
    ) {}

    public function handle(SubmissionApproved $event): void
    {
        if ($event->submission->type !== SubmissionType::Skripsi) {
            return;
        }

        $this->certificateGenerator->generateForSubmission(
            $event->submission,
            $event->validator
        );
    }
}
