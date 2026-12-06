<?php

namespace App\Filament\Sisumaku\Resources\SisumakuOutgoingLetters\Pages;

use App\Filament\Sisumaku\Resources\SisumakuOutgoingLetters\SisumakuOutgoingLetterResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListSisumakuOutgoingLetters extends ListRecords
{
    protected static string $resource = SisumakuOutgoingLetterResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}
