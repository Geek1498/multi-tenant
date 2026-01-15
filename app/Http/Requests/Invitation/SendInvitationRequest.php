<?php

namespace App\Http\Requests\Invitation;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;

class SendInvitationRequest extends FormRequest
{
    public function authorize(): bool
    {
        // Only owners and admins can invite users
        /** @var \App\Models\User|null $user */
        $user = Auth::user();

        if (!$user || !$user->current_organization_id) {
            return false;
        }

        $role = $user->roleInOrganization($user->current_organization_id);

        return in_array($role, ['owner', 'admin']);
    }

    public function rules(): array
    {
        return [
            'email' => ['required', 'email', 'max:255'],
            'role' => ['nullable', Rule::in(['owner', 'admin', 'staff'])],
        ];
    }
}
