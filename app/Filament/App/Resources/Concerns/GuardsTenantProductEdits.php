<?php

namespace App\Filament\App\Resources\Concerns;

use App\Services\TenantProductAccess;

trait GuardsTenantProductEdits
{
    protected function getFormActions(): array
    {
        if (! app(TenantProductAccess::class)->canEditSelectedTenant()) {
            return [];
        }

        return parent::getFormActions();
    }

    protected function abortUnlessTenantProductEditable(): void
    {
        app(TenantProductAccess::class)->abortUnlessCanEdit(
            app(\App\Services\FilamentSelectedTenantAccess::class)->tenant(),
        );
    }
}
