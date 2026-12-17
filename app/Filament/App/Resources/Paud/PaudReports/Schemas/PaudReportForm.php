<?php

namespace App\Filament\App\Resources\Paud\PaudReports\Schemas;

use App\Models\Academic\Student;
use App\Models\Paud\PaudLearningObjective;
use App\Services\PaudNarrativeGeneratorService;
use Filament\Actions\Action;
use Filament\Facades\Filament;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Radio;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Tabs;
use Filament\Schemas\Components\Tabs\Tab;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Illuminate\Database\Eloquent\Builder;

class PaudReportForm
{
    public static function configure(Schema $schema): Schema
    {
        $tenant = Filament::getTenant();

        $tabs = [
            // TAB 1: IDENTITAS RAPOR (SELALU AKTIF)
            Tab::make('1. Data Murid & Periode')
                ->schema([
                    Select::make('academic_period_id')
                        ->label('Tahun Ajaran & Semester')
                        ->relationship(
                            name: 'academicPeriod',
                            titleAttribute: 'name',
                            modifyQueryUsing: fn (Builder $query) => $query->where('tenant_id', auth()->user()?->tenant_id)
                        )
                        ->getOptionLabelFromRecordUsing(fn ($record) => "{$record->academic_year} - {$record->name}")
                        ->required(),
                    Select::make('student_id')
                        ->label('Nama Peserta Didik')
                        ->relationship(
                            name: 'student',
                            titleAttribute: 'full_name',
                            modifyQueryUsing: function (Builder $query) {
                                $user = auth()->user();
                                $query->where('tenant_id', $user->tenant_id);

                                if ($user->role === 'teacher') {
                                    $query->whereHas('classGroup', fn (Builder $q) => $q->where('homeroom_teacher_id', $user->id));
                                }
                            }
                        )
                        ->searchable()
                        ->preload()
                        ->live()
                        ->required(),
                    Select::make('status')
                        ->label('Status Rapor')
                        ->options([
                            'draft' => 'Draf (Masih Diedit)',
                            'published' => 'Final (Siap Cetak)',
                        ])
                        ->default('draft')
                        ->required(),
                ])->columns(3),
        ];

        // TAB ELEMEN SESUAI SAKLAR LEMBAGA
        if ($tenant->isReportSectionEnabled('enable_religion_moral', true)) {
            $tabs[] = self::buildAspectTab('Agama & Budi Pekerti', 'religion_moral', 'Nilai Agama dan Budi Pekerti', 'religion_moral_narrative', 'religion_moral_photos', $tenant->isReportSectionEnabled('enable_atp_checklist', true));
        }

        if ($tenant->isReportSectionEnabled('enable_identity', true)) {
            $tabs[] = self::buildAspectTab('Jati Diri', 'identity', 'Jati Diri', 'identity_narrative', 'identity_photos', $tenant->isReportSectionEnabled('enable_atp_checklist', true));
        }

        if ($tenant->isReportSectionEnabled('enable_literacy_steam', true)) {
            $tabs[] = self::buildAspectTab('Literasi & STEAM', 'literacy_steam', 'Dasar-Dasar Literasi, Matematika, Sains, Teknologi, Rekayasa, dan Seni', 'literacy_steam_narrative', 'literacy_steam_photos', $tenant->isReportSectionEnabled('enable_atp_checklist', true));
        }

        if ($tenant->isReportSectionEnabled('enable_7_habits', true)) {
            $tabs[] = self::buildAspectTab('7 Kebiasaan Hebat', 'habits', '7 Kebiasaan Anak Indonesia Hebat', 'habits_narrative', 'habits_photos', false);
        }

        if ($tenant->isReportSectionEnabled('enable_p5', false)) {
            $tabs[] = self::buildAspectTab('Projek P5', 'p5', 'Projek Penguatan Profil Pelajar Pancasila (P5)', 'p5_narrative', 'p5_photos', false);
        }

        // TAB PENUTUP: FISIK, ABSENSI & REFLEKSI
        $closingFields = [];
        if ($tenant->isReportSectionEnabled('enable_physical_attendance', true)) {
            $closingFields[] = TextInput::make('height_cm')->label('Tinggi Badan (cm)')->numeric()->suffix('cm');
            $closingFields[] = TextInput::make('weight_kg')->label('Berat Badan (kg)')->numeric()->suffix('kg');
            $closingFields[] = TextInput::make('sick_days')->label('Sakit (Hari)')->numeric()->default(0);
            $closingFields[] = TextInput::make('permit_days')->label('Izin (Hari)')->numeric()->default(0);
            $closingFields[] = TextInput::make('absent_days')->label('Tanpa Keterangan (Hari)')->numeric()->default(0);
        }
        if ($tenant->isReportSectionEnabled('enable_teacher_reflection', true)) {
            $closingFields[] = Textarea::make('teacher_reflection')
                ->label('Refleksi Guru')
                ->rows(4)
                ->columnSpanFull();
        }
        if ($tenant->isReportSectionEnabled('enable_parent_feedback', true)) {
            $closingFields[] = Textarea::make('parent_feedback')
                ->label('Refleksi / Tanggapan Orang Tua (Opsional)')
                ->rows(3)
                ->columnSpanFull();
        }

        if (! empty($closingFields)) {
            $tabs[] = Tab::make('Fisik, Absensi & Refleksi')
                ->schema($closingFields)
                ->columns(3);
        }

        return $schema->components([
            Tabs::make('RaporTabs')
                ->columnSpanFull()
                ->tabs($tabs),
        ]);
    }

    protected static function buildAspectTab(
        string $tabTitle,
        string $aspectKey,
        string $aspectLabel,
        string $narrativeField,
        string $photoField,
        bool $showAtpChecklist = true
    ): Tab {
        $tenantId = auth()->user()?->tenant_id;

        $objectives = PaudLearningObjective::withoutGlobalScopes()
            ->where('aspect', $aspectKey)
            ->where('is_active', true)
            ->where(function ($q) use ($tenantId) {
                $q->whereNull('tenant_id');
                if ($tenantId) {
                    $q->orWhere('tenant_id', $tenantId);
                }
            })
            ->get();

        // Bangun daftar pilihan Radio SM (Sudah Muncul) / BM (Belum Muncul) per indikator ATP
        $checklistInputs = [];
        foreach ($objectives as $obj) {
            $checklistInputs[] = Radio::make("atp_checklist.{$aspectKey}.{$obj->id}")
                ->label($obj->phrase)
                ->options([
                    'SM' => 'SM (Sudah Muncul)',
                    'BM' => 'BM (Belum Muncul)',
                ])
                ->inline()
                ->inlineLabel(false);
        }

        $evidenceField = "generator_state.{$aspectKey}.evidence";

        $runGenerator = function (Get $get, Set $set, bool $useAi) use ($objectives, $aspectKey, $evidenceField, $narrativeField, $aspectLabel) {
            $studentId = $get('student_id');
            if (! $studentId) {
                Notification::make()->title('Pilih Nama Peserta Didik di Tab 1 terlebih dahulu.')->warning()->send();
                return;
            }

            $student = Student::find($studentId);
            $nickname = filled($student?->nickname) ? trim($student->nickname) : trim($student->full_name);

            $achieved = [];
            $developing = [];

            foreach ($objectives as $obj) {
                $status = $get("atp_checklist.{$aspectKey}.{$obj->id}");
                // Ubah "Murid mengenal..." menjadi frasa kecil "mengenal..." agar mengalir alami
                $cleanPhrase = lcfirst(rtrim(preg_replace('/^Murid\s+/i', '', trim($obj->phrase)), '.'));

                if ($status === 'SM') {
                    $achieved[] = $cleanPhrase;
                } elseif ($status === 'BM') {
                    $developing[] = $cleanPhrase;
                }
            }

            $evidence = $get($evidenceField);

            if (empty($achieved) && empty($developing) && empty($evidence)) {
                Notification::make()->title('Pilih status SM / BM minimal pada 1 indikator atau isi bukti kegiatan terlebih dahulu.')->warning()->send();
                return;
            }

            $result = app(PaudNarrativeGeneratorService::class)->generate(
                studentNickname: $nickname,
                aspectLabel: $aspectLabel,
                achievedPhrases: $achieved,
                developingPhrases: $developing,
                evidence: $evidence,
                useAi: $useAi
            );

            $set($narrativeField, $result['text']);

            Notification::make()
                ->title('Narasi berhasil disusun!')
                ->body('Sumber penyusun: ' . $result['source'])
                ->success()
                ->send();
        };

        return Tab::make($tabTitle)
            ->schema([
                Section::make($showAtpChecklist ? 'Ceklis Alur Tujuan Pembelajaran (SM / BM) & Asisten Narasi' : 'Indikator Capaian & Asisten Narasi')
                    ->description('Tandai SM (Sudah Muncul) atau BM (Belum Muncul) pada tiap indikator. Pilihan ini otomatis tercetak di tabel ceklis rapor sekaligus menjadi bahan penyusun narasi.')
                    ->collapsible()
                    ->schema([
                        ...$checklistInputs,
                        TextInput::make($evidenceField)
                            ->label('Bukti Perilaku / Kegiatan Nyata Anak (Opsional)')
->placeholder('Contoh: memimpin doa sebelum makan dengan lancar di depan teman-temannya')
->columnSpanFull(),
]),
Textarea::make($narrativeField)
->label("Deskripsi Narasi {$aspectLabel}")
->rows(6)
->required()
->hintActions([
Action::make("generate_ai_{$aspectKey}")
->label('Susun Narasi (AI + Cadangan)')
->color('success')
->action(fn (Get $get, Set $set) => $runGenerator($get, $set, true)),
Action::make("generate_tpl_{$aspectKey}")
->label('Susun Cepat (Templat)')
->color('gray')
->action(fn (Get $get, Set $set) => $runGenerator($get, $set, false)),
])
->columnSpanFull(),
FileUpload::make($photoField)
->label('Foto Dokumentasi Kegiatan (Maks. 3 Foto)')
->image()
->multiple()
->maxFiles(3)
->disk('public')
->directory(fn () => 'tenants/' . Filament::getTenant()->id . '/rapor')
->imageResizeMode('contain')
->imageResizeTargetWidth('700')
->columnSpanFull(),
]);
}
}