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
        // Get the authenticated user (via Sanctum token)
        $user = $request->user();

        // If no authenticated user, no tenant context
        if (!$user) {
            return null;
        }

        // If user has no current organization set, no tenant context
        if (!$user->current_organization_id) {
            return null;
        }

        // Verify the user actually belongs to this organization
        if (!$user->belongsToOrganization($user->current_organization_id)) {
            return null;
        }

        // Return the organization as the tenant
        return Organization::find($user->current_organization_id);
    }
}
