<?php

namespace App\Filament\App\Resources\Teachers\Pages;

use App\Filament\App\Resources\Concerns\GuardsTenantProductEdits;
use App\Filament\App\Resources\Teachers\TeacherResource;
use App\Services\FilamentSelectedTenantAccess;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditTeacher extends EditRecord
{
    use GuardsTenantProductEdits;

    protected static string $resource = TeacherResource::class;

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
