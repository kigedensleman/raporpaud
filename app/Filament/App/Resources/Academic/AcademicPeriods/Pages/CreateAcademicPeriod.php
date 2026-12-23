<?php

namespace App\Filament\App\Resources\Academic\AcademicPeriods\Pages;

use App\Filament\App\Resources\Academic\AcademicPeriods\AcademicPeriodResource;
use Filament\Resources\Pages\CreateRecord;
use App\Services\TenantProductAccess;

class CreateAcademicPeriod extends CreateRecord
{
    protected static string $resource = AcademicPeriodResource::class;

    protected function beforeCreate(): void
    {
        app(TenantProductAccess::class)->abortUnlessCanEdit(\Filament\Facades\Filament::getTenant());
    }

}
