<?php

namespace App\Filament\App\Resources\Paud\PaudLearningObjectives\Pages;

use App\Filament\App\Resources\Paud\PaudLearningObjectives\PaudLearningObjectiveResource;
use Filament\Resources\Pages\CreateRecord;
use App\Services\TenantProductAccess;

class CreatePaudLearningObjective extends CreateRecord
{
    protected static string $resource = PaudLearningObjectiveResource::class;

    protected function beforeCreate(): void
    {
        app(TenantProductAccess::class)->abortUnlessCanEdit(\Filament\Facades\Filament::getTenant());
    }

}
