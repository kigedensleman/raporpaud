<?php

namespace App\Filament\App\Resources\Paud\PaudLearningObjectives\Pages;

use App\Filament\App\Resources\Paud\PaudLearningObjectives\PaudLearningObjectiveResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListPaudLearningObjectives extends ListRecords
{
    protected static string $resource = PaudLearningObjectiveResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}
