<?php

namespace App\Filament\App\Resources\Academic\ClassGroups\Pages;

use App\Filament\App\Resources\Academic\ClassGroups\ClassGroupResource;
use Filament\Resources\Pages\CreateRecord;
use App\Services\TenantProductAccess;

class CreateClassGroup extends CreateRecord
{
    protected static string $resource = ClassGroupResource::class;

    protected function beforeCreate(): void
    {
        app(TenantProductAccess::class)->abortUnlessCanEdit(\Filament\Facades\Filament::getTenant());
    }

}
