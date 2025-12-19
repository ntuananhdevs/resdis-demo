<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;

class InvoiceFactory extends Factory
{
    public function definition(): array
    {
        return [
            'invoice_number' => 'INV-' . fake()->unique()->numberBetween(100000, 999999),
            'amount' => fake()->randomFloat(2, 100, 10000),
            'status' => fake()->randomElement(['pending', 'paid', 'cancelled']),
            'invoice_date' => fake()->dateTimeBetween('-1 year', 'now'),
            'due_date' => fake()->dateTimeBetween('now', '+30 days'),
            'description' => fake()->sentence(),
        ];
    }
}
