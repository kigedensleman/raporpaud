<?php

namespace App\Filament\App\Resources\Paud\PaudLearningObjectives\Schemas;

use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class PaudLearningObjectiveForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Tujuan Pembelajaran')
                    ->schema([
                Select::make('aspect')
                    ->label('Elemen Capaian Pembelajaran')
                    ->options([
                        'religion_moral' => '1. Nilai Agama dan Budi Pekerti',
                        'identity' => '2. Jati Diri',
                        'literacy_steam' => '3. Dasar-Dasar Literasi & STEAM',
                        'p5' => '4. Projek P5',
                    ])
                    ->required(),
                Select::make('level')
                    ->label('Kelompok Usia (Opsional)')
                    ->options([
                        'KB' => 'Kelompok Bermain (KB)',
                        'TK-A' => 'TK A (4-5 Tahun)',
                        'TK-B' => 'TK B (5-6 Tahun)',
                    ])
                    ->placeholder('Berlaku untuk Semua Kelompok'),
                TextInput::make('sub_element')
                    ->label('Subelemen')
                    ->helperText('Kelompok capaian yang menaungi Tujuan Pembelajaran ini.')
                    ->required(),
                TextInput::make('learning_goal')
                    ->label('Tujuan Pembelajaran')
                    ->helperText('Tujuan yang menjadi dasar ringkasan narasi. Rincian indikator ATP diisi pada kolom berikut.')
                    ->required(),
                Textarea::make('phrase')
                    ->label('Indikator ATP (Alur Tujuan Pembelajaran)')
                    ->placeholder('Contoh: menghafal doa-doa harian dan surat pendek pilihan')
                    ->helperText('Tulis satu indikator ATP yang dapat dinilai dengan ceklis BM/SM. Narasi rapor diringkas berdasarkan Tujuan Pembelajaran.')
                    ->rows(3)
                    ->required()
                    ->columnSpanFull(),
                Toggle::make('is_active')
                    ->label('Aktif')
                    ->default(true),
            ])
                    ->disabled(fn (): bool => app(\App\Services\TenantProductAccess::class)->isSelectedTenantReadOnly()),
            ]);
    }
}
