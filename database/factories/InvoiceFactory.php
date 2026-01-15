<?php

namespace Database\Factories;

use App\Models\Customer;
use App\Models\Invoice;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\Invoice>
 */
class InvoiceFactory extends Factory
{
    protected $model = Invoice::class;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'customer_id' => Customer::factory(),
            'invoice_number' => strtoupper(fake()->bothify('INV-####-????')),
            'status' => 'draft',
            'due_date' => fake()->dateTimeBetween('now', '+60 days'),
            'notes' => fake()->optional()->sentence(),
            'subtotal' => 0,
            'tax_amount' => 0,
            'total_amount' => 0,
        ];
    }

    /**
     * Indicate the invoice is sent.
     */
    public function sent(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => 'sent',
            'sent_at' => now(),
        ]);
    }

    /**
     * Indicate the invoice is paid.
     */
    public function paid(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => 'paid',
            'sent_at' => now()->subDays(7),
            'paid_at' => now(),
        ]);
    }

    /**
     * Indicate the invoice is cancelled.
     */
    public function cancelled(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => 'cancelled',
        ]);
    }
}
