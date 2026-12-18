<?php

namespace App\Models\Paud;

use App\Models\Core\Tenant;
use App\Models\Concerns\PreventsDemoTenantDeletion;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PaudLearningObjective extends Model
{
    use PreventsDemoTenantDeletion;

    protected $guarded = [];

    protected $casts = [
        'is_active' => 'boolean',
    ];

    public function tenant(): BelongsTo
    {
        return $this->belongsTo(Tenant::class);
    }
}
