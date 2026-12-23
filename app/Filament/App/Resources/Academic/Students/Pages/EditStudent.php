<?php

namespace App\Filament\App\Resources\Academic\Students\Pages;

use App\Filament\App\Resources\Concerns\GuardsTenantProductEdits;
use App\Filament\App\Resources\Academic\Students\StudentResource;
use App\Services\FilamentSelectedTenantAccess;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditStudent extends EditRecord
{
    use GuardsTenantProductEdits;

    protected static string $resource = StudentResource::class;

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
