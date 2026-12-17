<?php

namespace App\Filament\Resources\Paud\PaudLearningObjectives\Pages;

use App\Filament\Resources\Paud\PaudLearningObjectives\PaudLearningObjectiveResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditPaudLearningObjective extends EditRecord
{
    protected static string $resource = PaudLearningObjectiveResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make(),
        ];
    }
}
