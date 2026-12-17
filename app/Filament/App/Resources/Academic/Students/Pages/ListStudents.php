<?php

namespace App\Filament\App\Resources\Academic\Students\Pages;

use App\Filament\App\Resources\Academic\Students\StudentResource;
use App\Filament\Imports\Academic\StudentImporter;
use Filament\Actions\CreateAction;
use Filament\Actions\ImportAction;
use Filament\Resources\Pages\ListRecords;

class ListStudents extends ListRecords
{
    protected static string $resource = StudentResource::class;

    protected function getHeaderActions(): array
    {
        return [
            ImportAction::make()
                ->importer(StudentImporter::class)
                ->label('Import Data Siswa (CSV)')
                ->color('info'),
            CreateAction::make()
                ->label('Tambah Siswa'),
        ];
    }
}
