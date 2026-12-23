<?php

namespace App\Filament\App\Resources\Academic\Students\Schemas;

use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Illuminate\Database\Eloquent\Builder;

class StudentForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Identitas Utama Anak Didik')
                    ->schema([
                        Select::make('class_group_id')
                            ->label('Kelompok Belajar')
                            ->relationship(
                                name: 'classGroup',
                                titleAttribute: 'name',
                                modifyQueryUsing: function (Builder $query) {
                                    $user = auth()->user();
                                    $tenant = \Filament\Facades\Filament::getTenant();
                                    $authorizer = app(\App\Services\TenantMembershipAuthorizer::class);

                                    if (! $user || ! $tenant || ! $authorizer->allows($user, $tenant)) {
                                        $query->whereRaw('1 = 0');
                                        return;
                                    }

                                    $query->where('tenant_id', $tenant->id);
                                }
                            )
                            ->required(),
                        TextInput::make('full_name')
                            ->label('Nama Lengkap Murid')
                            ->required(),
                        TextInput::make('nickname')
                            ->label('Nama Panggilan')
                            ->helperText('Digunakan untuk menyapa anak dalam narasi rapor.'),
                        Select::make('gender')
                            ->label('Jenis Kelamin')
                            ->options([
                                'L' => 'Laki-laki',
                                'P' => 'Perempuan',
                            ])
                            ->required(),
                        TextInput::make('nis')
                            ->label('Nomor Induk / NIS'),
                        TextInput::make('nisn')
                            ->label('NISN'),
                        TextInput::make('birth_place')
                            ->label('Tempat Lahir'),
                        DatePicker::make('birth_date')
                            ->label('Tanggal Lahir'),
                        Select::make('religion')
                            ->label('Agama')
                            ->options([
                                'Islam' => 'Islam',
                                'Kristen' => 'Kristen',
                                'Katolik' => 'Katolik',
                                'Hindu' => 'Hindu',
                                'Buddha' => 'Buddha',
                                'Konghucu' => 'Konghucu',
                            ])
                            ->default('Islam'),
                        TextInput::make('child_order')
                            ->label('Anak Ke-')
                            ->numeric(),
                        FileUpload::make('photo_path')
                            ->label('Pas Foto Anak (3x4)')
                            ->image()
                            ->disk('local')
                            ->directory('students/photos')
                            ->imageResizeMode('contain')
                            ->imageResizeTargetWidth('400'),
                        Select::make('status')
                            ->label('Status Murid')
                            ->options([
                                'active' => 'Aktif',
                                'graduated' => 'Lulus',
                                'moved' => 'Pindah',
                                'inactive' => 'Non-Aktif',
                            ])
                            ->default('active')
                            ->required(),
                    ])->columns(2)
                    ->disabled(fn (): bool => app(\App\Services\TenantProductAccess::class)->isSelectedTenantReadOnly()),

                Section::make('Keterangan Orang Tua / Wali & Alamat')
                    ->schema([
                        TextInput::make('father_name')->label('Nama Ayah'),
                        TextInput::make('mother_name')->label('Nama Ibu'),
                        TextInput::make('father_job')->label('Pekerjaan Ayah'),
                        TextInput::make('mother_job')->label('Pekerjaan Ibu'),
                        TextInput::make('parent_phone')->label('No. Telepon / WhatsApp Orang Tua')->tel()->helperText('Gunakan nomor WhatsApp aktif; format 08..., +62..., atau 62... diterima.'),
                        TextInput::make('address_street')->label('Alamat Jalan / Blok / RT-RW'),
                        TextInput::make('address_village')->label('Desa / Kelurahan'),
                        TextInput::make('address_district')->label('Kecamatan'),
                        TextInput::make('address_regency')->label('Kabupaten / Kota'),
                        TextInput::make('address_province')->label('Provinsi'),
                    ])->columns(2)
                    ->disabled(fn (): bool => app(\App\Services\TenantProductAccess::class)->isSelectedTenantReadOnly()),
            ]);
    }
}
