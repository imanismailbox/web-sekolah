<?php

namespace Tests\Feature;

use App\Models\Correspondence;
use App\Models\CorrespondenceDisposition;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CorrespondenceDataTest extends TestCase
{
    use RefreshDatabase;

    public function test_agenda_numbers_can_repeat_across_directions_and_years(): void
    {
        $first = Correspondence::factory()->create(['agenda_number' => '001', 'received_on' => '2026-01-01', 'sender_number' => '01']);
        Correspondence::factory()->create(['agenda_number' => '001', 'received_on' => '2027-01-01', 'sender_number' => '01']);
        $outgoing = Correspondence::factory()->outgoing()->create(['agenda_number' => '001', 'letter_date' => '2026-01-01']);

        $this->assertSame('001', $first->fresh()->agenda_number);
        $this->assertSame(2026, $first->agenda_year);
        $this->assertSame(2026, $outgoing->agenda_year);
        $this->assertNull($outgoing->sent_on);
        $this->assertNotNull(CorrespondenceDisposition::factory()->for($first)->create()->staff);
    }

    public function test_moving_a_record_to_a_year_with_the_same_agenda_number_is_rejected(): void
    {
        Correspondence::factory()->create(['agenda_number' => '001', 'received_on' => '2026-01-01']);
        $letter = Correspondence::factory()->create(['agenda_number' => '001', 'received_on' => '2027-01-01']);

        $this->expectException(UniqueConstraintViolationException::class);

        $letter->update(['received_on' => '2026-02-01']);
    }

    public function test_official_outgoing_numbers_are_unique_within_the_letter_year(): void
    {
        $attributes = ['official_number' => '001/MD', 'letter_date' => '2026-01-01'];
        Correspondence::factory()->outgoing()->create($attributes);
        Correspondence::factory()->outgoing()->create([...$attributes, 'letter_date' => '2027-01-01']);

        $this->expectException(UniqueConstraintViolationException::class);

        Correspondence::factory()->outgoing()->create($attributes);
    }
}
