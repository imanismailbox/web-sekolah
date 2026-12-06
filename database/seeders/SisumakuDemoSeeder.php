<?php

namespace Database\Seeders;

use App\Enums\SisumakuIncomingLetterStatus;
use App\Models\Disposition;
use App\Models\IncomingLetter;
use App\Models\OutgoingLetter;
use App\Models\User;
use Illuminate\Database\Seeder;

class SisumakuDemoSeeder extends Seeder
{
    public function run(): void
    {
        $recorder = User::role('tu')->firstOrFail();

        $letters = IncomingLetter::factory()->for($recorder, 'recorder');

        $letters->count(2)->create();
        $letters->create(['status' => SisumakuIncomingLetterStatus::AwaitingDisposition]);

        $issuer = User::role(User::SISUMAKU_ISSUER_ROLES)->first();

        if ($issuer !== null) {
            $disposed = $letters->create(['status' => SisumakuIncomingLetterStatus::Disposed]);
            Disposition::factory()->for($disposed, 'incomingLetter')->for($issuer, 'issuer')->create();
        }

        OutgoingLetter::factory()->for($recorder, 'recorder')->count(3)->create();
    }
}
