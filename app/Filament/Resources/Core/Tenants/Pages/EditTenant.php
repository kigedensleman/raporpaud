<?php

namespace App\Filament\Resources\Core\Tenants\Pages;

use App\Filament\Resources\Core\Tenants\TenantResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;
use App\Models\Core\Tenant;

class EditTenant extends EditRecord
{
    protected static string $resource = TenantResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make()->visible(fn (Tenant $record): bool => ! $record->isDemoTenant()),
        ];
    }
}
