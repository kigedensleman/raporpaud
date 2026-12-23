<?php

namespace App\Filament\App\Resources\Academic\ClassGroups\Schemas;

use Filament\Facades\Filament;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Illuminate\Database\Eloquent\Builder;

class ClassGroupForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Data Kelompok Kelas')
                    ->schema([
                Select::make('academic_period_id')
                    ->label('Tahun Ajaran & Semester')
                    ->relationship(
                        name: 'academicPeriod',
                        titleAttribute: 'name',
                        modifyQueryUsing: fn (Builder $query) => $query->where('tenant_id', Filament::getTenant()->id)
                    )
                    ->getOptionLabelFromRecordUsing(fn ($record) => "{$record->academic_year} - {$record->name}")
                    ->required(),
                TextInput::make('name')
                    ->label('Nama Rombel / Kelompok')
                    ->placeholder('Contoh: Kelompok B (Usia 5-6 Tahun)')
                    ->required(),
                Select::make('level')
                    ->label('Jenjang Kelompok')
                    ->options([
                        'KB' => 'Kelompok Bermain (KB)',
                        'TK-A' => 'TK A (Usia 4-5 Tahun)',
                        'TK-B' => 'TK B (Usia 5-6 Tahun)',
                        'TPA' => 'Taman Penitipan Anak (TPA)',
                    ]),
                Select::make('homeroom_teacher_id')
                    ->label('Wali Kelas / Guru Pendamping')
                    ->relationship(
                        name: 'homeroomTeacher',
                        titleAttribute: 'name',
                        modifyQueryUsing: fn (Builder $query) => $query->where('tenant_id', Filament::getTenant()->id)
                    )
                    ->searchable()
                    ->preload(),
            ])
                    ->disabled(fn (): bool => app(\App\Services\TenantProductAccess::class)->isSelectedTenantReadOnly()),
            ]);
    }
}
