<?php

namespace App\Filament\App\Resources\Paud\PaudReports\Pages\Concerns;

use App\Services\PaudReportConflictGuard;
use Filament\Facades\Filament;
use Filament\Notifications\Notification;

trait GuardsPaudReportDuplicates
{
    protected function haltIfDuplicatePaudReport(?int $ignoreReportId = null): void
    {
        $data = $this->data ?? [];
        $tenantId = Filament::getTenant()?->id ?? auth()->user()?->tenant_id;
        $periodId = $data['academic_period_id'] ?? null;
        $studentId = $data['student_id'] ?? null;

        if (! $tenantId || ! $periodId || ! $studentId) {
            return;
        }

        $hasDuplicate = app(PaudReportConflictGuard::class)->hasDuplicate(
            tenantId: (int) $tenantId,
            periodId: (int) $periodId,
            studentId: (int) $studentId,
            ignoreReportId: $ignoreReportId,
        );

        if (! $hasDuplicate) {
            return;
        }

        Notification::make()
            ->title('Rapor murid pada periode ini sudah tersedia.')
            ->body('Perubahan tidak disimpan agar rapor yang sudah ada tidak tertimpa. Buka rapor tersebut dari daftar untuk melanjutkan penyuntingan.')
            ->warning()
            ->persistent()
            ->send();

        $this->halt();
    }
}
