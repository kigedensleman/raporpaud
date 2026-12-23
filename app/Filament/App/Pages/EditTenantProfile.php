<?php

namespace App\Filament\App\Pages;

use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Pages\Tenancy\EditTenantProfile as BaseEditTenantProfile;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use App\Services\FilamentSelectedTenantAccess;
use App\Services\TenantProductAccess;
use Filament\Facades\Filament;
use Illuminate\Database\Eloquent\Model;

class EditTenantProfile extends BaseEditTenantProfile
{
    public static function canView(Model $tenant): bool
    {
        $user = auth()->user();

        $selectedTenant = $tenant instanceof \App\Models\Core\Tenant ? $tenant : null;

        return $user instanceof \App\Models\User
            && $selectedTenant
            && app(TenantProductAccess::class)->canView($selectedTenant)
            && app(FilamentSelectedTenantAccess::class)->allowsFor($user, $selectedTenant, 'tenant_admin');
    }

    public static function getLabel(): string
    {
        return 'Profil & Pengaturan Rapor';
    }

    protected function beforeSave(): void
    {
        app(TenantProductAccess::class)->abortUnlessCanEdit(
            Filament::getTenant() instanceof \App\Models\Core\Tenant ? Filament::getTenant() : null,
        );
    }

    protected function getFormActions(): array
    {
        if (! app(TenantProductAccess::class)->canEditSelectedTenant()) {
            return [];
        }

        return parent::getFormActions();
    }

    public function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Identitas & Wilayah Lembaga PAUD')
                    ->description('Data ini akan otomatis tercetak pada Sampul Buku Rapor, Kop Surat, dan Tanda Tangan.')
                    ->schema([
                        FileUpload::make('logo_path')
                            ->label('Logo Lembaga / Kabupaten')
                            ->image()
                            ->disk('public')
                            ->directory('tenants/logos')
                            ->imageResizeMode('contain')
                            ->imageResizeTargetWidth('400')
                            ->columnSpanFull(),
                        TextInput::make('name')
                            ->label('Nama Lembaga PAUD')
                            ->required(),
                        TextInput::make('npsn')
                            ->label('NPSN'),
                        TextInput::make('headmaster_name')
                            ->label('Nama Kepala PAUD')
                            ->required(),
                        TextInput::make('headmaster_nip')
                            ->label('NIP / NUPTK Kepala PAUD'),
                        TextInput::make('phone')
                            ->label('Nomor Telepon / WhatsApp'),
                        TextInput::make('village')
                            ->label('Desa / Kelurahan'),
                        TextInput::make('district')
                            ->label('Kecamatan'),
                        TextInput::make('regency')
                            ->label('Kabupaten / Kota')
                            ->default('Kabupaten Indramayu'),
                        TextInput::make('province')
                            ->label('Provinsi')
                            ->default('Jawa Barat'),
                        Textarea::make('address')
                            ->label('Alamat Jalan / Dusun / RT-RW')
                            ->rows(2)
                            ->columnSpanFull(),
                    ])->columns(2)
                    ->disabled(fn (): bool => app(TenantProductAccess::class)->isSelectedTenantReadOnly()),

                Section::make('Saklar Komponen Buku Rapor (Aktifkan / Nonaktifkan)')
                    ->description('Pilih bagian mana saja yang ingin ditampilkan pada formulir guru dan hasil cetak PDF rapor.')
                    ->schema([
                        Toggle::make('report_settings.enable_cover')
                            ->label('1. Halaman Sampul (Cover) Buku Rapor')
                            ->default(true),
                        Toggle::make('report_settings.enable_biodata')
                            ->label('2. Halaman Keterangan Diri Murid (Biodata Lengkap)')
                            ->default(true),
                        Toggle::make('report_settings.enable_atp_checklist')
                            ->label('3. Tabel Ceklis ATP (BM = Belum Muncul / SM = Sudah Muncul)')
                            ->default(true),
                        Toggle::make('report_settings.enable_religion_moral')
                            ->label('4. Narasi Elemen: Nilai Agama dan Budi Pekerti')
                            ->default(true),
                        Toggle::make('report_settings.enable_identity')
                            ->label('5. Narasi Elemen: Jati Diri')
                            ->default(true),
                        Toggle::make('report_settings.enable_literacy_steam')
                            ->label('6. Narasi Elemen: Dasar-Dasar Literasi & STEAM')
                            ->default(true),
                        Toggle::make('report_settings.enable_7_habits')
                            ->label('7. Narasi: 7 Kebiasaan Anak Indonesia Hebat')
                            ->default(true),
                        Toggle::make('report_settings.enable_p5')
                            ->label('8. Narasi: Projek Penguatan Profil Pelajar Pancasila (P5)')
                            ->default(false),
                        Toggle::make('report_settings.enable_physical_attendance')
                            ->label('9. Pertumbuhan Fisik (TB/BB) & Ketidakhadiran')
                            ->default(true),
                        Toggle::make('report_settings.enable_teacher_reflection')
                            ->label('10. Kolom Refleksi Guru')
                            ->default(true),
                        Toggle::make('report_settings.enable_parent_feedback')
                            ->label('11. Kolom Refleksi / Tanggapan Orang Tua')
                            ->default(true),
                        Toggle::make('report_settings.enable_mutation_sheet')
                            ->label('12. Lembar Keterangan Mutasi (Pindah Sekolah)')
                            ->default(false),
                    ])->columns(2)
                    ->disabled(fn (): bool => app(TenantProductAccess::class)->isSelectedTenantReadOnly()),
            ]);
    }
}
