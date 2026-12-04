<?php

namespace App\Policies;

use App\Enums\AccessLevel;
use App\Enums\SubmissionStatus;
use App\Models\DocumentFile;
use App\Models\User;

class DocumentFilePolicy
{
    public function viewContent(?User $user, DocumentFile $file): bool
    {
        $submission = $file->submission;

        if ($submission->status !== SubmissionStatus::Published) {
            if ($user === null) {
                return false;
            }

            return $user->id === $submission->author_id || $user->isStaffOrAdmin();
        }

        return match ($file->access_level) {
            AccessLevel::Public => true,
            AccessLevel::Authenticated => $user !== null && $user->is_active,
            AccessLevel::StaffOnly => $user !== null && $user->is_active && $user->isStaffOrAdmin(),
        };
    }

    public function downloadPublicPdf(?User $user, DocumentFile $file): bool
    {
        return $file->submission->status === SubmissionStatus::Published
            && $file->access_level === AccessLevel::Public;
    }
}
