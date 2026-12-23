<?php

namespace App\Filament\App\Resources\Paud\PaudReports\Schemas;

use App\Models\Academic\Student;
use App\Models\Paud\PaudLearningObjective;
use App\Services\PaudLearningGoalSummaryBuilder;
use App\Services\PaudNarrativeGeneratorService;
use App\Services\TenantProductAccess;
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
            Tab::make('1. Data Murid & Periode')
                ->schema([
                    Select::make('academic_period_id')
                        ->label('Tahun Ajaran & Semester')
                        ->relationship(
                            name: 'academicPeriod',
                            titleAttribute: 'name',
                            modifyQueryUsing: function (Builder $query) {
                                $tenant = Filament::getTenant();
                                $user = auth()->user();

                                if (! $user || ! $tenant || ! app(\App\Services\TenantMembershipAuthorizer::class)->allows($user, $tenant)) {
                                    $query->whereRaw('1 = 0');
                                    return;
                                }

                                $query->where('tenant_id', $tenant->id);
                            }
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
                                $tenant = Filament::getTenant();

                                if (! $user || ! $tenant || ! app(\App\Services\TenantMembershipAuthorizer::class)->allows($user, $tenant)) {
                                    $query->whereRaw('1 = 0');
                                    return;
                                }

                                $query->where('tenant_id', $tenant->id);

                                if (app(\App\Services\TenantMembershipAuthorizer::class)->roleFor($user, $tenant) === 'teacher') {
                                    $query->whereHas('classGroup', fn (Builder $q) => $q->where('homeroom_teacher_id', $user->id));
                                }
                            }
                        )
                        ->searchable()
                        ->preload()
                        ->live()
                        ->required(),
                    Select::make('status')
                        ->label('Status Alur Rapor')
                        ->options([
                            'draft' => 'Draf',
                            'submitted' => 'Menunggu Tinjauan Kepala Sekolah',
                            'changes_requested' => 'Perlu Revisi',
                            'published' => 'Final dan Terkunci',
                        ])
                        ->default('draft')
                        ->disabled()
                        ->dehydrated(false),
                    Textarea::make('review_note')
                        ->label('Catatan Revisi dari Kepala Sekolah')
                        ->rows(3)
                        ->disabled()
                        ->dehydrated(false)
                        ->visible(fn (Get $get): bool => filled($get('review_note')))
                        ->columnSpanFull(),
                ])
                ->disabled(fn (): bool => app(TenantProductAccess::class)->isSelectedTenantReadOnly())
                ->columns(['default' => 1, 'md' => 3]),
        ];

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
                ->columns(['default' => 1, 'sm' => 2, 'lg' => 3]);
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
        $tenantId = Filament::getTenant()?->id;

        $objectives = PaudLearningObjective::withoutGlobalScopes()
            ->where('aspect', $aspectKey)
            ->where('is_active', true)
            ->where(function ($query) use ($tenantId) {
                $query->whereNull('tenant_id');
                if ($tenantId) {
                    $query->orWhere('tenant_id', $tenantId);
                }
            })
            ->orderBy('id')
            ->get();

        $goalSections = [];
        if ($showAtpChecklist) {
            $groups = $objectives->groupBy(function (PaudLearningObjective $objective): string {
                $subElement = trim((string) $objective->sub_element);
                $learningGoal = trim((string) $objective->learning_goal);

                return mb_strtolower($subElement . '|' . ($learningGoal ?: ($subElement ?: $objective->phrase)));
            });

            foreach ($groups as $group) {
                $first = $group->first();
                $subElement = trim((string) $first->sub_element);
                $learningGoal = trim((string) $first->learning_goal);
                $groupTitle = $learningGoal !== ''
                    ? 'Tujuan Pembelajaran: ' . $learningGoal
                    : ($subElement !== '' ? 'Subelemen: ' . $subElement : 'Indikator Capaian');

                $indicators = [];
                foreach ($group as $objective) {
                    $indicators[] = Radio::make("atp_checklist.{$aspectKey}.{$objective->id}")
                        ->label($objective->phrase)
                        ->options([
                            'BM' => 'Belum Muncul (BM)',
                            'SM' => 'Sudah Muncul (SM)',
                        ])
                        ->inline()
                        ->inlineLabel(false)
                        ->columnSpanFull()
                        ->extraAttributes(['class' => 'paud-atp-indicator']);
                }

                $description = $subElement !== ''
                    ? "Subelemen: {$subElement} · {$group->count()} indikator ATP"
                    : "{$group->count()} indikator ATP";

                $goalSections[] = Section::make($groupTitle)
                    ->description($description)
                    ->schema($indicators)
                    ->columns(1)
                    ->collapsible()
                    ->collapsed()
                    ->extraAttributes(['class' => 'paud-atp-goal-card']);
            }
        }

        $evidenceField = "generator_state.{$aspectKey}.evidence";

        $runGenerator = function (Get $get, Set $set, bool $useAi) use ($objectives, $aspectKey, $evidenceField, $narrativeField, $aspectLabel, $showAtpChecklist) {
            app(TenantProductAccess::class)->abortUnlessCanEdit(Filament::getTenant());
            $studentId = $get('student_id');
            if (! $studentId) {
                Notification::make()
                    ->title('Pilih peserta didik terlebih dahulu.')
                    ->body('Buka tab Data Murid & Periode, lalu pilih nama murid.')
                    ->warning()
                    ->send();
                return;
            }

            $studentQuery = Student::query()
                ->where('tenant_id', Filament::getTenant()?->id)
                ->whereKey($studentId);

            $user = auth()->user();
            $tenant = Filament::getTenant();
            if ($user && $tenant && app(\App\Services\TenantMembershipAuthorizer::class)->roleFor($user, $tenant) === 'teacher') {
                $studentQuery->whereHas('classGroup', fn (Builder $query) => $query->where('homeroom_teacher_id', $user->id));
            }

            $student = $studentQuery->first();
            if (! $student) {
                Notification::make()
                    ->title('Data peserta didik tidak ditemukan.')
                    ->body('Pilih murid dari daftar yang tersedia untuk lembaga dan kelas Anda.')
                    ->warning()
                    ->send();
                return;
            }

            $nickname = filled($student->nickname) ? trim($student->nickname) : trim($student->full_name);
            $checklist = (array) $get("atp_checklist.{$aspectKey}");
            $learningGoals = app(PaudLearningGoalSummaryBuilder::class)->summarize($objectives, $checklist);
            $evidence = trim((string) $get($evidenceField));

            if (empty($learningGoals) && $evidence === '') {
                Notification::make()
                    ->title('Belum ada bahan untuk menyusun narasi.')
                    ->body($showAtpChecklist
                        ? 'Pilih BM/SM pada minimal satu indikator ATP atau isi bukti kegiatan nyata anak.'
                        : 'Isi bukti kegiatan nyata anak terlebih dahulu agar narasi dapat disusun.')
                    ->warning()
                    ->send();
                return;
            }

            $result = app(PaudNarrativeGeneratorService::class)->generate(
                studentNickname: $nickname,
                aspectLabel: $aspectLabel,
                learningGoals: $learningGoals,
                evidence: $evidence !== '' ? $evidence : null,
                useAi: $useAi,
            );

            $set($narrativeField, $result['text']);

            $goalCount = count($learningGoals);
            $basisText = $goalCount > 0
                ? "Diringkas dari {$goalCount} Tujuan Pembelajaran yang memiliki ceklis."
                : 'Disusun dari bukti kegiatan yang diisi.';

            Notification::make()
                ->title('Draf narasi berhasil disusun.')
                ->body($basisText . ' Silakan baca dan sunting sebelum rapor difinalkan.')
                ->success()
                ->send();
        };

        $components = [];

        if ($showAtpChecklist && ! empty($goalSections)) {
            $components[] = Section::make('1. Ceklis ATP — BM / SM')
                ->description('Ketuk judul Tujuan Pembelajaran untuk membuka ceklis. Pilih satu status untuk setiap indikator. Ceklis mengisi tabel ATP pada PDF; narasi di bawah diringkas per TP, bukan menyalin seluruh indikator ATP.')
                ->schema($goalSections)
                ->columns(1)
                ->collapsible();
        }

        $narrativeHelp = $showAtpChecklist
            ? 'Narasi diringkas dari Tujuan Pembelajaran yang memiliki ceklis BM/SM. Bukti kegiatan nyata membantu membuat deskripsi lebih personal. Periksa dan sunting hasil sebelum difinalkan.'
            : 'Untuk bagian ini, tulis bukti kegiatan nyata sebagai bahan narasi. Periksa dan sunting hasil sebelum difinalkan.';

        $components[] = Section::make('2. Susun narasi rapor')
            ->description($narrativeHelp)
            ->schema([
                Textarea::make($evidenceField)
                    ->label('Bukti perilaku atau kegiatan nyata (opsional)')
                    ->placeholder('Contoh: memimpin doa sebelum makan dan mengajak teman merapikan alat bermain.')
                    ->helperText('Tulis kejadian yang benar-benar diamati dalam kalimat singkat (maksimal 24 kata). Tidak perlu mengulang daftar indikator ATP.')
                    ->rows(3)
                    ->columnSpanFull(),
                Textarea::make($narrativeField)
                    ->label("Narasi {$aspectLabel}")
                    ->helperText('Draf narasi maksimal sekitar 110 kata. Guru tetap dapat mengubahnya sebelum rapor dicetak.')
                    ->rows(6)
                    ->required()
                    ->hintActions([
                        Action::make("generate_ai_{$aspectKey}")
                            ->label('Buat narasi dengan AI')
                            ->color('success')
                            ->visible(fn (): bool => app(TenantProductAccess::class)->canEditSelectedTenant())
                            ->action(fn (Get $get, Set $set) => $runGenerator($get, $set, true)),
                        Action::make("generate_tpl_{$aspectKey}")
                            ->label('Buat narasi cepat')
                            ->color('gray')
                            ->visible(fn (): bool => app(TenantProductAccess::class)->canEditSelectedTenant())
                            ->action(fn (Get $get, Set $set) => $runGenerator($get, $set, false)),
                    ])
                    ->columnSpanFull(),
                FileUpload::make($photoField)
                    ->label('Foto dokumentasi kegiatan (maksimal 3 foto)')
                    ->image()
                    ->multiple()
                    ->maxFiles(3)
                    ->disk('local')
                    ->directory(fn () => 'tenants/' . Filament::getTenant()->id . '/rapor')
                    ->imageResizeMode('contain')
                    ->imageResizeTargetWidth('700')
                    ->columnSpanFull(),
            ])
            ->columns(1);

        return Tab::make($tabTitle)
            ->schema($components)
            ->disabled(fn (): bool => app(TenantProductAccess::class)->isSelectedTenantReadOnly())
            ->columns(1);
    }
}
