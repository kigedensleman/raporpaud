<?php

namespace App\Filament\Resources\Core\Tenants\Pages;

use App\Filament\Resources\Core\Tenants\TenantResource;
use Filament\Resources\Pages\CreateRecord;

class CreateTenant extends CreateRecord
{
    protected static string $resource = TenantResource::class;
}
