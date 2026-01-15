<?php

namespace App\Policies;

use App\Models\Customer;
use App\Models\User;

class CustomerPolicy
{
    /**
     * Determine if user can view any customers.
     */
    public function viewAny(User $user): bool
    {
        return true; // All authenticated users in org can view
    }

    /**
     * Determine if user can view the customer.
     */
    public function view(User $user, Customer $customer): bool
    {
        return $customer->organization_id === $user->current_organization_id;
    }

    /**
     * Determine if user can create customers.
     */
    public function create(User $user): bool
    {
        $role = $user->roleInOrganization($user->current_organization_id);
        return in_array($role, ['owner', 'admin', 'staff']);
    }

    /**
     * Determine if user can update the customer.
     */
    public function update(User $user, Customer $customer): bool
    {
        if ($customer->organization_id !== $user->current_organization_id) {
            return false;
        }

        $role = $user->roleInOrganization($user->current_organization_id);
        return in_array($role, ['owner', 'admin', 'staff']);
    }

    /**
     * Determine if user can delete the customer.
     */
    public function delete(User $user, Customer $customer): bool
    {
        if ($customer->organization_id !== $user->current_organization_id) {
            return false;
        }

        $role = $user->roleInOrganization($user->current_organization_id);
        return in_array($role, ['owner', 'admin']);
    }
}
