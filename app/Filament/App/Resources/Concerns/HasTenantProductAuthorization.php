<?php

namespace App\Filament\App\Resources\Concerns;

use App\Services\TenantProductAccess;
use Illuminate\Auth\Access\Response;
use Illuminate\Database\Eloquent\Model;

trait HasTenantProductAuthorization
{
    public static function canCreate(): bool
    {
        return parent::canCreate()
            && app(TenantProductAccess::class)->canEditSelectedTenant();
    }

    public static function canDelete(Model $record): bool
    {
        return parent::canDelete($record)
            && app(TenantProductAccess::class)->canEditSelectedTenant();
    }

    public static function canDeleteAny(): bool
    {
        return parent::canDeleteAny()
            && app(TenantProductAccess::class)->canEditSelectedTenant();
    }

    public static function getDeleteAuthorizationResponse(Model $record): Response
    {
        $response = parent::getDeleteAuthorizationResponse($record);

        if ($response->denied() || app(TenantProductAccess::class)->canEditSelectedTenant()) {
            return $response;
        }

        return Response::deny('Masa aktif RaporPAUD telah berakhir. Penghapusan data tidak diizinkan.');
    }

    public static function getDeleteAnyAuthorizationResponse(): Response
    {
        $response = parent::getDeleteAnyAuthorizationResponse();

        if ($response->denied() || app(TenantProductAccess::class)->canEditSelectedTenant()) {
            return $response;
        }

        return Response::deny('Masa aktif RaporPAUD telah berakhir. Penghapusan data tidak diizinkan.');
    }
}
