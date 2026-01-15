<?php

namespace App\Policies;

use App\Models\Invoice;
use App\Models\User;

class InvoicePolicy
{
    /**
     * Determine if user can view any invoices.
     */
    public function viewAny(User $user): bool
    {
        return true; // All authenticated users in org can view
    }

    /**
     * Determine if user can view the invoice.
     */
    public function view(User $user, Invoice $invoice): bool
    {
        return $invoice->organization_id === $user->current_organization_id;
    }

    /**
     * Determine if user can create invoices.
     */
    public function create(User $user): bool
    {
        $role = $user->roleInOrganization($user->current_organization_id);
        return in_array($role, ['owner', 'admin', 'staff']);
    }

    /**
     * Determine if user can update the invoice.
     */
    public function update(User $user, Invoice $invoice): bool
    {
        if ($invoice->organization_id !== $user->current_organization_id) {
            return false;
        }

        // Only draft invoices can be updated
        if ($invoice->status !== 'draft') {
            return false;
        }

        $role = $user->roleInOrganization($user->current_organization_id);
        return in_array($role, ['owner', 'admin', 'staff']);
    }

    /**
     * Determine if user can delete the invoice.
     */
    public function delete(User $user, Invoice $invoice): bool
    {
        if ($invoice->organization_id !== $user->current_organization_id) {
            return false;
        }

        // Only draft invoices can be deleted
        if ($invoice->status !== 'draft') {
            return false;
        }

        $role = $user->roleInOrganization($user->current_organization_id);
        return in_array($role, ['owner', 'admin']);
    }

    /**
     * Determine if user can send the invoice.
     */
    public function send(User $user, Invoice $invoice): bool
    {
        if ($invoice->organization_id !== $user->current_organization_id) {
            return false;
        }

        $role = $user->roleInOrganization($user->current_organization_id);
        return in_array($role, ['owner', 'admin', 'staff']);
    }

    /**
     * Determine if user can mark invoice as paid.
     */
    public function markAsPaid(User $user, Invoice $invoice): bool
    {
        if ($invoice->organization_id !== $user->current_organization_id) {
            return false;
        }

        $role = $user->roleInOrganization($user->current_organization_id);
        return in_array($role, ['owner', 'admin']);
    }

    /**
     * Determine if user can cancel the invoice.
     */
    public function cancel(User $user, Invoice $invoice): bool
    {
        if ($invoice->organization_id !== $user->current_organization_id) {
            return false;
        }

        $role = $user->roleInOrganization($user->current_organization_id);
        return in_array($role, ['owner', 'admin']);
    }
}
