<?php

namespace App\Enums;

enum SectionType: string
{
    case CoverPengesahan = 'cover_pengesahan';
    case Abstrak = 'abstrak';
    case Bab1 = 'bab_1';
    case Bab2 = 'bab_2';
    case Bab3 = 'bab_3';
    case Bab4 = 'bab_4';
    case Bab5 = 'bab_5';
    case DaftarPustaka = 'daftar_pustaka';
    case Fulltext = 'fulltext';
    case Preprint = 'preprint';

    public function label(): string
    {
        return match ($this) {
            self::CoverPengesahan => 'Cover & Pengesahan',
            self::Abstrak => 'Abstrak',
            self::Bab1 => 'Bab 1',
            self::Bab2 => 'Bab 2',
            self::Bab3 => 'Bab 3',
            self::Bab4 => 'Bab 4',
            self::Bab5 => 'Bab 5',
            self::DaftarPustaka => 'Daftar Pustaka',
            self::Fulltext => 'Fulltext',
            self::Preprint => 'Preprint',
        };
    }

    public function sortOrder(): int
    {
        return match ($this) {
            self::CoverPengesahan => 1,
            self::Abstrak => 2,
            self::Bab1 => 3,
            self::Bab2 => 4,
            self::Bab3 => 5,
            self::Bab4 => 6,
            self::Bab5 => 7,
            self::DaftarPustaka => 8,
            self::Fulltext => 1,
            self::Preprint => 2,
        };
    }

    public function defaultAccessLevel(): AccessLevel
    {
        return match ($this) {
            self::CoverPengesahan, self::Abstrak, self::Bab1 => AccessLevel::Public,
            default => AccessLevel::Authenticated,
        };
    }

    /**
     * @return list<self>
     */
    public static function forSubmissionType(SubmissionType $type): array
    {
        return match ($type) {
            SubmissionType::Skripsi => [
                self::CoverPengesahan,
                self::Abstrak,
                self::Bab1,
                self::Bab2,
                self::Bab3,
                self::Bab4,
                self::Bab5,
                self::DaftarPustaka,
            ],
            SubmissionType::Jurnal => [
                self::Fulltext,
                self::Preprint,
            ],
        };
    }
}
