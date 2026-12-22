<?php

namespace App\Filament\App\Resources\Academic\Students\Pages;

use App\Filament\App\Resources\Academic\Students\StudentResource;
use Filament\Actions\Action;
use Filament\Actions\CreateAction;
use Filament\Facades\Filament;
use Filament\Resources\Pages\ListRecords;

class ListStudents extends ListRecords
{
    protected static string $resource = StudentResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Action::make('dapodikImport')
                ->label('Impor Dapodik (aman)')
                ->icon('heroicon-o-arrow-up-tray')
                ->color('success')
                ->visible(fn (): bool => auth()->user()?->role === 'tenant_admin' && Filament::getTenant() !== null)
                ->url(fn (): string => route('app.dapodik-import', ['tenant' => Filament::getTenant()->slug])),
            CreateAction::make()
                ->label('Tambah Siswa'),
        ];
    }
}
