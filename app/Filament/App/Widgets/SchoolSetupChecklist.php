<?php

namespace App\Filament\App\Widgets;

use App\Filament\App\Resources\Academic\AcademicPeriods\AcademicPeriodResource;
use App\Filament\App\Resources\Academic\ClassGroups\ClassGroupResource;
use App\Filament\App\Resources\Academic\Students\StudentResource;
use App\Filament\App\Resources\Paud\PaudReports\PaudReportResource;
use App\Filament\App\Resources\Teachers\TeacherResource;
use App\Models\Academic\AcademicPeriod;
use App\Models\Academic\ClassGroup;
use App\Models\Academic\Student;
use App\Models\Paud\PaudReport;
use App\Models\User;
use App\Services\FilamentSelectedTenantAccess;
use Filament\Facades\Filament;
use Filament\Widgets\Widget;

class SchoolSetupChecklist extends Widget
{
    protected string $view = 'filament.app.widgets.school-setup-checklist';

    protected int|string|array $columnSpan = 'full';

    protected static ?int $sort = -1;

    public static function canView(): bool
    {
        return app(FilamentSelectedTenantAccess::class)->allows('tenant_admin');
    }

    protected function getViewData(): array
    {
        $tenantId = Filament::getTenant()?->id;

        if (! $tenantId) {
            return ['steps' => [], 'completedCount' => 0, 'progress' => 0];
        }

        $canEdit = app(\App\Services\TenantProductAccess::class)->canEditSelectedTenant();

        $steps = [
            [
                'title' => 'Buat periode ajaran',
                'description' => 'Tentukan tahun ajaran dan semester rapor.',
                'done' => AcademicPeriod::where('tenant_id', $tenantId)->exists(),
                'url' => AcademicPeriodResource::getUrl('create'),
            ],
            [
                'title' => 'Siapkan rombel',
                'description' => 'Buat kelompok kelas dan hubungkan dengan periode.',
                'done' => ClassGroup::where('tenant_id', $tenantId)->exists(),
                'url' => ClassGroupResource::getUrl('create'),
            ],
            [
                'title' => 'Tambahkan guru',
                'description' => 'Buat akun pendidik agar dapat mengisi rapor kelasnya.',
                'done' => User::where('tenant_id', $tenantId)->where('role', 'teacher')->where('is_active', true)->exists(),
                'url' => TeacherResource::getUrl('create'),
            ],
            [
                'title' => 'Masukkan peserta didik',
                'description' => 'Tambah satu per satu atau gunakan impor data siswa.',
                'done' => Student::where('tenant_id', $tenantId)->where('status', 'active')->exists(),
                'url' => StudentResource::getUrl('index'),
            ],
            [
                'title' => 'Mulai siapkan rapor',
                'description' => 'Buat rapor satuan atau siapkan draf untuk satu kelas.',
                'done' => PaudReport::where('tenant_id', $tenantId)->exists(),
                'url' => PaudReportResource::getUrl('index'),
            ],
        ];

        $completedCount = collect($steps)->where('done', true)->count();

        return [
            'steps' => $steps,
            'completedCount' => $completedCount,
            'progress' => (int) round(($completedCount / count($steps)) * 100),
            'canEdit' => $canEdit,
        ];
    }
}
