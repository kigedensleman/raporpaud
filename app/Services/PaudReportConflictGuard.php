<?php

namespace App\Services;

use App\Models\Paud\PaudReport;

class PaudReportConflictGuard
{
    public function hasDuplicate(int $tenantId, int $periodId, int $studentId, ?int $ignoreReportId = null): bool
    {
        return PaudReport::query()
            ->where('tenant_id', $tenantId)
            ->where('academic_period_id', $periodId)
            ->where('student_id', $studentId)
            ->when($ignoreReportId, fn ($query) => $query->whereKeyNot($ignoreReportId))
            ->exists();
    }
}
