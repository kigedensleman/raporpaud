<?php

namespace App\Filament\App\Resources\Academic\ClassGroups\Tables;

use App\Services\FilamentSelectedTenantAccess;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Actions\ViewAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class ClassGroupsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('academicPeriod.academic_year')->label('Tahun Ajaran'),
                TextColumn::make('academicPeriod.name')->label('Semester'),
                TextColumn::make('name')->label('Nama Kelompok')->searchable(),
                TextColumn::make('level')->label('Jenjang')->badge(),
                TextColumn::make('homeroomTeacher.name')->label('Wali Kelas')->placeholder('-'),
            ])
            ->recordActions([
                ViewAction::make()
                    ->label('Lihat')
                    ->visible(fn (): bool => ! app(\App\Services\TenantProductAccess::class)->canEditSelectedTenant()),
                EditAction::make()
                    ->label('Ubah')
                    ->visible(fn (): bool => app(\App\Services\TenantProductAccess::class)->canEditSelectedTenant())
                    ->authorize(fn (): bool => app(\App\Services\TenantProductAccess::class)->canEditSelectedTenant()),
                DeleteAction::make()->visible(fn () => app(FilamentSelectedTenantAccess::class)->isSelectedTenantNonDemo() && app(\App\Services\TenantProductAccess::class)->canEditSelectedTenant()),
            ]);
    }
}
