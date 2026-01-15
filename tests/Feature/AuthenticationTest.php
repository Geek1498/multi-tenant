<?php

use App\Models\Organization;
use App\Models\User;

beforeEach(function () {
    $this->seed(\Database\Seeders\RoleSeeder::class);
});

it('can register a new user and organization', function () {
    $response = $this->postJson('/api/v1/auth/register', [
        'name' => 'Test User',
        'email' => 'test@example.com',
        'password' => 'password123',
        'password_confirmation' => 'password123',
        'organization_name' => 'Test Company',
    ]);

    $response->assertCreated()
        ->assertJsonStructure([
            'message',
            'user',
            'token',
            'organizations',
            'current_organization',
        ]);

    // Verify user was created
    expect(User::where('email', 'test@example.com')->exists())->toBeTrue();

    // Verify organization was created
    expect(Organization::where('name', 'Test Company')->exists())->toBeTrue();
});

it('can login and receive organization list', function () {
    $org = $this->createOrganization();
    $user = $this->createUser([
        'email' => 'user@example.com',
        'password' => bcrypt('password123'),
    ], $org, 'owner');

    $response = $this->postJson('/api/v1/auth/login', [
        'email' => 'user@example.com',
        'password' => 'password123',
    ]);

    $response->assertOk()
        ->assertJsonStructure([
            'message',
            'user',
            'token',
            'organizations',
            'current_organization',
        ]);

    expect($response->json('organizations'))->toHaveCount(1);
    expect($response->json('current_organization.id'))->toBe($org->id);
});

it('can switch organizations', function () {
    $org1 = $this->createOrganization(['name' => 'Company A']);
    $org2 = $this->createOrganization(['name' => 'Company B']);

    $user = $this->createUser([], $org1, 'owner');
    $org2->users()->attach($user->id, ['role' => 'admin', 'is_active' => true]);

    $this->actingAs($user);

    $response = $this->postJson('/api/v1/organizations/switch', [
        'organization_id' => $org2->id,
    ]);

    $response->assertOk()
        ->assertJson([
            'data' => [
                'current_organization_id' => $org2->id,
            ],
        ]);

    expect($user->fresh()->current_organization_id)->toBe($org2->id);
});

it('prevents switching to unauthorized organization', function () {
    $org1 = $this->createOrganization();
    $org2 = $this->createOrganization();

    // User only belongs to org1
    $user = $this->createUser([], $org1, 'owner');
    $this->actingAs($user);

    $response = $this->postJson('/api/v1/organizations/switch', [
        'organization_id' => $org2->id,
    ]);

    $response->assertForbidden();
});
