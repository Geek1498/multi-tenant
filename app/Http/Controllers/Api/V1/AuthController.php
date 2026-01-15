<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\LoginRequest;
use App\Http\Requests\Auth\RegisterRequest;
use App\Models\Organization;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

/**
 * @group Authentication
 *
 * APIs for user authentication and token management
 */
class AuthController extends Controller
{
    /**
     * Register a new user
     *
     * Creates a new user account and automatically creates an organization for them.
     * The user becomes the owner of the organization and receives an authentication token.
     *
     * @unauthenticated
     *
     * @bodyParam name string required The user's full name. Example: John Doe
     * @bodyParam email string required The user's email address. Example: john@example.com
     * @bodyParam password string required The user's password (min 8 characters). Example: password123
     * @bodyParam password_confirmation string required Password confirmation. Example: password123
     * @bodyParam organization_name string required The name of the organization to create. Example: Acme Corp
     *
     * @response 201 {
     *   "message": "Registration successful",
     *   "user": {
     *     "id": 1,
     *     "name": "John Doe",
     *     "email": "john@example.com",
     *     "current_organization_id": 1
     *   },
     *   "token": "1|laravel_sanctum_token",
     *   "organizations": [
     *     {
     *       "id": 1,
     *       "name": "Acme Corp",
     *       "slug": "acme-corp",
     *       "role": "owner",
     *       "is_active": true
     *     }
     *   ],
     *   "current_organization": {
     *     "id": 1,
     *     "name": "Acme Corp",
     *     "slug": "acme-corp"
     *   }
     * }
     *
     * @response 422 {
     *   "message": "The email has already been taken.",
     *   "errors": {
     *     "email": ["The email has already been taken."]
     *   }
     * }
     */
    public function register(RegisterRequest $request): JsonResponse
    {
        try {
            DB::beginTransaction();

            // Create the user
            $user = User::create([
                'name' => $request->name,
                'email' => $request->email,
                'password' => Hash::make($request->password),
            ]);

            // Create organization for the user
            $organization = Organization::create([
                'name' => $request->organization_name,
                'is_active' => true,
            ]);

            // Attach user to organization with 'owner' role
            $organization->users()->attach($user->id, [
                'role' => 'owner',
                'is_active' => true,
            ]);

            // Set this organization as the user's current organization
            $user->update(['current_organization_id' => $organization->id]);

            // Assign owner role via Spatie Permission
            $user->assignRole('owner', $organization->id);

            // Generate API token
            $token = $user->createToken('auth_token')->plainTextToken;

            DB::commit();

            return response()->json([
                'message' => 'Registration successful',
                'user' => [
                    'id' => $user->id,
                    'name' => $user->name,
                    'email' => $user->email,
                    'current_organization_id' => $user->current_organization_id,
                ],
                'token' => $token,
                'organizations' => $this->getUserOrganizations($user),
                'current_organization' => [
                    'id' => $organization->id,
                    'name' => $organization->name,
                    'slug' => $organization->slug,
                ],
            ], 201);
        } catch (\Exception $e) {
            DB::rollBack();

            return response()->json([
                'message' => 'Registration failed',
                'error' => $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Login user
     *
     * Authenticates a user and returns an authentication token along with
     * the list of organizations the user belongs to.
     *
     * @unauthenticated
     *
     * @bodyParam email string required The user's email address. Example: john@example.com
     * @bodyParam password string required The user's password. Example: password123
     *
     * @response 200 {
     *   "message": "Login successful",
     *   "user": {
     *     "id": 1,
     *     "name": "John Doe",
     *     "email": "john@example.com",
     *     "current_organization_id": 1
     *   },
     *   "token": "1|laravel_sanctum_token",
     *   "organizations": [
     *     {
     *       "id": 1,
     *       "name": "Acme Corp",
     *       "slug": "acme-corp",
     *       "role": "owner",
     *       "is_active": true
     *     },
     *     {
     *       "id": 2,
     *       "name": "Tech Startup",
     *       "slug": "tech-startup",
     *       "role": "admin",
     *       "is_active": true
     *     }
     *   ],
     *   "current_organization": {
     *     "id": 1,
     *     "name": "Acme Corp",
     *     "slug": "acme-corp"
     *   }
     * }
     *
     * @response 401 {
     *   "message": "Invalid credentials"
     * }
     */
    public function login(LoginRequest $request): JsonResponse
    {
        // Attempt to authenticate
        if (!Auth::attempt($request->only('email', 'password'))) {
            return response()->json([
                'message' => 'Invalid credentials',
            ], 401);
        }

        /** @var User $user */
        $user = Auth::user();

        // Check if user has organizations
        $organizations = $this->getUserOrganizations($user);

        if (empty($organizations)) {
            return response()->json([
                'message' => 'User has no associated organizations',
            ], 403);
        }

        // If user doesn't have a current organization, set the first one
        if (!$user->current_organization_id) {
            $firstOrg = $user->organizations()->first();
            if ($firstOrg) {
                $user->update(['current_organization_id' => $firstOrg->id]);
            }
        }

        // Generate API token
        $token = $user->createToken('auth_token')->plainTextToken;

        $currentOrg = $user->currentOrganization;

        return response()->json([
            'message' => 'Login successful',
            'user' => [
                'id' => $user->id,
                'name' => $user->name,
                'email' => $user->email,
                'current_organization_id' => $user->current_organization_id,
            ],
            'token' => $token,
            'organizations' => $organizations,
            'current_organization' => $currentOrg ? [
                'id' => $currentOrg->id,
                'name' => $currentOrg->name,
                'slug' => $currentOrg->slug,
            ] : null,
        ]);
    }

    /**
     * Logout user
     *
     * Revokes the current authentication token.
     *
     * @authenticated
     *
     * @response 200 {
     *   "message": "Logged out successfully"
     * }
     */
    public function logout(Request $request): JsonResponse
    {
        // Revoke the current token
        $request->user()->currentAccessToken()->delete();

        return response()->json([
            'message' => 'Logged out successfully',
        ]);
    }

    /**
     * Refresh token
     *
     * Revokes the current token and issues a new one. Useful for extending
     * the session or implementing token rotation.
     *
     * @authenticated
     *
     * @response 200 {
     *   "message": "Token refreshed successfully",
     *   "token": "2|new_laravel_sanctum_token"
     * }
     */
    public function refresh(Request $request): JsonResponse
    {
        // Revoke the current token
        $request->user()->currentAccessToken()->delete();

        // Generate new token
        $token = $request->user()->createToken('auth_token')->plainTextToken;

        return response()->json([
            'message' => 'Token refreshed successfully',
            'token' => $token,
        ]);
    }

    /**
     * Get current user
     *
     * Returns the currently authenticated user's information along with
     * their organizations and current organization context.
     *
     * @authenticated
     *
     * @response 200 {
     *   "user": {
     *     "id": 1,
     *     "name": "John Doe",
     *     "email": "john@example.com",
     *     "current_organization_id": 1
     *   },
     *   "organizations": [
     *     {
     *       "id": 1,
     *       "name": "Acme Corp",
     *       "slug": "acme-corp",
     *       "role": "owner",
     *       "is_active": true
     *     }
     *   ],
     *   "current_organization": {
     *     "id": 1,
     *     "name": "Acme Corp",
     *     "slug": "acme-corp"
     *   }
     * }
     */
    public function me(Request $request): JsonResponse
    {
        $user = $request->user();
        $currentOrg = $user->currentOrganization;

        return response()->json([
            'user' => [
                'id' => $user->id,
                'name' => $user->name,
                'email' => $user->email,
                'current_organization_id' => $user->current_organization_id,
            ],
            'organizations' => $this->getUserOrganizations($user),
            'current_organization' => $currentOrg ? [
                'id' => $currentOrg->id,
                'name' => $currentOrg->name,
                'slug' => $currentOrg->slug,
            ] : null,
        ]);
    }

    /**
     * Get user's organizations with their roles.
     */
    private function getUserOrganizations(User $user): array
    {
        return $user->organizations->map(function ($org) {
            return [
                'id' => $org->id,
                'name' => $org->name,
                'slug' => $org->slug,
                'role' => $org->pivot->role,
                'is_active' => $org->pivot->is_active,
            ];
        })->toArray();
    }
}
