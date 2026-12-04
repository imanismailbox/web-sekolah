<?php

namespace App\Filament\Resources\Correspondences\Pages;

use App\Enums\CorrespondenceDirection;
use App\Filament\Resources\Correspondences\CorrespondenceResource;
use App\Filament\Resources\Correspondences\Exports\CorrespondenceExporter;
use Filament\Actions\CreateAction;
use Filament\Actions\ExportAction;
use Filament\Resources\Pages\ListRecords;
use Filament\Schemas\Components\Tabs\Tab;
use Illuminate\Database\Eloquent\Builder;

class ListCorrespondences extends ListRecords
{
    protected static string $resource = CorrespondenceResource::class;

    /** @return array<string, Tab> */
    public function getTabs(): array
    {
        $tabs = ['all' => Tab::make('Semua surat')];

        foreach (CorrespondenceDirection::cases() as $direction) {
            $tabs[$direction->value] = Tab::make($direction->getLabel())
                ->modifyQueryUsing(fn (Builder $query): Builder => $query->where('direction', $direction));
        }

        return $tabs;
    }

    protected function getHeaderActions(): array
    {
        return [
            ExportAction::make()
                ->label('Unduh rekap CSV')
                ->authorize(fn (): bool => CorrespondenceResource::canViewAny())
                ->exporter(CorrespondenceExporter::class)
                ->fileDisk('local')
                ->columnMapping(false),
            CreateAction::make(),
        ];
    }
}
