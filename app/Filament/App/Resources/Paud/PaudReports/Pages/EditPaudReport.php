<?php

namespace App\Filament\App\Resources\Paud\PaudReports\Pages;

use App\Filament\App\Resources\Paud\PaudReports\PaudReportResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditPaudReport extends EditRecord
{
    protected static string $resource = PaudReportResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make(),
        ];
    }
}
