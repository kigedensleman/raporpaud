<?php

namespace App\Filament\App\Resources\Academic\AcademicPeriods\Tables;

use App\Services\FilamentSelectedTenantAccess;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Actions\ViewAction;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class AcademicPeriodsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('academic_year')->label('Tahun Pelajaran')->sortable(),
                TextColumn::make('name')->label('Semester')->searchable(),
                TextColumn::make('report_date')->label('Tanggal Rapor')->date('d M Y'),
                IconColumn::make('is_active')->label('Aktif')->boolean(),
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
