<?php

namespace App\Models\Academic;

use App\Models\Core\Tenant;
use App\Models\Concerns\PreventsDemoTenantDeletion;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class AcademicPeriod extends Model
{
    use PreventsDemoTenantDeletion;

    protected $guarded = [];

    protected $casts = [
        'report_date' => 'date',
        'is_active' => 'boolean',
    ];

    public function tenant(): BelongsTo
    {
        return $this->belongsTo(Tenant::class);
    }

    public function classGroups(): HasMany
    {
        return $this->hasMany(ClassGroup::class);
    }
}
