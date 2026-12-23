<?php

namespace App\Filament\App\Resources\Teachers\Pages;

use App\Filament\App\Resources\Teachers\TeacherResource;
use App\Services\FilamentSelectedTenantAccess;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditTeacher extends EditRecord
{
    protected static string $resource = TeacherResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make()->visible(fn () => app(FilamentSelectedTenantAccess::class)->isSelectedTenantNonDemo()),
        ];
    }
}
