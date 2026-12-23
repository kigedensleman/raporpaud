<?php

namespace App\Filament\App\Resources\Academic\Students\Tables;

use App\Services\FilamentSelectedTenantAccess;
use Filament\Actions\Action;
use Filament\Actions\EditAction;
use Filament\Actions\ViewAction;
use App\Filament\App\Resources\Academic\Students\StudentResource;
use App\Models\Academic\Student;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Filament\Actions\DeleteAction;


class StudentsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('full_name')->label('Nama Lengkap')->searchable()->sortable(),
                TextColumn::make('nickname')->label('Panggilan')->searchable(),
                TextColumn::make('classGroup.name')->label('Kelompok')->sortable(),
                TextColumn::make('gender')->label('L/P'),
                TextColumn::make('parent_name')->label('Orang Tua'),
                TextColumn::make('status')->label('Status')->badge(),
            ])
         ->recordActions([
    ViewAction::make()
                    ->label('Lihat')
                    ->visible(fn (): bool => ! app(\App\Services\TenantProductAccess::class)->canEditSelectedTenant()),
                EditAction::make()
                    ->label('Ubah')
                    ->visible(fn (): bool => app(\App\Services\TenantProductAccess::class)->canEditSelectedTenant())
                    ->authorize(fn (): bool => app(\App\Services\TenantProductAccess::class)->canEditSelectedTenant()),
    Action::make('portfolio')
        ->label('Portofolio')
        ->color('info')
        ->url(fn (Student $record): string => StudentResource::getUrl('portfolio', ['record' => $record])),
    DeleteAction::make()->visible(fn () => app(FilamentSelectedTenantAccess::class)->isSelectedTenantNonDemo() && app(\App\Services\TenantProductAccess::class)->canEditSelectedTenant()),
            ]);
    }
}
