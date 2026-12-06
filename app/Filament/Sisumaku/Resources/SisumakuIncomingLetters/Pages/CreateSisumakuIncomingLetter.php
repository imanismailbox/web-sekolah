<?php

namespace App\Filament\Sisumaku\Resources\SisumakuIncomingLetters\Pages;

use App\Filament\Sisumaku\Resources\SisumakuIncomingLetters\SisumakuIncomingLetterResource;
use App\Models\IncomingLetter;
use Filament\Facades\Filament;
use Filament\Resources\Pages\CreateRecord;

class CreateSisumakuIncomingLetter extends CreateRecord
{
    protected static string $resource = SisumakuIncomingLetterResource::class;

    protected function handleRecordCreation(array $data): IncomingLetter
    {
        $letter = new IncomingLetter($data);
        $letter->recorder()->associate(Filament::auth()->user());
        $letter->save();

        return $letter;
    }
}
