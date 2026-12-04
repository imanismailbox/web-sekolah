<?php

namespace App\Policies;

use App\Filament\Resources\Correspondences\Exports\CorrespondenceExporter;
use App\Models\Correspondence;
use App\Models\User;
use Filament\Actions\Exports\Models\Export;

class ExportPolicy
{
    public function view(User $user, Export $export): bool
    {
        return $export->user()->is($user)
            && ($export->exporter !== CorrespondenceExporter::class || $user->can('viewAny', Correspondence::class));
    }
}
