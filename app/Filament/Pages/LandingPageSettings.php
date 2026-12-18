<?php

namespace App\Filament\Pages;

use App\Models\Core\SystemSetting;
use BackedEnum;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Concerns\InteractsWithForms;
use Filament\Forms\Contracts\HasForms;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;

class LandingPageSettings extends Page implements HasForms
{
    use InteractsWithForms;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedRectangleStack;
    protected static ?string $navigationLabel = 'Pengaturan Landing';
    protected static ?string $title = 'Pengaturan Halaman Depan';
    protected static ?int $navigationSort = 80;

    protected string $view = 'filament.pages.landing-page-settings';

    public ?array $data = [];

    public function mount(): void
    {
        $this->form->fill([
            'brand_name' => SystemSetting::getValue('landing_brand_name', 'RaporPAUD'),
            'brand_badge' => SystemSetting::getValue('landing_brand_badge', 'Kurikulum Merdeka'),
            'logo_text' => SystemSetting::getValue('landing_logo_text', 'R'),
            'logo_path' => SystemSetting::getValue('landing_logo_path'),
            'hero_pill' => SystemSetting::getValue('landing_hero_pill', 'Untuk KB, TK, RA & SPS se-Indonesia'),
            'hero_title' => SystemSetting::getValue('landing_hero_title', 'Susun Narasi Rapor PAUD Lebih Cepat, Hangat, dan Siap Cetak'),
            'hero_description' => SystemSetting::getValue('landing_hero_description', 'Tak perlu lagi lembur mengetik narasi rapor satu per satu. Cukup centang indikator capaian pembelajaran anak, biarkan asisten cerdas merangkai paragraf alami, unggah foto kegiatan, lalu unduh buku rapor PDF dalam hitungan detik.'),
            'primary_color' => SystemSetting::getValue('landing_primary_color', '#059669'),
            'primary_hover_color' => SystemSetting::getValue('landing_primary_hover_color', '#047857'),
            'whatsapp_number' => SystemSetting::getValue('landing_whatsapp_number', '6289649159955'),
        ]);
    }

    public function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Identitas dan Logo')
                    ->description('Atur nama yang tampil di navbar, lencana, dan logo halaman depan.')
                    ->schema([
                        TextInput::make('brand_name')
                            ->label('Nama aplikasi / tulisan logo')
                            ->required()
                            ->maxLength(60),
                        TextInput::make('brand_badge')
                            ->label('Lencana kecil di samping nama')
                            ->maxLength(60),
                        TextInput::make('logo_text')
                            ->label('Huruf logo jika gambar tidak diunggah')
                            ->maxLength(3)
                            ->default('R'),
                        FileUpload::make('logo_path')
                            ->label('Gambar logo (opsional)')
                            ->image()
                            ->disk('public')
                            ->directory('landing')
                            ->visibility('public')
                            ->maxSize(2048)
                            ->helperText('PNG atau JPG, maksimal 2 MB. Jika kosong, halaman memakai huruf logo di atas.'),
                    ])->columns(2),

                Section::make('Teks Halaman Depan')
                    ->description('Teks ini mengisi label dan bagian utama (hero) pada landing page.')
                    ->schema([
                        TextInput::make('hero_pill')
                            ->label('Label pendek di atas judul')
                            ->required()
                            ->maxLength(100),
                        TextInput::make('hero_title')
                            ->label('Judul utama')
                            ->required()
                            ->maxLength(180)
                            ->columnSpanFull(),
                        Textarea::make('hero_description')
                            ->label('Deskripsi utama')
                            ->required()
                            ->rows(4)
                            ->maxLength(600)
                            ->columnSpanFull(),
                    ])->columns(2),

                Section::make('Warna dan Kontak')
                    ->description('Warna harus berupa kode HEX, misalnya #059669. Nomor WhatsApp gunakan kode negara tanpa tanda + atau spasi.')
                    ->schema([
                        TextInput::make('primary_color')
                            ->label('Warna utama')
                            ->required()
                            ->rule('regex:/^#[0-9A-Fa-f]{6}$/')
                            ->placeholder('#059669'),
                        TextInput::make('primary_hover_color')
                            ->label('Warna utama saat tombol disorot')
                            ->required()
                            ->rule('regex:/^#[0-9A-Fa-f]{6}$/')
                            ->placeholder('#047857'),
                        TextInput::make('whatsapp_number')
                            ->label('Nomor WhatsApp pendaftaran')
                            ->required()
                            ->rule('regex:/^[0-9]{9,15}$/')
                            ->placeholder('6281234567890'),
                    ])->columns(2),
            ])
            ->statePath('data');
    }

    public function save(): void
    {
        $state = $this->form->getState();

        $color = static fn (?string $value, string $fallback): string =>
            is_string($value) && preg_match('/^#[0-9A-Fa-f]{6}$/', $value) ? $value : $fallback;

        SystemSetting::setValue('landing_brand_name', trim($state['brand_name']));
        SystemSetting::setValue('landing_brand_badge', trim($state['brand_badge'] ?? ''));
        SystemSetting::setValue('landing_logo_text', trim($state['logo_text'] ?? 'R'));
        SystemSetting::setValue('landing_logo_path', $state['logo_path'] ?? null);
        SystemSetting::setValue('landing_hero_pill', trim($state['hero_pill']));
        SystemSetting::setValue('landing_hero_title', trim($state['hero_title']));
        SystemSetting::setValue('landing_hero_description', trim($state['hero_description']));
        SystemSetting::setValue('landing_primary_color', $color($state['primary_color'] ?? null, '#059669'));
        SystemSetting::setValue('landing_primary_hover_color', $color($state['primary_hover_color'] ?? null, '#047857'));
        SystemSetting::setValue('landing_whatsapp_number', preg_replace('/\D+/', '', $state['whatsapp_number']));

        Notification::make()
            ->title('Pengaturan halaman depan berhasil disimpan.')
            ->success()
            ->send();
    }
}
