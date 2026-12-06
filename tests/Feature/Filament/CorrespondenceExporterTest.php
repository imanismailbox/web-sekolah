<?php

namespace Tests\Feature\Filament;

use App\Filament\Resources\Correspondences\Pages\ListCorrespondences;
use App\Models\Correspondence;
use App\Models\CorrespondenceDisposition;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Filament\Actions\Exports\Models\Export;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\URL;
use League\Csv\Reader;
use Livewire\Livewire;
use Tests\EnablesLegacyCorrespondence;
use Tests\TestCase;

class CorrespondenceExporterTest extends TestCase
{
    use EnablesLegacyCorrespondence, RefreshDatabase;

    public function test_csv_uses_the_filtered_query_and_contains_only_safe_agenda_fields(): void
    {
        $this->seed(RolePermissionSeeder::class);
        Storage::fake('local');
        $operator = User::factory()->create()->assignRole('tu');
        $this->actingAs($operator);

        $matching = Correspondence::factory()->create([
            'agenda_number' => '007',
            'received_on' => '2026-12-02',
            'subject' => '=1+2',
            'sender' => 'Kemenag Utara',
            'attachment_path' => 'correspondence/private-test.pdf',
        ]);
        CorrespondenceDisposition::factory()->for($matching)->create(['instructions' => 'Instruksi rahasia']);
        Correspondence::factory()->create(['received_on' => '2025-12-02', 'subject' => 'Surat tahun lalu']);
        Correspondence::factory()->create(['received_on' => '2026-12-03', 'subject' => 'Tanpa disposisi']);
        Correspondence::factory()->outgoing()->create(['letter_date' => '2026-12-02', 'subject' => 'Surat keluar']);

        Livewire::test(ListCorrespondences::class)
            ->set('activeTab', 'incoming')
            ->filterTable('period', ['from' => '2026-01-01', 'until' => '2026-12-31'])
            ->filterTable('disposition_status', 'pending')
            ->callAction('export')
            ->assertHasNoActionErrors();

        $export = Export::query()->sole();
        $this->assertSame('local', $export->file_disk);
        $this->assertSame(1, $export->total_rows);
        $this->assertSame(1, $export->successful_rows);
        $csvUrl = URL::signedRoute('filament.exports.download', ['authGuard' => 'web', 'export' => $export, 'format' => 'csv'], absolute: false);
        $response = $this->actingAs($operator)->get($csvUrl)->assertOk();
        $content = $response->streamedContent();
        $rows = iterator_to_array(Reader::fromString($content)->setHeaderOffset(0)->getRecords(), false);

        $this->assertCount(1, $rows);
        $this->assertSame('007', $rows[0]['Nomor agenda']);
        $this->assertSame("'=1+2", $rows[0]['Perihal']);
        $this->assertSame('Surat Masuk', $rows[0]['Jenis surat']);
        $this->assertStringNotContainsString('private-test.pdf', $content);
        $this->assertStringNotContainsString('Instruksi rahasia', $content);
        $this->get(URL::signedRoute('filament.exports.download', ['authGuard' => 'web', 'export' => $export, 'format' => 'xlsx'], absolute: false))->assertNotFound();

        $this->actingAs(User::factory()->create()->assignRole('kepala_madrasah'))->get($csvUrl)->assertForbidden();
        $operator->removeRole('tu');
        $this->actingAs($operator->fresh())->get($csvUrl)->assertForbidden();
    }
}
