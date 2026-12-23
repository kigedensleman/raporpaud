<?php

namespace App\Filament\App\Resources\Academic\Students\Pages;

use App\Filament\App\Resources\Academic\Students\StudentResource;
use App\Models\Academic\Student;
use App\Models\Paud\PaudReport;
use Filament\Resources\Pages\Page;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class PortfolioStudent extends Page
{
    protected static string $resource = StudentResource::class;

    protected string $view = 'filament.app.resources.academic.students.pages.portfolio-student';

    public string $studentName = '';

    public string $className = '';

    /** @var array<int, array<string, mixed>> */
    public array $portfolio = [];

    public function mount(int|string $record): void
    {
        $user = auth()->user();
        $tenant = \Filament\Facades\Filament::getTenant();
        $authorizer = app(\App\Services\TenantMembershipAuthorizer::class);
        abort_unless($user && $tenant && $authorizer->allows($user, $tenant), 403);
        $tenantId = (int) $tenant->id;

        $student = StudentResource::getEloquentQuery()
            ->where('tenant_id', $tenantId)
            ->with('classGroup')
            ->findOrFail($record);

        // Teachers can access only students in their own homeroom class.
        if ($authorizer->roleFor($user, $tenant) === 'teacher') {
            abort_unless($student->classGroup?->homeroom_teacher_id === $user->id, 403);
        }

        $this->studentName = $student->full_name;
        $this->className = $student->classGroup?->name ?? 'Kelompok belum diatur';

        $reports = PaudReport::query()
            ->where('tenant_id', $tenantId)
            ->where('student_id', $student->id)
            ->where('status', 'published')
            ->with('academicPeriod')
            ->get()
            ->sortByDesc(fn (PaudReport $report): int =>
                $report->academicPeriod?->report_date?->getTimestamp()
                    ?? (int) ($report->academicPeriod?->id ?? 0)
            );

        $aspects = [
            ['key' => 'religion_moral', 'label' => 'Nilai Agama dan Budi Pekerti', 'narrative' => 'religion_moral_narrative', 'photos' => 'religion_moral_photos'],
            ['key' => 'identity', 'label' => 'Jati Diri', 'narrative' => 'identity_narrative', 'photos' => 'identity_photos'],
            ['key' => 'literacy_steam', 'label' => 'Literasi & STEAM', 'narrative' => 'literacy_steam_narrative', 'photos' => 'literacy_steam_photos'],
            ['key' => 'habits', 'label' => '7 Kebiasaan Anak Indonesia Hebat', 'narrative' => 'habits_narrative', 'photos' => 'habits_photos'],
            ['key' => 'p5', 'label' => 'Projek P5', 'narrative' => 'p5_narrative', 'photos' => 'p5_photos'],
        ];

        $this->portfolio = $reports->map(function (PaudReport $report) use ($aspects, $user, $tenantId): array {
            $period = $report->academicPeriod;
            $sections = [];

            foreach ($aspects as $aspect) {
                $narrative = trim((string) ($report->{$aspect['narrative']} ?? ''));
                $photoPaths = $report->{$aspect['photos']} ?? [];
                if (is_string($photoPaths)) {
                    $photoPaths = json_decode($photoPaths, true) ?: [];
                }

                $photos = [];
                foreach (is_array($photoPaths) ? $photoPaths : [] as $index => $path) {
                    if (! is_string($path)
                        || ! Str::startsWith($path, 'tenants/' . $tenantId . '/rapor/')
                        || Str::contains($path, '..') || str_contains($path, chr(92))
                        || ! Storage::disk('local')->exists($path)) {
                        continue;
                    }

                    $photos[] = [
                        'url' => route('paud.report.photo', [
                            'report' => $report->id,
                            'aspect' => $aspect['key'],
                            'index' => $index,
                        ]),
                        'alt' => 'Foto dokumentasi ' . $aspect['label'],
                    ];
                }

                if ($narrative !== '' || $photos !== []) {
                    $sections[] = [
                        'label' => $aspect['label'],
                        'narrative' => $narrative,
                        'photos' => $photos,
                    ];
                }
            }

            return [
                'period' => trim(($period?->academic_year ?? '') . ' · ' . ($period?->name ?? 'Periode tidak diketahui'), ' ·'),
                'report_date' => $period?->report_date?->locale('id')->translatedFormat('d F Y'),
                'sections' => $sections,
            ];
        })->values()->all();
    }

    public function getTitle(): string
    {
        return 'Portofolio: ' . $this->studentName;
    }
}
