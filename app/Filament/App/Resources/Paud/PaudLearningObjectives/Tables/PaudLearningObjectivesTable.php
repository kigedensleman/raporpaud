<?php

namespace App\Filament\App\Resources\Paud\PaudLearningObjectives\Tables;

use App\Services\FilamentSelectedTenantAccess;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Actions\ViewAction;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class PaudLearningObjectivesTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('aspect')
                    ->label('Elemen')
                    ->badge()
                    ->formatStateUsing(fn (string $state): string => match ($state) {
                        'religion_moral' => 'Agama & Budi Pekerti',
                        'identity' => 'Jati Diri',
                        'literacy_steam' => 'Literasi & STEAM',
                        'p5' => 'Projek P5',
                        default => $state,
                    }),
                TextColumn::make('phrase')
                    ->label('Frasa Indikator')
                    ->searchable()
                    ->wrap(),
                TextColumn::make('level')
                    ->label('Kelompok')
                    ->placeholder('Semua'),
                IconColumn::make('is_active')
                    ->label('Aktif')
                    ->boolean(),
            ])
            ->filters([
                SelectFilter::make('aspect')
                    ->label('Filter Elemen')
                    ->options([
                        'religion_moral' => 'Nilai Agama & Budi Pekerti',
                        'identity' => 'Jati Diri',
                        'literacy_steam' => 'Literasi & STEAM',
                        'p5' => 'Projek P5',
                    ]),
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
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make()->visible(fn () => app(FilamentSelectedTenantAccess::class)->isSelectedTenantNonDemo() && app(\App\Services\TenantProductAccess::class)->canEditSelectedTenant()),
                ]),
            ]);
    }
}
