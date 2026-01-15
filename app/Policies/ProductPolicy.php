<?php

namespace App\Policies;

use App\Models\Product;
use App\Models\User;

class ProductPolicy
{
    /**
     * Determine if user can view any products.
     */
    public function viewAny(User $user): bool
    {
        return true; // All authenticated users in org can view
    }

    /**
     * Determine if user can view the product.
     */
    public function view(User $user, Product $product): bool
    {
        return $product->organization_id === $user->current_organization_id;
    }

    /**
     * Determine if user can create products.
     */
    public function create(User $user): bool
    {
        $role = $user->roleInOrganization($user->current_organization_id);
        return in_array($role, ['owner', 'admin', 'staff']);
    }

    /**
     * Determine if user can update the product.
     */
    public function update(User $user, Product $product): bool
    {
        if ($product->organization_id !== $user->current_organization_id) {
            return false;
        }

        $role = $user->roleInOrganization($user->current_organization_id);
        return in_array($role, ['owner', 'admin', 'staff']);
    }

    /**
     * Determine if user can delete the product.
     */
    public function delete(User $user, Product $product): bool
    {
        if ($product->organization_id !== $user->current_organization_id) {
            return false;
        }

        $role = $user->roleInOrganization($user->current_organization_id);
        return in_array($role, ['owner', 'admin']);
    }

    /**
     * Determine if user can adjust stock for the product.
     */
    public function adjustStock(User $user, Product $product): bool
    {
        if ($product->organization_id !== $user->current_organization_id) {
            return false;
        }

        $role = $user->roleInOrganization($user->current_organization_id);
        return in_array($role, ['owner', 'admin', 'staff']);
    }
}
