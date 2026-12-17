<?php

namespace App\Filament\Pages;

use App\Models\Core\SystemSetting;
use App\Services\PaudNarrativeGeneratorService;
use BackedEnum;
use Filament\Actions\Action;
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

class AiSettings extends Page implements HasForms
{
    use InteractsWithForms;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedCpuChip;
    protected static ?string $navigationLabel = 'Pengaturan API AI';
    protected static ?string $title = 'Pengaturan Koneksi & API Key AI';
    protected static ?int $navigationSort = 90;

    protected string $view = 'filament.pages.ai-settings';

    public ?array $data = [];

       public function mount(): void
    {
        $this->form->fill([
            'ai_enabled' => SystemSetting::getValue('ai_enabled', '1') === '1',
            'ai_primary_provider' => SystemSetting::getValue('ai_primary_provider', 'gemini'),
            'gemini_api_key' => SystemSetting::getValue('gemini_api_key', env('GEMINI_API_KEY'), true),
            'gemini_model' => SystemSetting::getValue('gemini_model', 'gemini-3.5-flash-lite'),
            'groq_api_key' => SystemSetting::getValue('groq_api_key', env('GROQ_API_KEY'), true),
            'groq_model' => SystemSetting::getValue('groq_model', 'meta-llama/llama-4-scout-17b-16e-instruct'),
            'openrouter_api_key' => SystemSetting::getValue('openrouter_api_key', env('OPENROUTER_API_KEY'), true),
            'openrouter_model' => SystemSetting::getValue('openrouter_model', 'meta-llama/llama-4-scout:free'),
        ]);
    }

    public function form(Schema $schema): Schema
    {
        $runTest = function (string $provider, ?string $apiKey, ?string $model = null) {
            $result = app(PaudNarrativeGeneratorService::class)->testProviderConnection($provider, $apiKey, $model);

            if ($result['success']) {
                Notification::make()
                    ->title('API Key Valid & Aktif!')
                    ->body($result['message'])
                    ->success()
                    ->send();
            } else {
                Notification::make()
                    ->title('Koneksi Gagal')
                    ->body($result['message'])
                    ->danger()
                    ->send();
            }
        };

        return $schema
            ->components([
                Section::make('Kontrol Umum & Prioritas AI')
                    ->description('Sistem otomatis berpindah ke penyedia AI cadangan jika penyedia utama mencapai batas kuota gratis, dan otomatis memakai Templat Dinamis jika semua AI tidak tersedia.')
                    ->schema([
                        Toggle::make('ai_enabled')
                            ->label('Aktifkan Fitur Generator AI')
                            ->helperText('Jika dimatikan, seluruh tombol AI akan langsung menggunakan Templat Dinamis.'),
                        Select::make('ai_primary_provider')
                            ->label('Penyedia AI Utama (Prioritas Pertama)')
                            ->options([
                                'gemini' => 'Google Gemini (gemini-2.5-flash)',
                                'groq' => 'Groq Cloud (Llama 3.3 70B - Super Cepat)',
                                'openrouter' => 'OpenRouter (Multi-Model)',
                            ])
                            ->required(),
                    ])->columns(2),

                Section::make('Kredensial API Key (Terenkripsi Aman di Database)')
                    ->description('Klik tombol "Tes Koneksi" di masing-masing kolom untuk memverifikasi keaktifan API Key sebelum menyimpan.')
                    ->schema([
                          TextInput::make('gemini_api_key')
        ->label('Google Gemini API Key')
        ->password()
        ->revealable()
        ->placeholder('AIzaSy...')
        ->hintAction(
            Action::make('test_gemini')
                ->label('Tes Koneksi')
                ->color('info')
                ->action(fn (Get $get) => $runTest('gemini', $get('gemini_api_key'), $get('gemini_model')))
        ),
    TextInput::make('gemini_model')
        ->label('Model Google Gemini')
        ->default('gemini-3.5-flash-lite'),

    TextInput::make('groq_api_key')
        ->label('Groq API Key')
        ->password()
        ->revealable()
        ->placeholder('gsk_...')
        ->hintAction(
            Action::make('test_groq')
                ->label('Tes Koneksi')
                ->color('info')
                ->action(fn (Get $get) => $runTest('groq', $get('groq_api_key'), $get('groq_model')))
        ),
    TextInput::make('groq_model')
        ->label('Model Groq Cloud')
        ->default('meta-llama/llama-4-scout-17b-16e-instruct')
        ->helperText('Contoh ID aktif di https://groq.com: meta-llama/llama-4-scout-17b-16e-instruct atau llama-3.1-8b-instant'),

    TextInput::make('openrouter_api_key')
        ->label('OpenRouter API Key')
        ->password()
        ->revealable()
        ->placeholder('sk-or-v1-...')
        ->hintAction(
            Action::make('test_openrouter')
                ->label('Tes Koneksi')
                ->color('info')
                ->action(fn (Get $get) => $runTest('openrouter', $get('openrouter_api_key'), $get('openrouter_model')))
        ),
    TextInput::make('openrouter_model')
        ->label('Model OpenRouter')
        ->default('meta-llama/llama-4-scout:free')
                            ->helperText('Gunakan akhiran :free untuk paket gratis, atau hapus :free jika memakai saldo berbayar.'),
                    ])->columns(2),
            ])
            ->statePath('data');
    }

    public function save(): void
    {
        $state = $this->form->getState();

        SystemSetting::setValue('ai_enabled', ($state['ai_enabled'] ?? false) ? '1' : '0');
        SystemSetting::setValue('ai_primary_provider', $state['ai_primary_provider'] ?? 'gemini');
        SystemSetting::setValue('gemini_api_key', $state['gemini_api_key'] ?? null, true);
        SystemSetting::setValue('gemini_model', $state['gemini_model'] ?? 'gemini-3.5-flash-lite');
        SystemSetting::setValue('groq_api_key', $state['groq_api_key'] ?? null, true);
        SystemSetting::setValue('groq_model', $state['groq_model'] ?? 'meta-llama/llama-4-scout-17b-16e-instruct');
        SystemSetting::setValue('openrouter_api_key', $state['openrouter_api_key'] ?? null, true);
        SystemSetting::setValue('openrouter_model', $state['openrouter_model'] ?? 'meta-llama/llama-4-scout:free');

        Notification::make()
            ->title('Pengaturan API AI berhasil disimpan!')
            ->success()
            ->send();
    }
}
