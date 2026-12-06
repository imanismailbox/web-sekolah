<?php

namespace App\Filament\Sisumaku\Pages;

use Filament\Resources\Pages\ViewRecord;
use Filament\Support\Components\Attributes\Unexposed;
use Illuminate\Contracts\Support\Htmlable;

abstract class ViewSisumakuRecord extends ViewRecord
{
    #[Unexposed]
    public function getTitle(): string|Htmlable
    {
        return $this->getRecordTitle();
    }
}
