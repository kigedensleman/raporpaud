<?php

namespace App\Filament\App\Resources\Paud\PaudReports\Tables;

use App\Models\Paud\PaudReport;
use Filament\Actions\Action;
use Filament\Actions\EditAction;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class PaudReportsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('student.full_name')
                    ->label('Nama Siswa')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('student.classGroup.name')
                    ->label('Kelompok')
                    ->sortable(),
                TextColumn::make('academicPeriod.name')
                    ->label('Semester'),
                TextColumn::make('status')
                    ->label('Status')
                    ->badge()
                    ->color(fn (string $state): string => match ($state) {
                        'draft' => 'warning',
                        'published' => 'success',
                    })
                    ->formatStateUsing(fn (string $state): string => match ($state) {
                        'draft' => 'Draf',
                        'published' => 'Final',
                    }),
            ])
            ->recordActions([
                EditAction::make(),
                Action::make('print_pdf')
                    ->label('Cetak PDF')
                    ->icon(Heroicon::OutlinedPrinter)
                    ->color('info')
                    ->url(fn (PaudReport $record): string => route('paud.report.print', $record))
                    ->openUrlInNewTab(),
            ]);
    }
}
