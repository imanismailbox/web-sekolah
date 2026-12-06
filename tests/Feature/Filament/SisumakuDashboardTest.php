<?php

namespace Tests\Feature\Filament;

use App\Enums\SisumakuIncomingLetterStatus as Status;
use App\Models\Disposition;
use App\Models\IncomingLetter;
use App\Models\OutgoingLetter;
use App\Models\User;
use Dom\HTMLDocument;
use Dom\XPath;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class SisumakuDashboardTest extends TestCase
{
    use RefreshDatabase;

    public function test_dashboard_shows_ordered_navigation_and_letter_statistics(): void
    {
        $this->travelTo(now()->setDate(2026, 1, 15));
        Livewire::withoutLazyLoading();

        $recorder = User::factory()->create()->assignRole(Role::findOrCreate('tu', 'web'));
        $letters = IncomingLetter::factory()->for($recorder, 'recorder');
        $letters->create(['received_on' => '2026-01-01']);
        $letters->create(['received_on' => '2026-01-31']);
        $letters->create(['received_on' => '2025-12-31', 'status' => Status::AwaitingDisposition]);
        $letters->create(['received_on' => '2026-02-01']);

        $outgoing = OutgoingLetter::factory()->for($recorder, 'recorder');
        $outgoing->count(3)->create(['letter_on' => '2026-01-31']);
        $outgoing->create(['letter_on' => '2026-02-01']);

        $ongoing = $letters->create(['received_on' => '2025-12-30', 'status' => Status::Disposed]);
        Disposition::factory()->for($ongoing, 'incomingLetter')->create();
        $closed = $letters->create(['received_on' => '2025-12-30', 'status' => Status::Completed]);
        Disposition::factory()->for($closed, 'incomingLetter')->create(['completed_at' => now()]);

        $response = $this->actingAs($recorder)->get('/sisumaku')
            ->assertOk()
            ->assertSeeTextInOrder(['Dashboard', 'Surat Masuk', 'Surat Keluar', 'Disposisi'])
            ->assertSee('Ringkasan surat');

        $html = HTMLDocument::createFromString($response->getContent(), LIBXML_NOERROR | \Dom\HTML_NO_DEFAULT_NS);
        $xpath = new XPath($html);
        $statistics = [];

        foreach ($xpath->query('//div[@class="fi-wi-stats-overview-stat"]') as $card) {
            $label = $xpath->evaluate('normalize-space(.//span[@class="fi-wi-stats-overview-stat-label"])', $card);
            $value = $xpath->evaluate('normalize-space(.//div[@class="fi-wi-stats-overview-stat-value"])', $card);
            $statistics[$label] = $value;
        }

        $this->assertSame([
            'Surat masuk bulan ini' => '2',
            'Surat keluar bulan ini' => '3',
            'Menunggu disposisi' => '1',
            'Disposisi belum selesai' => '1',
        ], $statistics);

        $this->get('/kelola-portal-madrasah/surat-masuk')->assertNotFound();
        $this->get('/sisumaku/disposisi')->assertOk();
    }
}
