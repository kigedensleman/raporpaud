<?php

namespace App\Models\Academic;

use App\Models\Core\Tenant;
use App\Models\Concerns\PreventsDemoTenantDeletion;
use App\Models\Paud\PaudReport;
use App\Support\IndonesianPhoneNumber;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Student extends Model
{
    use PreventsDemoTenantDeletion;

    protected $guarded = [];

    protected $casts = [
        'birth_date' => 'date',
    ];

    public function setParentPhoneAttribute(?string $value): void
    {
        $this->attributes['parent_phone'] = $value;
        $this->attributes['parent_phone_normalized'] = IndonesianPhoneNumber::normalize($value);
    }

    public function tenant(): BelongsTo
    {
        return $this->belongsTo(Tenant::class);
    }

    public function classGroup(): BelongsTo
    {
        return $this->belongsTo(ClassGroup::class);
    }

    public function paudReports(): HasMany
    {
        return $this->hasMany(PaudReport::class);
    }
}
