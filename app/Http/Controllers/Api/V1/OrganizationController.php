<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Organization\StoreOrganizationRequest;
use App\Http\Requests\Organization\SwitchOrganizationRequest;
use App\Models\Organization;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;

/**
 * @group Organization Management
 *
 * APIs for managing organizations (multi-tenant contexts)
 */
class OrganizationController extends Controller
{
    /**
     * List user's organizations
     *
     * Get all organizations the authenticated user belongs to.
     *
     * @response 200 {
     *   "data": [
     *     {
     *       "id": 1,
     *       "name": "Acme Corp",
     *       "slug": "acme-corp",
     *       "email": "contact@acme.com",
     *       "role": "owner",
     *       "is_current": true
     *     }
     *   ]
     * }
     */
    public function index(): JsonResponse
    {
        /** @var \App\Models\User $user */
        $user = Auth::user();

        $organizations = $user->organizations()
            ->withPivot('role', 'is_active')
            ->get()
            ->map(function ($org) use ($user) {
                return [
                    'id' => $org->id,
                    'name' => $org->name,
                    'slug' => $org->slug,
                    'email' => $org->email,
                    'phone' => $org->phone,
                    'role' => $org->pivot->role,
                    'is_active' => $org->pivot->is_active,
                    'is_current' => $org->id === $user->current_organization_id,
                    'created_at' => $org->created_at,
                ];
            });

        return response()->json(['data' => $organizations]);
    }

    /**
     * Create new organization
     *
     * Create a new organization and assign the creator as owner.
     *
     * @bodyParam name string required The organization name. Example: Tech Startup Inc
     * @bodyParam email string required Organization email. Example: hello@techstartup.com
     * @bodyParam phone string Organization phone number. Example: +1234567890
     * @bodyParam address string Organization address. Example: 123 Main St
     *
     * @response 201 {
     *   "message": "Organization created successfully",
     *   "data": {
     *     "id": 2,
     *     "name": "Tech Startup Inc",
     *     "slug": "tech-startup-inc",
     *     "email": "hello@techstartup.com"
     *   }
     * }
     */
    public function store(StoreOrganizationRequest $request): JsonResponse
    {
        /** @var \App\Models\User $user */
        $user = Auth::user();

        $organization = Organization::create([
            'name' => $request->name,
            'slug' => Str::slug($request->name),
            'email' => $request->email,
            'phone' => $request->phone,
            'address' => $request->address,
            'is_active' => true,
        ]);

        // Attach user as owner
        $organization->users()->attach($user->id, [
            'role' => 'owner',
            'is_active' => true,
        ]);

        // If this is user's first organization, set as current
        if (!$user->current_organization_id) {
            $user->update(['current_organization_id' => $organization->id]);
        }

        // Assign owner role via Spatie Permission
        $user->assignRole('owner', $organization->id);

        return response()->json([
            'message' => 'Organization created successfully',
            'data' => [
                'id' => $organization->id,
                'name' => $organization->name,
                'slug' => $organization->slug,
                'email' => $organization->email,
                'phone' => $organization->phone,
                'is_current' => $organization->id === $user->current_organization_id,
            ],
        ], 201);
    }

    /**
     * Switch active organization
     *
     * Switch the user's current organization context. This is the dedicated endpoint
     * for organization switching as specified in requirements.
     *
     * @bodyParam organization_id integer required The organization ID to switch to. Example: 2
     *
     * @response 200 {
     *   "message": "Switched to organization: Tech Startup Inc",
     *   "data": {
     *     "current_organization_id": 2,
     *     "organization_name": "Tech Startup Inc"
     *   }
     * }
     *
     * @response 403 {
     *   "message": "You do not belong to this organization"
     * }
     */
    public function switch(SwitchOrganizationRequest $request): JsonResponse
    {
        /** @var \App\Models\User $user */
        $user = Auth::user();

        $organizationId = $request->organization_id;

        if (!$user->belongsToOrganization($organizationId)) {
            return response()->json([
                'message' => 'You do not belong to this organization',
            ], 403);
        }

        $organization = Organization::findOrFail($organizationId);

        $user->switchOrganization($organizationId);

        return response()->json([
            'message' => "Switched to organization: {$organization->name}",
            'data' => [
                'current_organization_id' => $organization->id,
                'organization_name' => $organization->name,
                'role' => $user->roleInOrganization($organizationId),
            ],
        ]);
    }
}
