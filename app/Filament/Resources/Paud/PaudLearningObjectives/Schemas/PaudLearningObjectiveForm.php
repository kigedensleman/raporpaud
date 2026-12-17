<?php

namespace App\Filament\Resources\Paud\PaudLearningObjectives\Schemas;

use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Schema;

class PaudLearningObjectiveForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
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
                Textarea::make('phrase')
                    ->label('Frasa Indikator Perilaku Anak')
                    ->placeholder('Contoh: mengenal dan melafalkan doa-doa harian sebelum dan sesudah kegiatan')
                    ->helperText('Tulis dalam huruf kecil di awal kalimat agar menyatu alami saat digabung dengan "Ananda [Nama] menunjukkan perkembangan baik dalam..."')
                    ->rows(3)
                    ->required()
                    ->columnSpanFull(),
                Toggle::make('is_active')
                    ->label('Aktif')
                    ->default(true),
            ]);
    }
}
