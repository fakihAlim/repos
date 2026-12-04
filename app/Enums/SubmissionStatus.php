<?php

namespace App\Enums;

enum SubmissionStatus: string
{
    case Draft = 'draft';
    case Submitted = 'submitted';
    case RevisionRequired = 'revision_required';
    case Published = 'published';
    case Rejected = 'rejected';

    public function label(): string
    {
        return match ($this) {
            self::Draft => 'Draft',
            self::Submitted => 'Diajukan',
            self::RevisionRequired => 'Perlu Revisi',
            self::Published => 'Dipublikasikan',
            self::Rejected => 'Ditolak',
        };
    }

    public function badgeClasses(): string
    {
        return match ($this) {
            self::Draft => 'bg-slate-100 text-slate-700 border-slate-200',
            self::Submitted => 'bg-blue-50 text-blue-700 border-blue-200',
            self::RevisionRequired => 'bg-amber-50 text-amber-800 border-amber-200',
            self::Published => 'bg-emerald-50 text-emerald-700 border-emerald-200',
            self::Rejected => 'bg-red-50 text-red-700 border-red-200',
        };
    }

    public function canAuthorEdit(): bool
    {
        return in_array($this, [self::Draft, self::RevisionRequired], true);
    }
}
