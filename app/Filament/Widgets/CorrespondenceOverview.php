<?php

namespace App\Filament\Widgets;

use App\Enums\CorrespondenceDirection;
use App\Enums\DispositionStatus;
use App\Filament\Resources\Correspondences\CorrespondenceResource;
use App\Models\Correspondence;
use App\Models\User;
use Filament\Facades\Filament;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

class CorrespondenceOverview extends StatsOverviewWidget
{
    protected ?string $heading = 'Ringkasan Persuratan';

    protected ?string $pollingInterval = null;

    public static function isDiscovered(): bool
    {
        return CorrespondenceResource::isDiscovered();
    }

    public static function canView(): bool
    {
        $user = Filament::auth()->user();

        return $user instanceof User
            && $user->hasAnyRole(['tu', 'kepala_tu', 'kepala_madrasah'])
            && CorrespondenceResource::canViewAny();
    }

    /** @return list<Stat> */
    protected function getStats(): array
    {
        abort_unless(static::canView(), 403);

        $incoming = Correspondence::query()->where('direction', CorrespondenceDirection::Incoming);

        return [
            Stat::make('Surat masuk', (clone $incoming)->count())
                ->url(CorrespondenceResource::getUrl('index', ['tab' => CorrespondenceDirection::Incoming->value])),
            Stat::make('Surat keluar', Correspondence::query()->where('direction', CorrespondenceDirection::Outgoing)->count())
                ->url(CorrespondenceResource::getUrl('index', ['tab' => CorrespondenceDirection::Outgoing->value])),
            Stat::make('Belum didisposisikan', (clone $incoming)->whereDoesntHave('dispositions')->count())
                ->url($this->dispositionFilterUrl('unassigned')),
            Stat::make('Menunggu diteruskan', $incoming->whereRelation('latestDisposition', 'status', DispositionStatus::Pending)->count())
                ->url($this->dispositionFilterUrl(DispositionStatus::Pending->value)),
        ];
    }

    private function dispositionFilterUrl(string $status): string
    {
        return CorrespondenceResource::getUrl('index', [
            'tab' => CorrespondenceDirection::Incoming->value,
            'filters' => ['disposition_status' => ['value' => $status]],
        ]);
    }
}
