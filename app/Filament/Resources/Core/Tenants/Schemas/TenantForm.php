<?php

namespace App\Filament\Resources\Core\Tenants\Schemas;

use Filament\Forms\Components\CheckboxList;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Illuminate\Support\Str;

class TenantForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Identitas Lembaga Penyewa')
                    ->schema([
                        TextInput::make('name')
                            ->label('Nama Lembaga')
                            ->placeholder('Contoh: PAUD Melati Indah')
                            ->required()
                            ->live(onBlur: true)
                            ->afterStateUpdated(fn ($state, callable $set) => $set('slug', Str::slug($state))),
                        TextInput::make('slug')
                            ->label('Slug URL')
                            ->required()
                            ->unique(ignoreRecord: true),
                        Select::make('institution_type')
                            ->label('Jenjang / Jenis Lembaga')
                            ->options([
                                'paud' => 'PAUD / TK / KB',
                                'pesantren' => 'Pondok Pesantren',
                                'school' => 'Sekolah / Madrasah',
                                'campus' => 'Kampus / Akademi',
                            ])
                            ->default('paud')
                            ->required(),
                        TextInput::make('npsn')
                            ->label('NPSN / Kode Lembaga'),
                        TextInput::make('headmaster_name')
                            ->label('Nama Kepala Sekolah / Pimpinan'),
                        TextInput::make('phone')
                            ->label('No. WhatsApp Pengelola'),
                        Textarea::make('address')
                            ->label('Alamat Lengkap')
                            ->columnSpanFull(),
                    ])->columns(2),

                Section::make('Pengaturan Sewa & Modul')
                    ->schema([
                        CheckboxList::make('active_modules')
                            ->label('Modul Aktif')
                            ->options([
                                'rapor_paud' => 'Rapor Digital PAUD (Kurikulum Merdeka)',
                                'spp' => 'Keuangan & Pembayaran SPP',
                                'tahfidz' => 'Setoran Hafalan / Tahfidz',
                            ])
                            ->default(['rapor_paud']),
                        DatePicker::make('subscription_ends_at')
                            ->label('Masa Aktif Sewa Sampai')
                            ->helperText('Kosongkan jika akses tanpa batas waktu (uji coba/demo).'),
                        Toggle::make('is_active')
                            ->label('Status Lembaga Aktif')
                            ->default(true),
                    ])->columns(2),
            ]);
    }
}
