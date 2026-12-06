<?php

namespace App\Filament\Sisumaku\Resources\SisumakuIncomingLetters\Pages;

use App\Actions\ManageSisumakuDisposition;
use App\Filament\Sisumaku\Pages\ViewSisumakuRecord;
use App\Filament\Sisumaku\Resources\SisumakuDispositions\SisumakuDispositionResource;
use App\Filament\Sisumaku\Resources\SisumakuIncomingLetters\SisumakuIncomingLetterResource;
use App\Filament\Sisumaku\SisumakuArchiveFields;
use App\Models\IncomingLetter;
use Filament\Actions\Action;
use Filament\Actions\EditAction;
use Filament\Facades\Filament;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;

class ViewSisumakuIncomingLetter extends ViewSisumakuRecord
{
    protected static string $resource = SisumakuIncomingLetterResource::class;

    protected function getHeaderActions(): array
    {
        return [
            EditAction::make(),
            SisumakuArchiveFields::downloadAttachment(),
            Action::make('submitLetter')
                ->label('Ajukan disposisi')
                ->authorize('submit')
                ->requiresConfirmation()
                ->modalDescription('Surat diteruskan ke Kepala Madrasah dan Kepala TU. Arsip tidak dapat diedit setelah diajukan.')
                ->action(function (IncomingLetter $record, ManageSisumakuDisposition $workflow, Action $action): void {
                    $workflow->submit($record, Filament::auth()->user());
                    $action->redirect(SisumakuIncomingLetterResource::getUrl('view', ['record' => $record]));
                }),
            Action::make('issueDisposition')
                ->label('Terbitkan disposisi')
                ->authorize('issueDisposition')
                ->schema([
                    TextInput::make('file_index')->label('Indeks berkas')->required()->maxLength(100),
                    Textarea::make('summary')->label('Isi ringkasan')->required()->maxLength(5000),
                    Textarea::make('instructions')->label('Isi disposisi')->required()->maxLength(5000),
                    Repeater::make('recipients')
                        ->label('Diteruskan kepada')
                        ->simple(TextInput::make('name')->label('Nama atau jabatan')->required()->maxLength(255))
                        ->minItems(1)->defaultItems(1)->addActionLabel('Tambah penerima')->reorderable(false),
                ])
                ->action(function (IncomingLetter $record, array $data, ManageSisumakuDisposition $workflow, Action $action): void {
                    $disposition = $workflow->issue($record, Filament::auth()->user(), $data);
                    $action->redirect(SisumakuDispositionResource::getUrl('view', ['record' => $disposition]));
                }),
            Action::make('viewDisposition')
                ->label('Lihat disposisi')
                ->visible(fn (IncomingLetter $record): bool => $record->disposition !== null)
                ->url(fn (IncomingLetter $record): ?string => $record->disposition
                    ? SisumakuDispositionResource::getUrl('view', ['record' => $record->disposition])
                    : null),
        ];
    }
}
