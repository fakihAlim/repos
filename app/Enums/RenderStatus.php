<?php

namespace App\Enums;

enum RenderStatus: string
{
    case Pending = 'pending';
    case Processing = 'processing';
    case Ready = 'ready';
    case Failed = 'failed';

    public function label(): string
    {
        return match ($this) {
            self::Pending => 'Dalam Antrean',
            self::Processing => 'Diproses',
            self::Ready => 'Siap',
            self::Failed => 'Gagal',
        };
    }
}
