<?php

namespace App\Models\Core;

use App\Models\Academic\AcademicPeriod;
use App\Models\Academic\ClassGroup;
use App\Models\Academic\Student;
use App\Models\Catalog\TenantProductSubscription;
use App\Models\Paud\PaudReport;
use App\Models\User;
use App\Models\Concerns\PreventsDemoTenantDeletion;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Tenant extends Model
{
    use PreventsDemoTenantDeletion;

    public const DEMO_TENANT_SLUG = 'paud-demo-nusantara';

    protected $guarded = [];

protected $casts = [
    'active_modules' => 'array',
    'report_settings' => 'array',
    'subscription_ends_at' => 'date',
    'is_active' => 'boolean',
];

    public function isDemoTenant(): bool
    {
        return $this->slug === self::DEMO_TENANT_SLUG;
    }

    public function users(): HasMany
    {
        return $this->hasMany(User::class);
    }

    public function productSubscriptions(): HasMany
    {
        return $this->hasMany(TenantProductSubscription::class);
    }

    public function academicPeriods(): HasMany
    {
        return $this->hasMany(AcademicPeriod::class);
    }

    public function classGroups(): HasMany
    {
        return $this->hasMany(ClassGroup::class);
    }

    public function students(): HasMany
    {
        return $this->hasMany(Student::class);
    }

    public function paudReports(): HasMany
    {
        return $this->hasMany(PaudReport::class);
    }

    public function isReportSectionEnabled(string $key, bool $default = true): bool
{
    $settings = $this->report_settings ?? [];
    return array_key_exists($key, $settings) ? (bool) $settings[$key] : $default;
}

    // Helper untuk mengecek apakah masa sewa lembaga masih aktif
    public function hasActiveSubscription(): bool
    {
        if (! $this->is_active) {
            return false;
        }

        if ($this->subscription_ends_at === null) {
            return true; // Akses tanpa batas waktu (misal untuk akun demo)
        }

        return $this->subscription_ends_at->endOfDay()->isFuture();
    }
}
