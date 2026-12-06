<?php

namespace App\Filament\Sisumaku\Resources\SisumakuIncomingLetters\Pages;

use App\Filament\Sisumaku\Resources\SisumakuIncomingLetters\SisumakuIncomingLetterResource;
use Filament\Resources\Pages\EditRecord;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

class EditSisumakuIncomingLetter extends EditRecord
{
    protected static string $resource = SisumakuIncomingLetterResource::class;

    protected function handleRecordUpdate(Model $record, array $data): Model
    {
        return DB::transaction(function () use ($record, $data): Model {
            $letter = $record->newQuery()->lockForUpdate()->findOrFail($record->getKey());
            Gate::authorize('update', $letter);
            $letter->update($data);

            return $letter;
        });
    }
}
