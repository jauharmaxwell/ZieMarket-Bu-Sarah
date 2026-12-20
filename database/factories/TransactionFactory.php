<?php

namespace Database\Factories;

use App\Models\Member;
use App\Models\Transaction;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Transaction>
 */
class TransactionFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $total = fake()->numberBetween(20000, 500000);
        $paid = $total + fake()->randomElement([0, 5000, 10000, 50000]);

        return [
            'invoice_number' => 'INV-'.now()->format('Ymd').'-'.strtoupper(Str::random(6)),
            'member_id' => Member::factory(),
            'user_id' => User::factory(),
            'transaction_date' => fake()->dateTimeBetween('-14 days', 'now'),
            'total_amount' => $total,
            'paid_amount' => $paid,
            'change_amount' => $paid - $total,
            'payment_method' => fake()->randomElement(['cash', 'transfer', 'qris']),
            'status' => 'completed',
            'notes' => fake()->optional()->sentence(),
        ];
    }
}
