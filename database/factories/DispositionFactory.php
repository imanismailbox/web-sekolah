<?php

namespace Database\Factories;

use App\Enums\SisumakuIncomingLetterStatus;
use App\Models\Disposition;
use App\Models\IncomingLetter;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Disposition> */
class DispositionFactory extends Factory
{
    /** @return array<string, mixed> */
    public function definition(): array
    {
        return [
            'incoming_letter_id' => IncomingLetter::factory()->state(['status' => SisumakuIncomingLetterStatus::Disposed]),
            'issued_by' => User::factory(),
            'issued_at' => now(),
            'file_index' => fake()->numerify('IDX-###'),
            'summary' => fake()->sentence(),
            'instructions' => fake()->sentence(),
            'recipients' => ['Waka Kurikulum'],
        ];
    }
}
