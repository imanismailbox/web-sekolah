<?php

namespace App\Filament\Sisumaku\Resources\SisumakuOutgoingLetters\Pages;

use App\Filament\Sisumaku\Resources\SisumakuOutgoingLetters\SisumakuOutgoingLetterResource;
use App\Models\OutgoingLetter;
use Filament\Facades\Filament;
use Filament\Resources\Pages\CreateRecord;

class CreateSisumakuOutgoingLetter extends CreateRecord
{
    protected static string $resource = SisumakuOutgoingLetterResource::class;

    protected function handleRecordCreation(array $data): OutgoingLetter
    {
        $letter = new OutgoingLetter($data);
        $letter->recorder()->associate(Filament::auth()->user());
        $letter->save();

        return $letter;
    }
}
