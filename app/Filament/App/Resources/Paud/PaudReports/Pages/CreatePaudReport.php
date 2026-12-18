<?php

namespace App\Filament\App\Resources\Paud\PaudReports\Pages;

use App\Filament\App\Resources\Paud\PaudReports\PaudReportResource;
use App\Filament\App\Resources\Paud\PaudReports\Pages\Concerns\GuardsPaudReportDuplicates;
use Filament\Resources\Pages\CreateRecord;

class CreatePaudReport extends CreateRecord
{
    use GuardsPaudReportDuplicates;

    protected static string $resource = PaudReportResource::class;

    protected function beforeCreate(): void
    {
        $this->haltIfDuplicatePaudReport();
    }
}
