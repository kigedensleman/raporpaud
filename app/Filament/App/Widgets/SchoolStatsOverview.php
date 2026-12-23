<?php

namespace App\Filament\App\Widgets;

use App\Models\Academic\AcademicPeriod;
use App\Models\Academic\Student;
use App\Models\Paud\PaudReport;
use App\Services\FilamentSelectedTenantAccess;
use Filament\Facades\Filament;
use Filament\Widgets\StatsOverviewWidget as BaseWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

class SchoolStatsOverview extends BaseWidget
{
    protected function getStats(): array
    {
        $tenantAccess = app(FilamentSelectedTenantAccess::class);
        $tenant = $tenantAccess->tenant();
        $user = auth()->user();
        $role = $tenantAccess->role();

        if (! $tenant || ! $user || ! in_array($role, ['tenant_admin', 'teacher'], true)) {
            return [];
        }

        $studentQuery = Student::where('tenant_id', $tenant->id)->where('status', 'active');
        if ($role === 'teacher') {
            $studentQuery->whereHas('classGroup', fn ($q) => $q->where('homeroom_teacher_id', $user->id));
        }
        $studentCount = $studentQuery->count();

        $activePeriod = AcademicPeriod::where('tenant_id', $tenant->id)->where('is_active', true)->first();
        $publishedReports = 0;
        $submittedReports = 0;
        if ($activePeriod) {
            $reportQuery = PaudReport::where('tenant_id', $tenant->id)
                ->where('academic_period_id', $activePeriod->id);

            if ($role === 'teacher') {
                $reportQuery->whereHas('student.classGroup', fn ($q) => $q->where('homeroom_teacher_id', $user->id));
            }

            $publishedReports = (clone $reportQuery)->where('status', 'published')->count();
            $submittedReports = (clone $reportQuery)->where('status', 'submitted')->count();
        }

        $entitlement = app(\App\Services\TenantProductAccess::class)->resolve($tenant);
        $statusLabel = match ($entitlement['level']) {
            \App\Services\TenantProductEntitlementResolver::LEVEL_FULL => 'Aktif',
            \App\Services\TenantProductEntitlementResolver::LEVEL_READ_ONLY => 'Hanya Baca',
            default => 'Tidak Aktif',
        };
        $subStatus = $entitlement['source'] === \App\Services\TenantProductEntitlementResolver::SOURCE_LEGACY_RAPORPAUD
            ? ($tenant->subscription_ends_at
                ? 'Masa layanan s.d. ' . $tenant->subscription_ends_at->locale('id')->translatedFormat('d M Y')
                : 'Akses tanpa batas waktu')
            : 'Status langganan RaporPAUD';

        return [
            Stat::make('Peserta Didik Aktif', $studentCount . ' Anak')
                ->description($role === 'teacher' ? 'Murid di kelas Anda' : 'Total seluruh kelas')
                ->color('info'),
            Stat::make('Progres Rapor Final', "{$publishedReports} / {$studentCount} Selesai")
                ->description($activePeriod
                    ? "{$activePeriod->academic_year} - {$activePeriod->name} · {$submittedReports} menunggu tinjauan"
                    : 'Belum ada periode aktif')
                ->color($publishedReports >= $studentCount && $studentCount > 0 ? 'success' : 'warning'),
            Stat::make('Status Layanan', $statusLabel)
                ->description($subStatus)
                ->color($entitlement['level'] === \App\Services\TenantProductEntitlementResolver::LEVEL_FULL ? 'success' : 'warning'),
        ];
    }
}
