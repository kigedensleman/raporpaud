<?php

namespace App\Filament\App\Resources\Academic\Students\Pages;

use App\Filament\App\Resources\Academic\Students\StudentResource;
use App\Services\FilamentSelectedTenantAccess;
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
                ->visible(fn (): bool => app(FilamentSelectedTenantAccess::class)->allows('tenant_admin')
                    && app(\App\Services\TenantProductAccess::class)->canEditSelectedTenant())
                ->url(fn (): string => route('app.dapodik-import', ['tenant' => Filament::getTenant()->slug])),
            CreateAction::make()
                ->label('Tambah Siswa'),
        ];
    }
}
