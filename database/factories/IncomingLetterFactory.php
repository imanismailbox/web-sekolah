<?php

namespace Database\Factories;

use App\Models\IncomingLetter;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<IncomingLetter> */
class IncomingLetterFactory extends Factory
{
    /** @return array<string, mixed> */
    public function definition(): array
    {
        return [
            'recorded_by' => User::factory(),
            'received_on' => now()->toDateString(),
            'letter_number' => fake()->bothify('###/??'),
            'letter_on' => now()->toDateString(),
            'sender' => fake()->company(),
            'subject' => fake()->sentence(),
            'code' => fake()->bothify('??.###'),
        ];
    }
}
