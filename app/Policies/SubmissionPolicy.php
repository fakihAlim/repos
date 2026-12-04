<?php

namespace App\Policies;

use App\Enums\SubmissionStatus;
use App\Models\Submission;
use App\Models\User;

class SubmissionPolicy
{
    public function view(?User $user, Submission $submission): bool
    {
        if ($submission->status === SubmissionStatus::Published) {
            return true;
        }

        if ($user === null) {
            return false;
        }

        return $user->id === $submission->author_id || $user->isStaffOrAdmin();
    }

    public function createSkripsi(User $user): bool
    {
        return $user->hasAnyRole(['mahasiswa', 'petugas_perpus', 'super_admin']);
    }

    public function createJurnal(User $user): bool
    {
        return $user->hasAnyRole(['dosen', 'petugas_perpus', 'super_admin']);
    }

    public function update(User $user, Submission $submission): bool
    {
        if ($user->isStaffOrAdmin()) {
            return true;
        }

        return $user->id === $submission->author_id && $submission->status->canAuthorEdit();
    }

    public function validate(User $user, Submission $submission): bool
    {
        return $user->isStaffOrAdmin();
    }

    public function uploadOnBehalf(User $user): bool
    {
        return $user->isStaffOrAdmin();
    }
}
