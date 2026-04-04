<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;

class MoneyAccountFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array
     */
    public function definition()
    {
        return [
            'name' => $this->faker->word,
            'amount' => $this->faker->randomFloat(2, 100, 1000),
            'currency_id' => $this->faker->numberBetween(1, 2), // Assuming you have currencies seeded in your database
            'created_at' => now(),
            'updated_at' => now(),
        ];
    }
}
