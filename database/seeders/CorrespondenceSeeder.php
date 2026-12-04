<?php

namespace Database\Seeders;

use App\Models\Correspondence;
use Illuminate\Database\Seeder;

class CorrespondenceSeeder extends Seeder
{
    public function run(): void
    {
        Correspondence::factory()->create(['subject' => 'Contoh surat masuk']);
        Correspondence::factory()->outgoing()->create(['subject' => 'Contoh surat keluar']);
    }
}
