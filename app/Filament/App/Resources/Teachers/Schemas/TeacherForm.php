<?php

namespace App\Filament\App\Resources\Teachers\Schemas;

use Filament\Forms\Components\Hidden;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class TeacherForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Identitas & Akun Guru')
                    ->schema([
                        Hidden::make('role')
                            ->default('teacher'),
                        TextInput::make('name')
                            ->label('Nama Lengkap Guru (beserta Gelar)')
                            ->placeholder('Contoh: Siti Aminah, S.Pd.')
                            ->required(),
                        TextInput::make('nip')
                            ->label('NIP / NUPTK')
                            ->placeholder('Opsional'),
                        TextInput::make('email')
                            ->label('Email Login')
                            ->email()
                            ->required()
                            ->unique(ignoreRecord: true),
                        TextInput::make('password')
                            ->label('Kata Sandi')
                            ->password()
                            ->revealable()
                            ->dehydrated(fn ($state) => filled($state))
                            ->required(fn (string $context): bool => $context === 'create')
                            ->helperText('Kosongkan saat edit jika tidak ingin mengubah kata sandi guru.'),
                        Toggle::make('is_active')
                            ->label('Status Akun Aktif')
                            ->default(true),
                    ])->columns(2)
                    ->disabled(fn (): bool => app(\App\Services\TenantProductAccess::class)->isSelectedTenantReadOnly()),
            ]);
    }
}
