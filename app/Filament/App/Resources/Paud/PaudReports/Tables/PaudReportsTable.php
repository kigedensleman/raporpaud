<?php

namespace App\Filament\App\Resources\Paud\PaudReports\Tables;

use App\Models\Paud\PaudReport;
use App\Services\FilamentSelectedTenantAccess;
use Filament\Actions\Action;
use Filament\Actions\EditAction;
use Filament\Actions\ViewAction;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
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
                        'draft' => 'gray',
                        'submitted' => 'info',
                        'changes_requested' => 'warning',
                        'published' => 'success',
                        default => 'gray',
                    })
                    ->formatStateUsing(fn (string $state): string => match ($state) {
                        'draft' => 'Draf',
                        'submitted' => 'Menunggu Tinjauan',
                        'changes_requested' => 'Perlu Revisi',
                        'published' => 'Final',
                        default => ucfirst(str_replace('_', ' ', $state)),
                    }),
            ])
            ->filters([
                SelectFilter::make('status')
                    ->label('Status Rapor')
                    ->options([
                        'draft' => 'Draf',
                        'submitted' => 'Menunggu Tinjauan',
                        'changes_requested' => 'Perlu Revisi',
                        'published' => 'Final',
                    ]),
            ])
            ->recordActions([
                ViewAction::make()
                    ->label('Lihat')
                    ->visible(fn (): bool => ! app(\App\Services\TenantProductAccess::class)->canEditSelectedTenant()),
                EditAction::make()
                    ->label('Ubah')
                    ->visible(fn (PaudReport $record): bool => app(\App\Services\TenantProductAccess::class)->canEditSelectedTenant()
                        && (app(FilamentSelectedTenantAccess::class)->allows('tenant_admin')
                            || (app(FilamentSelectedTenantAccess::class)->allows('teacher')
                                && in_array($record->status, ['draft', 'changes_requested'], true))))
                    ->authorize(fn (): bool => app(\App\Services\TenantProductAccess::class)->canEditSelectedTenant()),
                Action::make('print_pdf')
                    ->visible(fn (PaudReport $record): bool => app(\App\Services\TenantProductAccess::class)->canPrint($record->tenant))
                    ->label('Cetak PDF')
                    ->icon(Heroicon::OutlinedPrinter)
                    ->color('info')
                    ->url(fn (PaudReport $record): string => route('paud.report.print', $record))
                    ->openUrlInNewTab(),
            ]);
    }
}
