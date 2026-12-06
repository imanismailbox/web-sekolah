<?php

namespace App\Enums;

use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasLabel;

enum SisumakuIncomingLetterStatus: string implements HasColor, HasLabel
{
    case Recorded = 'recorded';
    case AwaitingDisposition = 'awaiting_disposition';
    case Disposed = 'disposed';
    case Completed = 'completed';

    public function getLabel(): string
    {
        return match ($this) {
            self::Recorded => 'Tercatat',
            self::AwaitingDisposition => 'Menunggu disposisi',
            self::Disposed => 'Didisposisikan',
            self::Completed => 'Selesai',
        };
    }

    public function getColor(): string
    {
        return match ($this) {
            self::Recorded => 'gray',
            self::AwaitingDisposition => 'warning',
            self::Disposed => 'info',
            self::Completed => 'success',
        };
    }
}
