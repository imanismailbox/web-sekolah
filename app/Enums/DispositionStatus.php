<?php

namespace App\Enums;

use Filament\Support\Contracts\HasLabel;

enum DispositionStatus: string implements HasLabel
{
    case Pending = 'pending';
    case Forwarded = 'forwarded';
    case Completed = 'completed';
    case Cancelled = 'cancelled';

    public function getLabel(): string
    {
        return match ($this) {
            self::Pending => 'Menunggu diteruskan',
            self::Forwarded => 'Diteruskan',
            self::Completed => 'Selesai',
            self::Cancelled => 'Dibatalkan',
        };
    }
}
