<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Invitation\SendInvitationRequest;
use App\Http\Requests\Invitation\AcceptInvitationRequest;
use App\Models\Invitation;
use App\Models\Organization;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * @group User Invitations
 *
 * APIs for inviting users to organizations
 */
class InvitationController extends Controller
{
    /**
     * Send user invitation
     *
     * Invite a user to join an organization via email.
     *
     * @bodyParam email string required Email address to invite. Example: newuser@example.com
     * @bodyParam role string The role to assign (owner, admin, staff). Defaults to staff. Example: admin
     *
     * @response 201 {
     *   "message": "Invitation sent successfully",
     *   "data": {
     *     "email": "newuser@example.com",
     *     "role": "admin",
     *     "expires_at": "2026-01-21T10:00:00.000000Z"
     *   }
     * }
     */
    public function send(SendInvitationRequest $request): JsonResponse
    {
        /** @var \App\Models\User $user */
        $user = Auth::user();
        $organization = Organization::current();

        if (!$organization) {
            return response()->json([
                'message' => 'No active organization context',
            ], 422);
        }

        // Check if user already belongs to organization
        $existingUser = User::where('email', $request->email)->first();
        if ($existingUser && $existingUser->belongsToOrganization($organization->id)) {
            return response()->json([
                'message' => 'User already belongs to this organization',
            ], 422);
        }

        // Check for existing pending invitation
        $existingInvitation = Invitation::where('organization_id', $organization->id)
            ->where('email', $request->email)
            ->whereNull('accepted_at')
            ->where('expires_at', '>', now())
            ->first();

        if ($existingInvitation) {
            return response()->json([
                'message' => 'An active invitation already exists for this email',
            ], 422);
        }

        $invitation = Invitation::create([
            'organization_id' => $organization->id,
            'invited_by' => $user->id,
            'email' => $request->email,
            'role' => $request->role ?? 'staff',
            'token' => Str::random(64),
            'expires_at' => now()->addDays(7),
        ]);

        // Send email notification (implement later)
        // Mail::to($invitation->email)->send(new UserInvitedNotification($invitation));

        return response()->json([
            'message' => 'Invitation sent successfully',
            'data' => [
                'email' => $invitation->email,
                'role' => $invitation->role,
                'expires_at' => $invitation->expires_at,
                'invitation_url' => url("/api/v1/invitations/accept/{$invitation->token}"),
            ],
        ], 201);
    }

    /**
     * Accept invitation
     *
     * Accept an organization invitation using the token from email.
     *
     * @bodyParam token string required The invitation token from email. Example: abc123xyz...
     *
     * @response 200 {
     *   "message": "Invitation accepted successfully",
     *   "data": {
     *     "organization_id": 1,
     *     "organization_name": "Acme Corp",
     *     "role": "admin"
     *   }
     * }
     */
    public function accept(AcceptInvitationRequest $request): JsonResponse
    {
        /** @var \App\Models\User $user */
        $user = Auth::user();

        $invitation = Invitation::where('token', $request->token)
            ->whereNull('accepted_at')
            ->firstOrFail();

        if ($invitation->isExpired()) {
            return response()->json([
                'message' => 'This invitation has expired',
            ], 410);
        }

        if ($invitation->email !== $user->email) {
            return response()->json([
                'message' => 'This invitation is for a different email address',
            ], 403);
        }

        DB::transaction(function () use ($invitation, $user) {
            // Add user to organization
            $invitation->organization->users()->attach($user->id, [
                'role' => $invitation->role,
                'is_active' => true,
            ]);

            // Assign role via Spatie Permission
            $user->assignRole($invitation->role, $invitation->organization_id);

            // Mark invitation as accepted
            $invitation->update([
                'accepted_at' => now(),
                'accepted_by' => $user->id,
            ]);

            // Set as current organization if user has none
            if (!$user->current_organization_id) {
                $user->update(['current_organization_id' => $invitation->organization_id]);
            }
        });

        return response()->json([
            'message' => 'Invitation accepted successfully',
            'data' => [
                'organization_id' => $invitation->organization_id,
                'organization_name' => $invitation->organization->name,
                'role' => $invitation->role,
            ],
        ]);
    }

    /**
     * List pending invitations
     *
     * Get all pending invitations for current organization.
     *
     * @response 200 {
     *   "data": [
     *     {
     *       "id": 1,
     *       "email": "newuser@example.com",
     *       "role": "admin",
     *       "invited_by": "John Doe",
     *       "expires_at": "2026-01-21T10:00:00.000000Z"
     *     }
     *   ]
     * }
     */
    public function index(): JsonResponse
    {
        $organization = Organization::current();

        if (!$organization) {
            return response()->json([
                'message' => 'No active organization context',
            ], 422);
        }

        $invitations = Invitation::where('organization_id', $organization->id)
            ->whereNull('accepted_at')
            ->where('expires_at', '>', now())
            ->with('inviter:id,name')
            ->latest()
            ->get()
            ->map(fn($inv) => [
                'id' => $inv->id,
                'email' => $inv->email,
                'role' => $inv->role,
                'invited_by' => $inv->inviter->name,
                'expires_at' => $inv->expires_at,
                'created_at' => $inv->created_at,
            ]);

        return response()->json(['data' => $invitations]);
    }
}
