<?php

namespace App\Filament\App\Resources\Academic\ClassGroups\Pages;

use App\Filament\App\Resources\Academic\ClassGroups\ClassGroupResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditClassGroup extends EditRecord
{
    protected static string $resource = ClassGroupResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make()->visible(fn () => auth()->user()?->tenant?->isDemoTenant() !== true),
        ];
    }
}
