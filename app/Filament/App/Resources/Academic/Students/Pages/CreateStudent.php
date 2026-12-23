<?php

namespace App\Filament\App\Resources\Academic\Students\Pages;

use App\Filament\App\Resources\Academic\Students\StudentResource;
use Filament\Resources\Pages\CreateRecord;
use App\Services\TenantProductAccess;

class CreateStudent extends CreateRecord
{
    protected static string $resource = StudentResource::class;

    protected function beforeCreate(): void
    {
        app(TenantProductAccess::class)->abortUnlessCanEdit(\Filament\Facades\Filament::getTenant());
    }

}
