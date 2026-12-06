<?php

namespace App\Filament\Sisumaku\Resources\SisumakuDispositions\Pages;

use App\Actions\ManageSisumakuDisposition;
use App\Filament\Sisumaku\Pages\ViewSisumakuRecord;
use App\Filament\Sisumaku\Resources\SisumakuDispositions\SisumakuDispositionResource;
use App\Filament\Sisumaku\Resources\SisumakuIncomingLetters\SisumakuIncomingLetterResource;
use App\Models\Disposition;
use Filament\Actions\Action;
use Filament\Facades\Filament;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;

class ViewSisumakuDisposition extends ViewSisumakuRecord
{
    protected static string $resource = SisumakuDispositionResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Action::make('viewIncomingLetter')
                ->label('Lihat surat masuk')
                ->url(fn (Disposition $record): string => SisumakuIncomingLetterResource::getUrl('view', ['record' => $record->incomingLetter])),
            Action::make('completeDisposition')
                ->label('Catat dan selesaikan tindak lanjut')
                ->authorize('followUp')
                ->schema([
                    Textarea::make('follow_up')->label('Hasil tindak lanjut')->required()->maxLength(5000),
                    DatePicker::make('completed_on')->label('Tanggal penyelesaian')->required()->default(today()),
                    TextInput::make('return_to')->label('Dikembalikan kepada')->maxLength(255),
                    DatePicker::make('returned_on')->label('Tanggal pengembalian'),
                ])
                ->action(function (Disposition $record, array $data, ManageSisumakuDisposition $workflow, Action $action): void {
                    $workflow->complete($record, Filament::auth()->user(), $data);
                    $action->redirect(SisumakuDispositionResource::getUrl('view', ['record' => $record]));
                }),
        ];
    }
}
