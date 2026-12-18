<?php

namespace App\Models\Paud;

use App\Models\Academic\AcademicPeriod;
use App\Models\Academic\Student;
use App\Models\Core\Tenant;
use App\Models\User;
use App\Models\Concerns\PreventsDemoTenantDeletion;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PaudReport extends Model
{
    use PreventsDemoTenantDeletion;

    protected $guarded = [];

protected $casts = [
    'religion_moral_photos' => 'array',
    'identity_photos' => 'array',
    'literacy_steam_photos' => 'array',
    'p5_photos' => 'array',
    'habits_photos' => 'array',
    'atp_checklist' => 'array',
    'generator_state' => 'array',
    'submitted_at' => 'datetime',
    'reviewed_at' => 'datetime',
];

    public function tenant(): BelongsTo
    {
        return $this->belongsTo(Tenant::class);
    }

    public function academicPeriod(): BelongsTo
    {
        return $this->belongsTo(AcademicPeriod::class);
    }

    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class);
    }

    public function reviewedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }
}
