<?php

namespace App\Models\Concerns;

use App\Models\Core\Tenant;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\Eloquent\Model;

trait PreventsDemoTenantDeletion
{
    protected static function bootPreventsDemoTenantDeletion(): void
    {
        static::deleting(function (Model $model): void {
            $isDemoTenant = $model instanceof Tenant
                ? $model->isDemoTenant()
                : ($model->tenant_id !== null && Tenant::query()
                    ->whereKey($model->tenant_id)
                    ->where('slug', Tenant::DEMO_TENANT_SLUG)
                    ->exists());

            if ($isDemoTenant) {
                throw new AuthorizationException('Data pada lembaga demo tidak dapat dihapus.');
            }
        });
    }
}
