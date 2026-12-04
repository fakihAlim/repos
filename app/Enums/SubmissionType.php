<?php

namespace App\Enums;

enum SubmissionType: string
{
    case Skripsi = 'skripsi';
    case Jurnal = 'jurnal';

    public function label(): string
    {
        return match ($this) {
            self::Skripsi => 'Skripsi',
            self::Jurnal => 'Jurnal Dosen',
        };
    }
}
