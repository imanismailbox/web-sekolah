<?php

namespace App\Filament\Resources\Correspondences\Pages;

use App\Actions\SaveCorrespondence;
use App\Filament\Resources\Correspondences\CorrespondenceResource;
use App\Models\Correspondence;
use Filament\Actions\ViewAction;
use Filament\Resources\Pages\EditRecord;
use Illuminate\Database\Eloquent\Model;

class EditCorrespondence extends EditRecord
{
    protected static string $resource = CorrespondenceResource::class;

    protected function getHeaderActions(): array
    {
        return [ViewAction::make()];
    }

    protected function handleRecordUpdate(Model $record, array $data): Correspondence
    {
        return app(SaveCorrespondence::class)->handle($data, $record);
    }
}
