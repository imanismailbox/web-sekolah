<?php

namespace App\Filament\Sisumaku\Resources\SisumakuOutgoingLetters\Pages;

use App\Filament\Sisumaku\Pages\ViewSisumakuRecord;
use App\Filament\Sisumaku\Resources\SisumakuOutgoingLetters\SisumakuOutgoingLetterResource;
use App\Filament\Sisumaku\SisumakuArchiveFields;
use Filament\Actions\EditAction;

class ViewSisumakuOutgoingLetter extends ViewSisumakuRecord
{
    protected static string $resource = SisumakuOutgoingLetterResource::class;

    protected function getHeaderActions(): array
    {
        return [
            EditAction::make(),
            SisumakuArchiveFields::downloadAttachment(),
        ];
    }
}
