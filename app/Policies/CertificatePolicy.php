<?php

namespace App\Policies;

use App\Enums\SubmissionStatus;
use App\Models\Certificate;
use App\Models\User;

class CertificatePolicy
{
    public function download(User $user, Certificate $certificate): bool
    {
        if ($user->isStaffOrAdmin()) {
            return true;
        }

        return $user->hasRole('mahasiswa')
            && $certificate->issued_to_user_id === $user->id
            && $certificate->submission->status === SubmissionStatus::Published;
    }
}
