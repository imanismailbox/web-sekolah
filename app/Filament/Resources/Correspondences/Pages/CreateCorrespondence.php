<?php

namespace App\Filament\Resources\Correspondences\Pages;

use App\Actions\SaveCorrespondence;
use App\Filament\Resources\Correspondences\CorrespondenceResource;
use App\Models\Correspondence;
use Filament\Resources\Pages\CreateRecord;

class CreateCorrespondence extends CreateRecord
{
    protected static string $resource = CorrespondenceResource::class;

    protected function handleRecordCreation(array $data): Correspondence
    {
        return app(SaveCorrespondence::class)->handle($data);
    }
}
