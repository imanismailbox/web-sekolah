<?php

namespace Database\Factories;

use App\Models\OutgoingLetter;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<OutgoingLetter> */
class OutgoingLetterFactory extends Factory
{
    /** @return array<string, mixed> */
    public function definition(): array
    {
        return [
            'recorded_by' => User::factory(),
            'letter_number' => fake()->bothify('###/??'),
            'letter_on' => now()->toDateString(),
            'recipient' => fake()->company(),
            'subject' => fake()->sentence(),
            'code' => fake()->bothify('??.###'),
        ];
    }
}
