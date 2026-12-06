<?php

namespace App\Filament\Sisumaku\Widgets;

use App\Enums\SisumakuIncomingLetterStatus;
use App\Models\Disposition;
use App\Models\IncomingLetter;
use App\Models\OutgoingLetter;
use App\Models\User;
use Filament\Facades\Filament;
use Filament\Support\Icons\Heroicon;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

class SisumakuLetterOverview extends StatsOverviewWidget
{
    protected ?string $heading = 'Ringkasan surat';

    public static function canView(): bool
    {
        return Filament::auth()->user()?->hasAnyRole(User::SISUMAKU_ROLES) ?? false;
    }

    /** @return list<Stat> */
    protected function getStats(): array
    {
        $monthStart = today()->startOfMonth();
        $nextMonthStart = $monthStart->copy()->addMonth();

        return [
            Stat::make('Surat masuk bulan ini', IncomingLetter::query()
                ->where('received_on', '>=', $monthStart->toDateString())
                ->where('received_on', '<', $nextMonthStart->toDateString())
                ->count())->icon(Heroicon::OutlinedInboxArrowDown),
            Stat::make('Surat keluar bulan ini', OutgoingLetter::query()
                ->where('letter_on', '>=', $monthStart->toDateString())
                ->where('letter_on', '<', $nextMonthStart->toDateString())
                ->count())->icon(Heroicon::OutlinedPaperAirplane),
            Stat::make('Menunggu disposisi', IncomingLetter::query()
                ->where('status', SisumakuIncomingLetterStatus::AwaitingDisposition)
                ->count())->icon(Heroicon::OutlinedClock),
            Stat::make('Disposisi belum selesai', Disposition::query()
                ->whereNull('completed_at')
                ->count())->icon(Heroicon::OutlinedClipboardDocumentList),
        ];
    }
}
