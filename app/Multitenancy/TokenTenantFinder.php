<?php

namespace App\Multitenancy;

use App\Models\Organization;
use Illuminate\Http\Request;
use Spatie\Multitenancy\Contracts\IsTenant;
use Spatie\Multitenancy\TenantFinder\TenantFinder;


class TokenTenantFinder extends TenantFinder
{
    /**
     * Find the tenant for the current request based on authenticated user's token.
     *
     * This resolver extracts the current organization from the authenticated user's
     * current_organization_id field, ensuring tenant context is derived solely
     * from the authentication token, never from request parameters.
     */
    public function findForRequest(Request $request): ?IsTenant
    {
        // Note: This finder runs early in the request lifecycle, before auth middleware.
        // The actual tenant setting is handled by SetTenantFromAuth middleware which
        // runs after authentication. This finder serves as a fallback for non-API contexts.

        $user = $request->user();

        if (!$user) {
            return null;
        }

        if (!$user->current_organization_id) {
            return null;
        }

        if (!$user->belongsToOrganization($user->current_organization_id)) {
            return null;
        }

        return Organization::find($user->current_organization_id);
    }
}
