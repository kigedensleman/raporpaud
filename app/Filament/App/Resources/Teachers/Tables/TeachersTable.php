<?php

namespace App\Filament\App\Resources\Teachers\Tables;

use Filament\Actions\EditAction;
use Filament\Actions\ViewAction;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class TeachersTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('name')
                    ->label('Nama Guru')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('nip')
                    ->label('NIP / NUPTK')
                    ->placeholder('-'),
                TextColumn::make('email')
                    ->label('Email Login')
                    ->searchable(),
                IconColumn::make('is_active')
                    ->label('Aktif')
                    ->boolean(),
            ])
            ->recordActions([
                ViewAction::make()
                    ->label('Lihat')
                    ->visible(fn (): bool => ! app(\App\Services\TenantProductAccess::class)->canEditSelectedTenant()),
                EditAction::make()
                    ->label('Ubah')
                    ->visible(fn (): bool => app(\App\Services\TenantProductAccess::class)->canEditSelectedTenant())
                    ->authorize(fn (): bool => app(\App\Services\TenantProductAccess::class)->canEditSelectedTenant()),
            ]);
    }
}
