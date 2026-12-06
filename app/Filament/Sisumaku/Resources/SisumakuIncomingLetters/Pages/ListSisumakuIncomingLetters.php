<?php

namespace App\Filament\Sisumaku\Resources\SisumakuIncomingLetters\Pages;

use App\Filament\Sisumaku\Resources\SisumakuIncomingLetters\SisumakuIncomingLetterResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListSisumakuIncomingLetters extends ListRecords
{
    protected static string $resource = SisumakuIncomingLetterResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}
