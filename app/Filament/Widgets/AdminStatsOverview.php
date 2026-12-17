<?php

namespace App\Filament\Widgets;

use App\Models\Academic\Student;
use App\Models\Core\Tenant;
use App\Models\Paud\PaudReport;
use Filament\Widgets\StatsOverviewWidget as BaseWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

class AdminStatsOverview extends BaseWidget
{
    protected function getStats(): array
    {
        $activeTenants = Tenant::where('is_active', true)->count();
        $expiringSoon = Tenant::where('is_active', true)
            ->whereNotNull('subscription_ends_at')
            ->whereBetween('subscription_ends_at', [now(), now()->addDays(14)])
            ->count();
        $totalStudents = Student::where('status', 'active')->count();
        $totalReports = PaudReport::count();

        return [
            Stat::make('Lembaga Aktif', $activeTenants . ' Lembaga')
                ->description($expiringSoon > 0 ? "{$expiringSoon} lembaga akan habis sewa < 14 hari" : 'Semua masa sewa aman')
                ->color($expiringSoon > 0 ? 'warning' : 'success'),
            Stat::make('Total Anak Didik Terdaftar', number_format($totalStudents) . ' Anak')
                ->description('Seluruh lembaga penyewa')
                ->color('info'),
            Stat::make('Total Rapor Dibuat', number_format($totalReports) . ' Dokumen')
                ->description('Akumulasi seluruh semester')
                ->color('primary'),
        ];
    }
}
