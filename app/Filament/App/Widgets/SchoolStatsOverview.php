<?php

namespace App\Filament\App\Widgets;

use App\Models\Academic\AcademicPeriod;
use App\Models\Academic\Student;
use App\Models\Paud\PaudReport;
use Filament\Facades\Filament;
use Filament\Widgets\StatsOverviewWidget as BaseWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

class SchoolStatsOverview extends BaseWidget
{
    protected function getStats(): array
    {
        $tenant = Filament::getTenant();
        $user = auth()->user();

        $studentQuery = Student::where('tenant_id', $tenant->id)->where('status', 'active');
        if ($user->role === 'teacher') {
            $studentQuery->whereHas('classGroup', fn ($q) => $q->where('homeroom_teacher_id', $user->id));
        }
        $studentCount = $studentQuery->count();

        $activePeriod = AcademicPeriod::where('tenant_id', $tenant->id)->where('is_active', true)->first();
        $publishedReports = 0;
        $submittedReports = 0;
        if ($activePeriod) {
            $reportQuery = PaudReport::where('tenant_id', $tenant->id)
                ->where('academic_period_id', $activePeriod->id);

            if ($user->role === 'teacher') {
                $reportQuery->whereHas('student.classGroup', fn ($q) => $q->where('homeroom_teacher_id', $user->id));
            }

            $publishedReports = (clone $reportQuery)->where('status', 'published')->count();
            $submittedReports = (clone $reportQuery)->where('status', 'submitted')->count();
        }

        $subStatus = $tenant->subscription_ends_at
            ? 'Aktif s.d. ' . $tenant->subscription_ends_at->locale('id')->translatedFormat('d M Y')
            : 'Akses Tanpa Batas (Demo)';

        return [
            Stat::make('Peserta Didik Aktif', $studentCount . ' Anak')
                ->description($user->role === 'teacher' ? 'Murid di kelas Anda' : 'Total seluruh kelas')
                ->color('info'),
            Stat::make('Progres Rapor Final', "{$publishedReports} / {$studentCount} Selesai")
                ->description($activePeriod
                    ? "{$activePeriod->academic_year} - {$activePeriod->name} · {$submittedReports} menunggu tinjauan"
                    : 'Belum ada periode aktif')
                ->color($publishedReports >= $studentCount && $studentCount > 0 ? 'success' : 'warning'),
            Stat::make('Status Layanan', $tenant->hasActiveSubscription() ? 'Aktif' : 'Berakhir')
                ->description($subStatus)
                ->color('success'),
        ];
    }
}
