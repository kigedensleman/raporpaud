<?php

namespace App\Filament\Pages;

use App\Models\Core\SystemSetting;
use App\Services\FonnteWhatsAppSender;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\Placeholder;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Forms\Concerns\InteractsWithForms;
use Filament\Forms\Contracts\HasForms;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;

class WhatsAppOtpSettings extends Page implements HasForms
{
    use InteractsWithForms;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedRectangleStack;

    protected static ?string $navigationLabel = 'Pengaturan OTP WhatsApp';

    protected static ?string $title = 'Pengaturan Provider OTP WhatsApp';

    protected static ?int $navigationSort = 91;

    protected string $view = 'filament.pages.whatsapp-otp-settings';

    public ?array $data = [];

    public function mount(): void
    {
        $this->form->fill([
            'provider' => SystemSetting::getValue('whatsapp_otp_provider', 'none'),
            'has_fonnte_token' => filled(SystemSetting::getValue('whatsapp_otp_fonnte_token', null, true)),
            'has_wablas_token' => filled(SystemSetting::getValue('whatsapp_otp_wablas_token', null, true)),
            'has_wablas_secret' => filled(SystemSetting::getValue('whatsapp_otp_wablas_secret', null, true)),
            'has_qontak_client_id' => filled(SystemSetting::getValue('whatsapp_otp_qontak_client_id', null, true)),
            'has_qontak_client_secret' => filled(SystemSetting::getValue('whatsapp_otp_qontak_client_secret', null, true)),
            'has_qontak_refresh_token' => filled(SystemSetting::getValue('whatsapp_otp_qontak_refresh_token', null, true)),
            'qontak_channel_id' => SystemSetting::getValue('whatsapp_otp_qontak_channel_id'),
            'qontak_template_id' => SystemSetting::getValue('whatsapp_otp_qontak_template_id'),
            'fonnte_token' => null,
            'test_phone' => null,
            'wablas_token' => null,
            'wablas_secret' => null,
            'qontak_client_id' => null,
            'qontak_client_secret' => null,
            'qontak_refresh_token' => null,
            'clear_selected_provider_credentials' => false,
        ]);
    }

    public function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Pilih Provider')
                    ->description('Konfigurasi ini bersifat global dan hanya dapat diubah dari panel /admin oleh super admin.')
                    ->schema([
                        Select::make('provider')
                            ->label('Provider WhatsApp')
                            ->options([
                                'none' => 'Belum dipilih / belum aktif',
                                'fonnte' => 'Fonnte',
                                'wablas' => 'Wablas',
                                'qontak' => 'Mekari Qontak (WhatsApp Business API resmi)',
                            ])
                            ->required()
                            ->live(),
                        Placeholder::make('otp_stage_note')
                            ->label('Status integrasi')
                            ->content('Tahap ini hanya menyimpan pilihan provider dan kredensial secara terenkripsi. Pengiriman OTP dan login orang tua belum diaktifkan sampai adapter provider diuji pada tahap berikutnya.'),
                    ])->columns(2),

                Section::make('Kredensial Fonnte')
                    ->description('Fonnte mendukung pengiriman OTP. Pastikan kebijakan dan model layanan penyedia sesuai dengan kebutuhan lembaga.')
                    ->visible(fn (Get $get): bool => $get('provider') === 'fonnte')
                    ->schema([
                        Placeholder::make('fonnte_token_status')
                            ->label('Kredensial tersimpan')
                            ->content(fn (Get $get): string => $get('has_fonnte_token') ? 'Token sudah tersimpan (tidak ditampilkan).' : 'Belum ada token tersimpan.'),
                        TextInput::make('fonnte_token')
                            ->label('API Token Fonnte')
                            ->password()
                            ->placeholder('Tempel token baru; kosongkan untuk mempertahankan token tersimpan')
                            ->helperText('Token dienkripsi saat disimpan dan tidak akan ditampilkan kembali.'),
                        TextInput::make('test_phone')
                            ->label('Nomor WhatsApp untuk tes')
                            ->tel()
                            ->placeholder('0812xxxx atau 62812xxxx')
                            ->helperText('Kirim satu pesan tes ke nomor yang bung kuasai atau berizin untuk menerima pesan.')
                            ->hintAction(
                                Action::make('send_fonnte_test')
                                    ->label('Kirim tes')
                                    ->color('info')
                                    ->requiresConfirmation()
                                    ->modalHeading('Kirim satu pesan uji?')
                                    ->modalDescription('Fonnte akan menerima satu pesan tes. Pesan ini tidak berisi data murid.')
                                    ->action(function (Get $get): void {
                                        $result = app(FonnteWhatsAppSender::class)->sendTest(
                                            (string) $get('test_phone'),
                                            $get('fonnte_token'),
                                        );

                                        $notification = Notification::make()
                                            ->title($result['success'] ? 'Pesan uji diterima provider' : 'Tes koneksi gagal')
                                            ->body($result['message']);

                                        ($result['success'] ? $notification->success() : $notification->danger())->send();
                                    }),
                            ),
                    ])->columns(2),

                Section::make('Kredensial Wablas')
                    ->description('Dokumentasi Wablas mengaitkan perangkat pengirim melalui pemindaian QR. Simpan token dan secret hanya pada panel admin.')
                    ->visible(fn (Get $get): bool => $get('provider') === 'wablas')
                    ->schema([
                        Placeholder::make('wablas_token_status')
                            ->label('Token')
                            ->content(fn (Get $get): string => $get('has_wablas_token') ? 'Token sudah tersimpan (tidak ditampilkan).' : 'Belum ada token tersimpan.'),
                        TextInput::make('wablas_token')
                            ->label('API Token Wablas')
                            ->password()
                            ->placeholder('Tempel token baru; kosongkan untuk mempertahankan token tersimpan'),
                        Placeholder::make('wablas_secret_status')
                            ->label('Secret key')
                            ->content(fn (Get $get): string => $get('has_wablas_secret') ? 'Secret sudah tersimpan (tidak ditampilkan).' : 'Belum ada secret tersimpan.'),
                        TextInput::make('wablas_secret')
                            ->label('Secret Key Wablas')
                            ->password()
                            ->placeholder('Tempel secret baru; kosongkan untuk mempertahankan secret tersimpan'),
                    ])->columns(2),

                Section::make('Kredensial Mekari Qontak')
                    ->description('Gunakan kredensial API akun Qontak, ID integrasi saluran WhatsApp, serta ID template autentikasi yang sudah disetujui.')
                    ->visible(fn (Get $get): bool => $get('provider') === 'qontak')
                    ->schema([
                        Placeholder::make('qontak_client_id_status')
                            ->label('Client ID')
                            ->content(fn (Get $get): string => $get('has_qontak_client_id') ? 'Client ID sudah tersimpan (tidak ditampilkan).' : 'Belum ada Client ID tersimpan.'),
                        TextInput::make('qontak_client_id')
                            ->label('Client ID')
                            ->password()
                            ->placeholder('Isi hanya bila menambahkan atau mengganti'),
                        Placeholder::make('qontak_client_secret_status')
                            ->label('Client secret')
                            ->content(fn (Get $get): string => $get('has_qontak_client_secret') ? 'Client secret sudah tersimpan (tidak ditampilkan).' : 'Belum ada client secret tersimpan.'),
                        TextInput::make('qontak_client_secret')
                            ->label('Client Secret')
                            ->password()
                            ->placeholder('Isi hanya bila menambahkan atau mengganti'),
                        Placeholder::make('qontak_refresh_token_status')
                            ->label('Refresh token')
                            ->content(fn (Get $get): string => $get('has_qontak_refresh_token') ? 'Refresh token sudah tersimpan (tidak ditampilkan).' : 'Belum ada refresh token tersimpan.'),
                        TextInput::make('qontak_refresh_token')
                            ->label('Refresh Token')
                            ->password()
                            ->placeholder('Isi hanya bila menambahkan atau mengganti'),
                        TextInput::make('qontak_channel_id')
                            ->label('Channel Integration ID')
                            ->helperText('ID integrasi saluran WhatsApp dari akun Qontak.'),
                        TextInput::make('qontak_template_id')
                            ->label('Template autentikasi / OTP ID')
                            ->helperText('Gunakan template OTP berbahasa Indonesia yang sudah disetujui provider/Meta.'),
                    ])->columns(2),

                Section::make('Pengelolaan Kredensial')
                    ->schema([
                        Toggle::make('clear_selected_provider_credentials')
                            ->label('Hapus kredensial provider yang dipilih')
                            ->helperText('Gunakan hanya bila ingin menghapus token/secret provider yang sedang dipilih. Teks ID nonrahasia tetap tersimpan.'),
                    ]),
            ])
            ->statePath('data');
    }

    public function save(): void
    {
        $state = $this->form->getState();
        $provider = $state['provider'] ?? 'none';

        SystemSetting::setValue('whatsapp_otp_provider', $provider);

        $credentialsByProvider = [
            'fonnte' => ['whatsapp_otp_fonnte_token'],
            'wablas' => ['whatsapp_otp_wablas_token', 'whatsapp_otp_wablas_secret'],
            'qontak' => ['whatsapp_otp_qontak_client_id', 'whatsapp_otp_qontak_client_secret', 'whatsapp_otp_qontak_refresh_token'],
        ];

        $fieldsByProvider = [
            'fonnte' => ['fonnte_token' => 'whatsapp_otp_fonnte_token'],
            'wablas' => ['wablas_token' => 'whatsapp_otp_wablas_token', 'wablas_secret' => 'whatsapp_otp_wablas_secret'],
            'qontak' => [
                'qontak_client_id' => 'whatsapp_otp_qontak_client_id',
                'qontak_client_secret' => 'whatsapp_otp_qontak_client_secret',
                'qontak_refresh_token' => 'whatsapp_otp_qontak_refresh_token',
            ],
        ];

        if (($state['clear_selected_provider_credentials'] ?? false) && isset($credentialsByProvider[$provider])) {
            foreach ($credentialsByProvider[$provider] as $key) {
                SystemSetting::setValue($key, null, true);
            }
        }

        foreach ($fieldsByProvider[$provider] ?? [] as $field => $key) {
            if (filled($state[$field] ?? null)) {
                SystemSetting::setValue($key, trim($state[$field]), true);
            }
        }

        if ($provider === 'qontak') {
            SystemSetting::setValue('whatsapp_otp_qontak_channel_id', filled($state['qontak_channel_id'] ?? null) ? trim($state['qontak_channel_id']) : null);
            SystemSetting::setValue('whatsapp_otp_qontak_template_id', filled($state['qontak_template_id'] ?? null) ? trim($state['qontak_template_id']) : null);
        }

        Notification::make()
            ->title('Pengaturan provider OTP WhatsApp disimpan')
            ->body('Kredensial rahasia disimpan terenkripsi. Pengiriman OTP belum aktif pada tahap ini.')
            ->success()
            ->send();

        $this->mount();
    }
}
