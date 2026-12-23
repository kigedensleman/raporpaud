<?php

namespace App\Filament\App\Resources\Teachers\Pages;

use App\Filament\App\Resources\Teachers\TeacherResource;
use Filament\Resources\Pages\CreateRecord;
use App\Services\TenantProductAccess;

class CreateTeacher extends CreateRecord
{
    protected static string $resource = TeacherResource::class;

    protected function beforeCreate(): void
    {
        app(TenantProductAccess::class)->abortUnlessCanEdit(\Filament\Facades\Filament::getTenant());
    }

}
