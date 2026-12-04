<?php

namespace Database\Factories;

use App\Enums\DispositionStatus;
use App\Models\Correspondence;
use App\Models\CorrespondenceDisposition;
use App\Models\Staff;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<CorrespondenceDisposition> */
class CorrespondenceDispositionFactory extends Factory
{
    public function definition(): array
    {
        return [
            'correspondence_id' => Correspondence::factory(),
            'staff_id' => Staff::factory(),
            'status' => DispositionStatus::Pending,
            'instructions' => fake()->sentence(),
        ];
    }
}
