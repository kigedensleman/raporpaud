<?php

namespace App\Filament\App\Resources\Academic\AcademicPeriods\Schemas;

use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class AcademicPeriodForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Tahun Ajaran')
                    ->schema([
                TextInput::make('academic_year')
                    ->label('Tahun Pelajaran')
                    ->placeholder('Contoh: 2026/2027')
                    ->required(),
                TextInput::make('name')
                    ->label('Semester / Periode')
                    ->placeholder('Contoh: Semester 1 (Ganjil)')
                    ->required(),
                DatePicker::make('report_date')
                    ->label('Tanggal Pembagian Rapor')
                    ->helperText('Tanggal ini akan tercetak di bagian tanda tangan rapor.'),
                Toggle::make('is_active')
                    ->label('Jadikan Periode Aktif')
                    ->default(true),
            ])
                    ->disabled(fn (): bool => app(\App\Services\TenantProductAccess::class)->isSelectedTenantReadOnly()),
            ]);
    }
}
