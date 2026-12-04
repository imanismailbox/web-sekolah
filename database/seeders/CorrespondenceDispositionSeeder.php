<?php

namespace Database\Seeders;

use App\Models\CorrespondenceDisposition;
use Illuminate\Database\Seeder;

class CorrespondenceDispositionSeeder extends Seeder
{
    public function run(): void
    {
        CorrespondenceDisposition::factory()->create(['instructions' => 'Contoh instruksi disposisi']);
    }
}
