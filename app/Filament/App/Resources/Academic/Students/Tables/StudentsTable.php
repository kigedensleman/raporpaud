<?php

namespace App\Filament\App\Resources\Academic\Students\Tables;

use Filament\Actions\EditAction;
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
    EditAction::make(),
    DeleteAction::make(),
            ]);
    }
}
