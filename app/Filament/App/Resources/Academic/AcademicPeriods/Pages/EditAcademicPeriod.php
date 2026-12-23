<?php

namespace App\Filament\App\Resources\Academic\AcademicPeriods\Pages;

use App\Filament\App\Resources\Academic\AcademicPeriods\AcademicPeriodResource;
use App\Services\FilamentSelectedTenantAccess;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditAcademicPeriod extends EditRecord
{
    protected static string $resource = AcademicPeriodResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make()->visible(fn () => app(FilamentSelectedTenantAccess::class)->isSelectedTenantNonDemo()),
        ];
    }
}
