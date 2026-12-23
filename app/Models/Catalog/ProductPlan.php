<?php

namespace App\Models\Catalog;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ProductPlan extends Model
{
    protected $guarded = [];

    protected function casts(): array
    {
        return [
            // Store whole IDR amounts as integers; do not use floating-point prices.
            'price_amount' => 'integer',
            'trial_days' => 'integer',
            'is_active' => 'boolean',
            'is_public' => 'boolean',
            'settings' => 'array',
        ];
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    public function tenantSubscriptions(): HasMany
    {
        return $this->hasMany(TenantProductSubscription::class);
    }
}
