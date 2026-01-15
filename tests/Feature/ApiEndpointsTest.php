<?php

use App\Models\Customer;
use App\Models\Invoice;
use App\Models\Organization;
use App\Models\Product;

use function Pest\Laravel\assertDatabaseHas;

/**
 * @property Organization $organization Current test organization
 * @method $this seed(string $class) Seed the database
 * @method Organization createOrganization(array $attributes = []) Create a test organization
 * @method $this actingAsTenant(?Organization $organization = null, ?\App\Models\User $user = null, string $role = 'owner') Set tenant context
 * @method \Illuminate\Testing\TestResponse postJson(string $uri, array $data = [], array $headers = []) Make a POST request with JSON
 * @method \Illuminate\Testing\TestResponse getJson(string $uri, array $headers = []) Make a GET request with JSON
 * @method \Illuminate\Testing\TestResponse putJson(string $uri, array $data = [], array $headers = []) Make a PUT request with JSON
 */
beforeEach(function () {
    $this->seed(\Database\Seeders\RoleSeeder::class);
    $this->organization = $this->createOrganization();
    $this->actingAsTenant($this->organization);
});

describe('Customer API', function () {
    it('can create a customer', function () {
        $response = $this->postJson('/api/v1/customers', [
            'name' => 'Test Customer',
            'email' => 'customer@test.com',
            'phone' => '+1234567890',
        ]);

        $response->assertCreated()
            ->assertJsonStructure([
                'message',
                'data' => ['id', 'name', 'email'],
            ]);

        assertDatabaseHas('customers', [
            'name' => 'Test Customer',
            'email' => 'customer@test.com',
            'organization_id' => $this->organization->id,
        ]);
    });

    it('can list customers with pagination', function () {
        Customer::factory()->count(5)->create();

        $response = $this->getJson('/api/v1/customers?per_page=3');

        $response->assertOk()
            ->assertJsonCount(3, 'data')
            ->assertJsonStructure([
                'data' => [
                    '*' => ['id', 'name', 'email'],
                ],
                'links',
                'meta',
            ]);
    });

    it('can search customers', function () {
        Customer::factory()->create(['name' => 'John Doe']);
        Customer::factory()->create(['name' => 'Jane Smith']);

        $response = $this->getJson('/api/v1/customers?search=John');

        $response->assertOk();
        expect($response->json('data'))->toHaveCount(1);
        expect($response->json('data.0.name'))->toBe('John Doe');
    });
});

describe('Product API', function () {
    it('can create a product', function () {
        $response = $this->postJson('/api/v1/products', [
            'name' => 'Test Product',
            'sku' => 'TEST-001',
            'description' => 'A test product',
            'price' => 99.99,
            'stock_quantity' => 100,
            'low_stock_threshold' => 10,
        ]);

        $response->assertCreated()
            ->assertJsonStructure([
                'message',
                'data' => ['id', 'name', 'sku', 'price'],
            ]);

        assertDatabaseHas('products', [
            'name' => 'Test Product',
            'sku' => 'TEST-001',
            'organization_id' => $this->organization->id,
        ]);
    });

    it('can adjust product stock', function () {
        $product = Product::factory()->create(['stock_quantity' => 100]);

        $response = $this->postJson("/api/v1/products/{$product->id}/adjust-stock", [
            'quantity' => 50,
            'type' => 'increase',
        ]);

        $response->assertOk();
        expect($product->fresh()->stock_quantity)->toBe(150);
    });

    it('can get low stock products', function () {
        Product::factory()->create([
            'stock_quantity' => 5,
            'low_stock_threshold' => 10,
        ]);

        Product::factory()->create([
            'stock_quantity' => 50,
            'low_stock_threshold' => 10,
        ]);

        $response = $this->getJson('/api/v1/products/low-stock/alert');

        $response->assertOk();
        expect($response->json('data'))->toHaveCount(1);
    });
});

describe('Invoice API', function () {
    it('can create an invoice with items', function () {
        $customer = Customer::factory()->create();
        $product = Product::factory()->create(['price' => 99.99]);

        $response = $this->postJson('/api/v1/invoices', [
            'customer_id' => $customer->id,
            'due_date' => now()->addDays(30)->toDateString(),
            'items' => [
                [
                    'product_id' => $product->id,
                    'description' => 'Test Product',
                    'quantity' => 2,
                    'unit_price' => 99.99,
                    'tax_rate' => 10,
                ],
            ],
        ]);

        $response->assertCreated();

        $invoice = Invoice::first();
        expect($invoice->status)->toBe('draft');
        expect($invoice->items)->toHaveCount(1);
        expect($invoice->total_amount)->toBeGreaterThan(0);
    });

    it('can send an invoice', function () {
        $customer = Customer::factory()->create();
        $invoice = Invoice::factory()->create([
            'customer_id' => $customer->id,
            'status' => 'draft',
        ]);

        $response = $this->postJson("/api/v1/invoices/{$invoice->id}/send");

        $response->assertOk();
        expect($invoice->fresh()->status)->toBe('sent');
        expect($invoice->fresh()->sent_at)->not->toBeNull();
    });

    it('can mark invoice as paid', function () {
        $invoice = Invoice::factory()->create(['status' => 'sent']);

        $response = $this->postJson("/api/v1/invoices/{$invoice->id}/mark-paid");

        $response->assertOk();
        expect($invoice->fresh()->status)->toBe('paid');
        expect($invoice->fresh()->paid_at)->not->toBeNull();
    });

    it('cannot update sent invoices', function () {
        $invoice = Invoice::factory()->create(['status' => 'sent']);

        $response = $this->putJson("/api/v1/invoices/{$invoice->id}", [
            'notes' => 'Updated notes',
        ]);

        $response->assertUnprocessable();
    });
});
