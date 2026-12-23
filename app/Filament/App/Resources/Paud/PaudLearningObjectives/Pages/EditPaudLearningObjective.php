<?php

namespace App\Filament\App\Resources\Paud\PaudLearningObjectives\Pages;

use App\Filament\App\Resources\Concerns\GuardsTenantProductEdits;
use App\Filament\App\Resources\Paud\PaudLearningObjectives\PaudLearningObjectiveResource;
use App\Services\FilamentSelectedTenantAccess;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditPaudLearningObjective extends EditRecord
{
    use GuardsTenantProductEdits;

    protected static string $resource = PaudLearningObjectiveResource::class;

    protected function beforeSave(): void
    {
        $this->abortUnlessTenantProductEditable();
    }

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make()->visible(fn () => app(FilamentSelectedTenantAccess::class)->isSelectedTenantNonDemo() && app(\App\Services\TenantProductAccess::class)->canEditSelectedTenant()),
        ];
    }
}
