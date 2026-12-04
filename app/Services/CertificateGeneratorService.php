<?php

namespace App\Services;

use App\Models\Certificate;
use App\Models\LetterSequence;
use App\Models\Submission;
use App\Models\User;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use SimpleSoftwareIO\QrCode\Facades\QrCode;

class CertificateGeneratorService
{
    public function generateForSubmission(Submission $submission, User $validator): Certificate
    {
        if ($submission->certificate) {
            return $submission->certificate;
        }

        $submission->loadMissing('author');

        return DB::transaction(function () use ($submission, $validator): Certificate {
            $existing = Certificate::query()
                ->where('submission_id', $submission->id)
                ->lockForUpdate()
                ->first();

            if ($existing) {
                return $existing;
            }

            $issuedAt = $submission->published_at ?? now();
            $year = (int) $issuedAt->format('Y');

            LetterSequence::query()->firstOrCreate(
                ['year' => $year],
                ['last_number' => 0]
            );

            $sequence = LetterSequence::query()
                ->where('year', $year)
                ->lockForUpdate()
                ->firstOrFail();

            $nextNumber = $sequence->last_number + 1;
            $sequence->update(['last_number' => $nextNumber]);

            $romanMonth = $this->romanMonth((int) $issuedAt->format('n'));
            $letterCode = (string) config('repository.letter_code', 'REPO-PERPUS');
            $certificateNumber = sprintf('%04d/%s/%s/%d', $nextNumber, $letterCode, $romanMonth, $year);

            $uuid = (string) Str::uuid();
            $verifyUrl = route('certificates.verify', ['uuid' => $uuid]);

            $qrSvg = QrCode::format('svg')->size(130)->margin(1)->generate($verifyUrl);
            $qrBase64 = 'data:image/svg+xml;base64,'.base64_encode((string) $qrSvg);

            $pdf = Pdf::loadView('pdfs.certificate', [
                'certificateNumber' => $certificateNumber,
                'uuid' => $uuid,
                'submission' => $submission,
                'author' => $submission->author,
                'validator' => $validator,
                'issuedAt' => $issuedAt,
                'verifyUrl' => $verifyUrl,
                'qrBase64' => $qrBase64,
                'campusName' => config('repository.campus_name'),
                'signerName' => config('repository.certificate_signer_name'),
                'signerNip' => config('repository.certificate_signer_nip'),
            ])->setPaper('a4', 'portrait');

            $disk = (string) config('repository.storage_disk', 'private');
            $filePath = "certificates/{$uuid}.pdf";
            Storage::disk($disk)->put($filePath, $pdf->output());

            return Certificate::query()->create([
                'uuid' => $uuid,
                'submission_id' => $submission->id,
                'certificate_number' => $certificateNumber,
                'issued_to_user_id' => $submission->author_id,
                'issued_by_user_id' => $validator->id,
                'file_path' => $filePath,
                'issued_at' => $issuedAt,
            ]);
        });
    }

    private function romanMonth(int $month): string
    {
        return match ($month) {
            1 => 'I',
            2 => 'II',
            3 => 'III',
            4 => 'IV',
            5 => 'V',
            6 => 'VI',
            7 => 'VII',
            8 => 'VIII',
            9 => 'IX',
            10 => 'X',
            11 => 'XI',
            12 => 'XII',
            default => 'I',
        };
    }
}
