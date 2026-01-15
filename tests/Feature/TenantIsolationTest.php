<?php

use App\Models\Customer;
use App\Models\Organization;
use App\Models\User;

use function Pest\Laravel\{assertDatabaseCount, assertDatabaseHas};

beforeEach(function () {
    $this->seed(\Database\Seeders\RoleSeeder::class);
});

describe('Tenant Isolation', function () {
    it('ensures customers are isolated between tenants', function () {
        // Create two organizations
        $org1 = $this->createOrganization(['name' => 'Company A']);
        $org2 = $this->createOrganization(['name' => 'Company B']);

        // Act as org1 and create a customer
        $this->actingAsTenant($org1);
        $customer1 = Customer::create([
            'name' => 'Customer from Org 1',
            'email' => 'customer1@org1.com',
        ]);

        // Verify customer belongs to org1
        $this->assertBelongsToTenant($customer1, $org1);
        expect(Customer::count())->toBe(1);

        // Switch to org2
        $this->actingAsTenant($org2);

        // Verify org1's customer is NOT visible to org2
        expect(Customer::count())->toBe(0);
        expect(Customer::where('email', 'customer1@org1.com')->count())->toBe(0);

        // Create a customer for org2
        $customer2 = Customer::create([
            'name' => 'Customer from Org 2',
            'email' => 'customer2@org2.com',
        ]);

        // Verify only org2's customer is visible
        expect(Customer::count())->toBe(1);
        $this->assertBelongsToTenant($customer2, $org2);
    });

    it('prevents access to other tenant data via API', function () {
        $org1 = $this->createOrganization(['name' => 'Company A']);
        $org2 = $this->createOrganization(['name' => 'Company B']);

        // Create customer in org1
        $this->actingAsTenant($org1);
        $customer1 = Customer::create([
            'name' => 'Org1 Customer',
            'email' => 'customer@org1.com',
        ]);

        // Switch to org2 and try to access org1's customer
        $this->actingAsTenant($org2);

        $response = $this->getJson("/api/v1/customers/{$customer1->id}");

        // Should return 404 because customer belongs to different org
        $response->assertNotFound();
    });

    it('automatically assigns organization_id on model creation', function () {
        $organization = $this->createOrganization();
        $this->actingAsTenant($organization);

        $customer = Customer::create([
            'name' => 'Test Customer',
            'email' => 'test@example.com',
        ]);

        // organization_id should be auto-set
        expect($customer->organization_id)->toBe($organization->id);
        $this->assertBelongsToTenant($customer);
    });

    it('scopes queries to current organization', function () {
        $org1 = $this->createOrganization();
        $org2 = $this->createOrganization();

        // Create 3 customers for org1
        $this->actingAsTenant($org1);
        Customer::factory()->count(3)->create();

        // Create 2 customers for org2
        $this->actingAsTenant($org2);
        Customer::factory()->count(2)->create();

        // Verify counts
        expect(Customer::count())->toBe(2); // Only org2's customers

        // Switch back to org1
        $this->switchOrganization($org1);
        expect(Customer::count())->toBe(3); // Only org1's customers

        // Database should have 5 total
        assertDatabaseCount('customers', 5);
    });
});

describe('Multi-Organization Users', function () {
    it('allows users to belong to multiple organizations', function () {
        $org1 = $this->createOrganization(['name' => 'Company A']);
        $org2 = $this->createOrganization(['name' => 'Company B']);

        $user = $this->createUser([], $org1, 'owner');

        // Add user to org2
        $org2->users()->attach($user->id, [
            'role' => 'admin',
            'is_active' => true,
        ]);

        expect($user->organizations)->toHaveCount(2);
        expect($user->belongsToOrganization($org1->id))->toBeTrue();
        expect($user->belongsToOrganization($org2->id))->toBeTrue();
    });

    it('switches organization context properly', function () {
        $org1 = $this->createOrganization(['name' => 'Company A']);
        $org2 = $this->createOrganization(['name' => 'Company B']);

        $this->actingAsTenant($org1);

        // Create data in org1
        Customer::create(['name' => 'Org1 Customer', 'email' => 'customer@org1.com']);
        expect(Customer::count())->toBe(1);

        // Switch to org2
        $this->switchOrganization($org2);

        // Should see no customers
        expect(Customer::count())->toBe(0);

        // Create data in org2
        Customer::create(['name' => 'Org2 Customer', 'email' => 'customer@org2.com']);
        expect(Customer::count())->toBe(1);

        // Switch back to org1
        $this->switchOrganization($org1);
        expect(Customer::count())->toBe(1);
    });
});

describe('Role-Based Access', function () {
    it('assigns correct roles per organization', function () {
        $org1 = $this->createOrganization();
        $org2 = $this->createOrganization();

        $user = $this->createUser([], $org1, 'owner');

        $org2->users()->attach($user->id, [
            'role' => 'staff',
            'is_active' => true,
        ]);

        expect($user->roleInOrganization($org1->id))->toBe('owner');
        expect($user->roleInOrganization($org2->id))->toBe('staff');
    });

    it('respects role-based permissions', function () {
        $organization = $this->createOrganization();

        // Create a staff user (limited permissions)
        $this->actingAsStaff($organization);

        $response = $this->postJson('/api/v1/invitations/send', [
            'email' => 'newuser@example.com',
            'role' => 'admin',
        ]);

        // Staff cannot invite users
        $response->assertForbidden();

        // Create an admin user
        $this->actingAsAdmin($organization);

        $response = $this->postJson('/api/v1/invitations/send', [
            'email' => 'newuser@example.com',
            'role' => 'admin',
        ]);

        // Admin can invite users
        $response->assertCreated();
    });
});

describe('API Tenant Isolation', function () {
    it('prevents cross-tenant data access via customer API', function () {
        $org1 = $this->createOrganization();
        $org2 = $this->createOrganization();

        // Create customer in org1
        $this->actingAsTenant($org1);
        $customer1 = Customer::factory()->create();

        // Try to access from org2
        $this->actingAsTenant($org2);

        // List should be empty
        $response = $this->getJson('/api/v1/customers');
        $response->assertOk();
        expect($response->json('data'))->toBeArray()->toHaveCount(0);

        // Direct access should fail
        $response = $this->getJson("/api/v1/customers/{$customer1->id}");
        $response->assertNotFound();
    });

    it('isolates product data between tenants', function () {
        $org1 = $this->createOrganization();
        $org2 = $this->createOrganization();

        // Create product in org1
        $this->actingAsTenant($org1);
        $response = $this->postJson('/api/v1/products', [
            'name' => 'Org1 Product',
            'sku' => 'SKU-001',
            'price' => 99.99,
            'stock_quantity' => 100,
        ]);
        $response->assertCreated();
        $product1Id = $response->json('data.id');

        // Switch to org2 - should not see org1's product
        $this->actingAsTenant($org2);

        $response = $this->getJson('/api/v1/products');
        $response->assertOk();
        expect($response->json('data'))->toHaveCount(0);

        // Cannot access org1's product
        $response = $this->getJson("/api/v1/products/{$product1Id}");
        $response->assertNotFound();
    });
});
