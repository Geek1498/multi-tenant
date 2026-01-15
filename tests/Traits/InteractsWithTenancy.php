<?php

namespace Tests\Traits;

use App\Models\Organization;
use App\Models\User;
use Laravel\Sanctum\Sanctum;
use Spatie\Permission\Models\Role;

trait InteractsWithTenancy
{
    /**
     * The current test organization.
     */
    protected ?Organization $testOrganization = null;

    /**
     * The current test user.
     */
    protected ?User $testUser = null;

    /**
     * Create a test organization.
     */
    protected function createOrganization(array $attributes = []): Organization
    {
        return Organization::create(array_merge([
            'name' => 'Test Organization',
            'slug' => 'test-organization-' . uniqid(),
            'email' => 'test@organization.com',
            'is_active' => true,
        ], $attributes));
    }

    /**
     * Create a test user with optional organization membership.
     */
    protected function createUser(array $attributes = [], ?Organization $organization = null, string $role = 'owner'): User
    {
        $user = User::factory()->create($attributes);

        if ($organization) {
            $organization->users()->attach($user->id, [
                'role' => $role,
                'is_active' => true,
            ]);

            $user->update(['current_organization_id' => $organization->id]);

            // Assign role with organization/team context
            // Spatie Permission will handle the team association automatically
            $user->assignRole($role, $organization->id);
        }

        return $user;
    }

    /**
     * Act as a user within a specific organization tenant context.
     * This sets up both authentication and tenant context.
     */
    protected function actingAsTenant(?Organization $organization = null, ?User $user = null, string $role = 'owner'): static
    {
        // Create organization if not provided
        if (!$organization) {
            $organization = $this->createOrganization();
            $this->testOrganization = $organization;
        }

        // Create user if not provided
        if (!$user) {
            $user = $this->createUser([], $organization, $role);
            $this->testUser = $user;
        }

        // Ensure user belongs to organization
        if (!$user->belongsToOrganization($organization->id)) {
            $organization->users()->attach($user->id, [
                'role' => $role,
                'is_active' => true,
            ]);

            // Assign role with organization/team context
            $user->assignRole($role, $organization->id);
        }

        // Set current organization
        $user->update(['current_organization_id' => $organization->id]);

        // Set tenant context
        $organization->makeCurrent();

        // Authenticate user
        Sanctum::actingAs($user);
        $this->actingAs($user);

        return $this;
    }

    /**
     * Create and act as a tenant with owner role.
     */
    protected function actingAsOwner(?Organization $organization = null): static
    {
        return $this->actingAsTenant($organization, null, 'owner');
    }

    /**
     * Create and act as a tenant with admin role.
     */
    protected function actingAsAdmin(?Organization $organization = null): static
    {
        return $this->actingAsTenant($organization, null, 'admin');
    }

    /**
     * Create and act as a tenant with staff role.
     */
    protected function actingAsStaff(?Organization $organization = null): static
    {
        return $this->actingAsTenant($organization, null, 'staff');
    }

    /**
     * Create multiple organizations for multi-tenancy testing.
     */
    protected function createMultipleOrganizations(int $count = 2): array
    {
        $organizations = [];
        for ($i = 0; $i < $count; $i++) {
            $organizations[] = $this->createOrganization([
                'name' => "Test Organization {$i}",
                'slug' => "test-organization-{$i}-" . uniqid(),
            ]);
        }
        return $organizations;
    }

    /**
     * Assert that a model belongs to the current tenant.
     */
    protected function assertBelongsToTenant($model, ?Organization $organization = null): void
    {
        $organization = $organization ?? $this->testOrganization ?? Organization::current();

        $this->assertNotNull($organization, 'No organization context set');
        $this->assertEquals(
            $organization->id,
            $model->organization_id,
            "Model does not belong to the expected organization (Expected: {$organization->id}, Got: {$model->organization_id})"
        );
    }

    /**
     * Assert that a model does NOT belong to a specific tenant.
     */
    protected function assertNotBelongsToTenant($model, Organization $organization): void
    {
        $this->assertNotEquals(
            $organization->id,
            $model->organization_id,
            "Model should not belong to organization {$organization->id}"
        );
    }

    /**
     * Assert that data is properly isolated between tenants.
     * Tests that data from org1 is not accessible when acting as org2.
     */
    protected function assertTenantIsolation(callable $createDataForOrg1, callable $assertOrg1Data, callable $assertOrg2Isolation): void
    {
        // Create two organizations
        $org1 = $this->createOrganization(['name' => 'Organization 1']);
        $org2 = $this->createOrganization(['name' => 'Organization 2']);

        // Act as org1 and create data
        $this->actingAsTenant($org1);
        $org1Data = $createDataForOrg1();

        // Verify data exists for org1
        $assertOrg1Data($org1Data);

        // Switch to org2
        $this->actingAsTenant($org2);

        // Verify org1 data is NOT accessible from org2
        $assertOrg2Isolation();
    }

    /**
     * Switch the current user to a different organization.
     */
    protected function switchOrganization(Organization $organization): static
    {
        if (!$this->testUser) {
            throw new \RuntimeException('No test user available. Call actingAsTenant() first.');
        }

        // Ensure user belongs to organization
        if (!$this->testUser->belongsToOrganization($organization->id)) {
            $organization->users()->attach($this->testUser->id, [
                'role' => 'owner',
                'is_active' => true,
            ]);
        }

        $this->testUser->switchOrganization($organization->id);
        $organization->makeCurrent();

        return $this;
    }

    /**
     * Clear tenant context.
     */
    protected function clearTenantContext(): void
    {
        Organization::forgetCurrent();
        $this->testOrganization = null;
    }

    /**
     * Get the current test organization.
     */
    protected function getCurrentOrganization(): ?Organization
    {
        return $this->testOrganization ?? Organization::current();
    }

    /**
     * Get the current test user.
     */
    protected function getCurrentUser(): ?User
    {
        return $this->testUser;
    }
}
