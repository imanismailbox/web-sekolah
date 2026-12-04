<?php

namespace App\Filament\Resources\Correspondences\Tables;

use App\Enums\CorrespondenceDirection;
use App\Enums\DispositionStatus;
use App\Models\Correspondence;
use Filament\Actions\EditAction;
use Filament\Actions\ViewAction;
use Filament\Forms\Components\DatePicker;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;

class CorrespondencesTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query): Builder => $query->with('latestDisposition'))
            ->defaultSort('agenda_date', 'desc')
            ->columns([
                TextColumn::make('direction')->label('Jenis surat')->badge(),
                TextColumn::make('agenda_number')->label('Nomor agenda')->searchable(),
                TextColumn::make('letter_number')->label('Nomor surat')
                    ->state(fn (Correspondence $record): ?string => $record->official_number ?? $record->sender_number)
                    ->searchable(['official_number', 'sender_number']),
                TextColumn::make('subject')->label('Perihal')->searchable()->wrap(),
                TextColumn::make('party')->label('Asal / tujuan')
                    ->state(fn (Correspondence $record): ?string => $record->sender ?? $record->recipient)
                    ->searchable(['sender', 'recipient']),
                TextColumn::make('agenda_date')->label('Tanggal agenda')->date('d/m/Y')->sortable(),
                TextColumn::make('latestDisposition.status')->label('Disposisi')->badge()->placeholder('—'),
            ])
            ->filters([
                SelectFilter::make('disposition_status')
                    ->label('Status disposisi terakhir')
                    ->options(collect(DispositionStatus::cases())
                        ->mapWithKeys(fn (DispositionStatus $status): array => [$status->value => $status->getLabel()])
                        ->prepend('Belum didisposisikan', 'unassigned')
                        ->all())
                    ->query(fn (Builder $query, array $data): Builder => match ($data['value'] ?? null) {
                        null, '' => $query,
                        'unassigned' => $query->where('direction', CorrespondenceDirection::Incoming)->whereDoesntHave('dispositions'),
                        default => $query->whereRelation('latestDisposition', 'status', $data['value']),
                    }),
                Filter::make('period')
                    ->label('Periode agenda')
                    ->schema([
                        DatePicker::make('from')->label('Dari tanggal'),
                        DatePicker::make('until')->label('Sampai tanggal'),
                    ])
                    ->query(fn (Builder $query, array $data): Builder => $query
                        ->when($data['from'] ?? null, fn (Builder $query, string $from): Builder => $query->where('agenda_date', '>=', $from))
                        ->when($data['until'] ?? null, fn (Builder $query, string $until): Builder => $query->where('agenda_date', '<', Carbon::parse($until)->addDay()->toDateString()))),
            ])
            ->recordActions([ViewAction::make(), EditAction::make()])
            ->emptyStateHeading('Belum ada surat yang cocok');
    }
}
