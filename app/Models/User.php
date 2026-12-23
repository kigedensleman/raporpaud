<?php

namespace App\Models;

use App\Models\Core\Tenant;
use App\Models\Core\TenantMembership;
use App\Models\Core\MemberVerificationChallenge;
use App\Models\Concerns\PreventsDemoTenantDeletion;
use App\Services\TenantMembershipAuthorizer;
use Filament\Models\Contracts\FilamentUser;
use Filament\Models\Contracts\HasTenants;
use Filament\Panel;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Collection;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class User extends Authenticatable implements FilamentUser, HasTenants
{
    use Notifiable;
    use PreventsDemoTenantDeletion;
    use HasFactory;

    protected $guarded = [];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'whatsapp_verified_at' => 'datetime',
            'member_verified_at' => 'datetime',
            'password' => 'hashed',
            'is_active' => 'boolean',
        ];
    }

    public function tenant(): BelongsTo
    {
        return $this->belongsTo(Tenant::class);
    }

    public function memberVerificationChallenges(): HasMany
    {
        return $this->hasMany(MemberVerificationChallenge::class);
    }

    public function canAccessPanel(Panel $panel): bool
    {
        if (! $this->is_active) {
            return false;
        }

        if ($panel->getId() === 'admin') {
            return $this->role === 'super_admin';
        }

        if ($panel->getId() === 'app') {
            return $this->getTenants($panel)->isNotEmpty();
        }

        return false;
    }

    public function getTenants(Panel $panel): Collection
    {
        if ($panel->getId() !== 'app' || ! $this->is_active || ! $this->exists) {
            return collect();
        }

        $tenantIds = TenantMembership::query()
            ->where('user_id', $this->getKey())
            ->where('is_active', true)
            ->whereIn('role', ['tenant_admin', 'teacher'])
            ->pluck('tenant_id');

        // Preserve legacy accounts while an explicit membership row always takes precedence.
        if ($this->tenant_id !== null) {
            $tenantIds->push($this->tenant_id);
        }

        $tenantIds = $tenantIds->filter()->unique()->values();
        if ($tenantIds->isEmpty()) {
            return collect();
        }

        $authorizer = app(TenantMembershipAuthorizer::class);

        return Tenant::query()
            ->whereIn('id', $tenantIds)
            ->where('is_active', true)
            ->orderBy('id')
            ->get()
            ->filter(fn (Tenant $tenant): bool => $authorizer->allows($this, $tenant, ['tenant_admin', 'teacher']))
            ->values();
    }

    public function canAccessTenant(Model $tenant): bool
    {
        if (! ($tenant instanceof Tenant) || ! $this->is_active || ! $tenant->is_active) {
            return false;
        }

        return app(TenantMembershipAuthorizer::class)
            ->allows($this, $tenant, ['tenant_admin', 'teacher']);
    }
}
