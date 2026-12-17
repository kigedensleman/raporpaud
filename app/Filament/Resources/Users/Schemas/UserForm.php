<?php

namespace App\Filament\Resources\Users\Schemas;

use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Schema;
use Illuminate\Support\Facades\Hash;

class UserForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Select::make('tenant_id')
                    ->label('Lembaga Penyewa')
                    ->relationship('tenant', 'name')
                    ->searchable()
                    ->preload()
                    ->helperText('Kosongkan khusus jika akun ini adalah Super Admin.'),
                TextInput::make('name')
                    ->label('Nama Lengkap')
                    ->required(),
                TextInput::make('email')
                    ->label('Email Login')
                    ->email()
                    ->required()
                    ->unique(ignoreRecord: true),
                Select::make('role')
                    ->label('Hak Akses (Role)')
                    ->options([
                        'super_admin' => 'Super Admin (Pemilik Sistem)',
                        'tenant_admin' => 'Operator / Admin Sekolah',
                        'teacher' => 'Guru Kelas',
                    ])
                    ->default('tenant_admin')
                    ->required(),
             TextInput::make('password')
    ->label('Kata Sandi')
    ->password()
    ->dehydrated(fn ($state) => filled($state))
    ->required(fn (string $context): bool => $context === 'create'),

                Toggle::make('is_active')
                    ->label('Akun Aktif')
                    ->default(true),
            ]);
    }
}
