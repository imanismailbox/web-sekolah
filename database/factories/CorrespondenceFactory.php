<?php

namespace Database\Factories;

use App\Enums\CorrespondenceDirection;
use App\Models\Correspondence;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Correspondence> */
class CorrespondenceFactory extends Factory
{
    public function definition(): array
    {
        return [
            'direction' => CorrespondenceDirection::Incoming,
            'agenda_number' => fake()->unique()->numerify('AG-######'),
            'sender_number' => fake()->numerify('###/EXT'),
            'letter_date' => today()->subDay(),
            'received_on' => today(),
            'sender' => fake()->company(),
            'subject' => fake()->sentence(),
        ];
    }

    public function outgoing(): static
    {
        return $this->state(fn (): array => [
            'direction' => CorrespondenceDirection::Outgoing,
            'official_number' => fake()->unique()->numerify('###/MD/######'),
            'recipient' => fake()->company(),
        ]);
    }
}
