<?php

namespace App\Http\Middleware;

use App\Models\Organization;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class SetTenantFromAuth
{
    /**
     * Set the current tenant based on the authenticated user's current organization.
     *
     * This middleware must run AFTER auth:sanctum middleware so the user is authenticated.
     */
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if (!$user) {
            return response()->json([
                'message' => 'Unauthenticated.',
            ], 401);
        }

        if (!$user->current_organization_id) {
            return response()->json([
                'message' => 'No organization selected. Please call POST /api/v1/organizations/switch to select an organization first.',
                'error' => 'no_organization_selected',
            ], 400);
        }

        if (!$user->belongsToOrganization($user->current_organization_id)) {
            return response()->json([
                'message' => 'You do not have access to the selected organization.',
                'error' => 'organization_access_denied',
            ], 403);
        }

        $organization = Organization::find($user->current_organization_id);

        if (!$organization) {
            return response()->json([
                'message' => 'The selected organization does not exist.',
                'error' => 'organization_not_found',
            ], 404);
        }

        // Make the organization the current tenant
        $organization->makeCurrent();

        return $next($request);
    }
}
