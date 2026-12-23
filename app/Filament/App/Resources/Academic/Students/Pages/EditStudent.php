<?php

namespace App\Filament\App\Resources\Academic\Students\Pages;

use App\Filament\App\Resources\Academic\Students\StudentResource;
use App\Services\FilamentSelectedTenantAccess;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditStudent extends EditRecord
{
    protected static string $resource = StudentResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make()->visible(fn () => app(FilamentSelectedTenantAccess::class)->isSelectedTenantNonDemo()),
        ];
    }
}
