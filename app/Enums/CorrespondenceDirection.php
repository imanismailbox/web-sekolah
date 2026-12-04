<?php

namespace App\Enums;

use Filament\Support\Contracts\HasLabel;

enum CorrespondenceDirection: string implements HasLabel
{
    case Incoming = 'incoming';
    case Outgoing = 'outgoing';

    public function getLabel(): string
    {
        return match ($this) {
            self::Incoming => 'Surat Masuk',
            self::Outgoing => 'Surat Keluar',
        };
    }
}
