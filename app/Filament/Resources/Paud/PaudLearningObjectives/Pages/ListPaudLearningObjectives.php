<?php

namespace App\Filament\Resources\Paud\PaudLearningObjectives\Pages;

use App\Filament\Resources\Paud\PaudLearningObjectives\PaudLearningObjectiveResource;
use App\Models\Paud\PaudLearningObjective;
use App\Services\PaudNarrativeGeneratorService;
use Filament\Actions\Action;
use Filament\Actions\CreateAction;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ListRecords;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;

class ListPaudLearningObjectives extends ListRecords
{
    protected static string $resource = PaudLearningObjectiveResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Action::make('generate_ai_objectives')
                ->label('Generate Indikator (AI)')
                ->color('success')
                ->modalHeading('Asisten AI Penyusun Bank Indikator PAUD')
                ->modalDescription('Susun beberapa indikator sekaligus menggunakan AI, lalu periksa atau edit pada daftar draf di bawah sebelum disimpan.')
                ->modalSubmitActionLabel('Simpan Semua Draf ke Bank Indikator')
                ->form([
                    Select::make('aspect')
                        ->label('Elemen Capaian Pembelajaran')
                        ->options([
                            'religion_moral' => 'Nilai Agama dan Budi Pekerti',
                            'identity' => 'Jati Diri',
                            'literacy_steam' => 'Dasar-Dasar Literasi & STEAM',
                            'p5' => 'Projek Penguatan Profil Pelajar Pancasila (P5)',
                        ])
                        ->required(),
                    Select::make('level')
                        ->label('Kelompok Usia (Opsional)')
                        ->options([
                            'KB' => 'Kelompok Bermain (KB)',
                            'TK-A' => 'TK A (4-5 Tahun)',
                            'TK-B' => 'TK B (5-6 Tahun)',
                        ])
                        ->placeholder('Semua Kelompok Usia'),
                    TextInput::make('topic')
                        ->label('Fokus / Tema Tambahan (Opsional)')
                        ->placeholder('Contoh: adab makan, kemandirian, sains air, atau motorik halus'),
                    Select::make('count')
                        ->label('Jumlah Indikator')
                        ->options([
                            3 => '3 Indikator',
                            5 => '5 Indikator',
                            8 => '8 Indikator',
                        ])
                        ->default(5)
                        ->required(),

                    // Tombol eksekusi AI yang langsung mengisi Repeater Draf di bawahnya
                    \Filament\Schemas\Components\Actions::make([
                        Action::make('run_ai_draft')
                            ->label('Buat Draf Indikator Sekarang')
                            ->color('info')
                            ->action(function (Get $get, Set $set) {
                                $aspect = $get('aspect');
                                if (! $aspect) {
                                    Notification::make()->title('Pilih Elemen Capaian terlebih dahulu.')->warning()->send();
                                    return;
                                }

                                $aspectLabels = [
                                    'religion_moral' => 'Nilai Agama dan Budi Pekerti',
                                    'identity' => 'Jati Diri',
                                    'literacy_steam' => 'Dasar-Dasar Literasi, Matematika, Sains, Teknologi, Rekayasa, dan Seni',
                                    'p5' => 'Projek Penguatan Profil Pelajar Pancasila (P5)',
                                ];

                                $phrases = app(PaudNarrativeGeneratorService::class)->generateLearningObjectives(
                                    aspectLabel: $aspectLabels[$aspect],
                                    level: $get('level'),
                                    topic: $get('topic'),
                                    count: (int) ($get('count') ?? 5)
                                );

                                if (empty($phrases)) {
                                    Notification::make()
                                        ->title('Gagal menyusun draf AI')
                                        ->body('Pastikan API Key AI sudah terisi di .env atau coba beberapa saat lagi.')
                                        ->danger()
                                        ->send();
                                    return;
                                }

                                $draftItems = array_map(fn ($phrase) => ['phrase' => $phrase], $phrases);
                                $set('draft_objectives', $draftItems);

                                Notification::make()
                                    ->title(count($draftItems) . ' Draf Indikator Berhasil Dibuat!')
                                    ->body('Silakan periksa atau edit kalimatnya di bawah sebelum menekan Simpan.')
                                    ->success()
                                    ->send();
                            }),
                    ]),

                    // Daftar Draf yang Bisa Diedit / Dihapus Sebelum Disimpan
                    Repeater::make('draft_objectives')
                        ->label('Draf Indikator Hasil AI (Silakan Edit Sebelum Disimpan)')
                        ->schema([
                            Textarea::make('phrase')
                                ->label('Frasa Indikator')
                                ->rows(2)
                                ->required(),
                        ])
                        ->defaultItems(0)
                        ->addActionLabel('+ Tambah Baris Manual')
                        ->columnSpanFull(),
                ])
                ->action(function (array $data) {
                    $drafts = $data['draft_objectives'] ?? [];
                    if (empty($drafts)) {
                        Notification::make()->title('Belum ada draf indikator untuk disimpan.')->warning()->send();
                        return;
                    }

                    $savedCount = 0;
                    foreach ($drafts as $item) {
                        if (! empty($item['phrase'])) {
                            PaudLearningObjective::firstOrCreate(
                                [
                                    'tenant_id' => null,
                                    'aspect' => $data['aspect'],
                                    'phrase' => trim($item['phrase']),
                                ],
                                [
                                    'level' => $data['level'] ?? null,
                                    'is_active' => true,
                                ]
                            );
                            $savedCount++;
                        }
                    }

                    Notification::make()
                        ->title("Berhasil menyimpan {$savedCount} indikator baru ke Bank Indikator!")
                        ->success()
                        ->send();
                }),

            CreateAction::make()
                ->label('Tambah Manual'),
        ];
    }
}
