<?php

namespace Tests\Feature\Filament;

use App\Filament\Resources\Correspondences\CorrespondenceResource;
use App\Filament\Resources\Correspondences\Pages\CreateCorrespondence;
use App\Filament\Resources\Correspondences\Pages\EditCorrespondence;
use App\Filament\Resources\Correspondences\Pages\ListCorrespondences;
use App\Models\Correspondence;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Spatie\Activitylog\Models\Activity;
use Tests\EnablesLegacyCorrespondence;
use Tests\TestCase;

class CorrespondenceResourceTest extends TestCase
{
    use EnablesLegacyCorrespondence, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RolePermissionSeeder::class);
        $this->actingAs(User::factory()->create()->assignRole('tu'));
    }

    public function test_tu_can_record_incoming_and_unsent_outgoing_mail(): void
    {
        Livewire::test(CreateCorrespondence::class)
            ->fillForm([
                ...$this->incomingData(),
                'file_index' => 'Kegiatan Siswa',
                'filing_code' => 'KS.01',
                'summary' => 'Permintaan konfirmasi jadwal rapat koordinasi.',
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        Livewire::test(CreateCorrespondence::class)
            ->fillForm([
                'direction' => 'outgoing',
                'agenda_number' => '001',
                'official_number' => '02/MD/2026',
                'letter_date' => '2026-12-01',
                'recipient' => 'Kantor Kemenag',
                'subject' => 'Undangan rapat',
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        $incoming = Correspondence::query()->where('sender_number', 'EXT/02')->sole();
        $outgoing = Correspondence::query()->where('official_number', '02/MD/2026')->sole();

        $this->assertSame('001', $incoming->agenda_number);
        $this->assertSame('2026-12-02', $incoming->agenda_date->toDateString());
        $this->get(CorrespondenceResource::getUrl('view', ['record' => $incoming]))
            ->assertOk()
            ->assertSee('Kegiatan Siswa')
            ->assertSee('KS.01')
            ->assertSee('Permintaan konfirmasi jadwal rapat koordinasi.');
        $this->assertSame('001', $outgoing->agenda_number);
        $this->assertSame('2026-12-01', $outgoing->agenda_date->toDateString());
        $this->assertNull($outgoing->sent_on);
    }

    public function test_editing_across_years_revalidates_agenda_number_and_logs_correction(): void
    {
        $letter = Correspondence::factory()->create(['agenda_number' => '001', 'received_on' => '2026-01-01']);
        Correspondence::factory()->create(['agenda_number' => '001', 'received_on' => '2027-01-01']);

        Livewire::test(EditCorrespondence::class, ['record' => $letter->getRouteKey()])
            ->fillForm(['received_on' => '2027-01-02'])
            ->call('save')
            ->assertHasFormErrors(['agenda_number']);

        Livewire::test(EditCorrespondence::class, ['record' => $letter->getRouteKey()])
            ->fillForm(['received_on' => '2027-01-02', 'agenda_number' => '002'])
            ->call('save')
            ->assertHasNoFormErrors();

        $this->assertSame(2027, $letter->refresh()->agenda_year);
        $activity = Activity::query()->whereMorphedTo('subject', $letter)->where('event', 'updated')->sole();
        $this->assertTrue($activity->causer->is(auth()->user()));
        $this->assertContains('agenda_number', $activity->properties['changed_fields']);
        $this->assertArrayNotHasKey('attributes', $activity->properties);
    }

    public function test_tabs_date_filter_and_search_can_be_combined(): void
    {
        $matching = Correspondence::factory()->create(['sender' => 'Kemenag Utara', 'received_on' => '2026-12-02']);
        $old = Correspondence::factory()->create(['sender' => 'Kemenag Utara', 'received_on' => '2025-12-02']);
        $outgoing = Correspondence::factory()->outgoing()->create(['recipient' => 'Kemenag Utara', 'letter_date' => '2026-12-02']);
        $otherSender = Correspondence::factory()->create(['sender' => 'Komite', 'received_on' => '2026-12-02']);

        Livewire::test(ListCorrespondences::class)
            ->set('activeTab', 'incoming')
            ->filterTable('period', ['from' => '2026-01-01', 'until' => '2026-12-02'])
            ->searchTable('Kemenag Utara')
            ->assertCanSeeTableRecords([$matching])
            ->assertCanNotSeeTableRecords([$old, $outgoing, $otherSender]);
    }

    public function test_principal_can_view_but_cannot_edit_and_unrelated_admin_cannot_access_agenda(): void
    {
        $letter = Correspondence::factory()->create();

        $this->actingAs(User::factory()->create()->assignRole('kepala_madrasah'));
        $this->get(CorrespondenceResource::getUrl('view', ['record' => $letter]))->assertOk();
        $this->get(CorrespondenceResource::getUrl('edit', ['record' => $letter]))->assertForbidden();

        $this->actingAs(User::factory()->create()->assignRole('admin'));
        $this->get(CorrespondenceResource::getUrl())->assertForbidden();
    }

    public function test_pdf_upload_is_private_and_existing_paths_cannot_be_submitted(): void
    {
        Storage::fake('local');

        Livewire::test(CreateCorrespondence::class)
            ->fillForm([...$this->incomingData(), 'attachment_upload' => UploadedFile::fake()->createWithContent('original.pdf', "%PDF-1.4\n")])
            ->call('create')
            ->assertHasNoFormErrors();

        $letter = Correspondence::query()->sole();
        $this->assertMatchesRegularExpression('#^correspondence/[a-f0-9-]+\.pdf$#', $letter->attachment_path);
        Storage::disk('local')->assertExists($letter->attachment_path);

        Livewire::test(CreateCorrespondence::class)
            ->fillForm([...$this->incomingData(), 'agenda_number' => '002', 'attachment_upload' => $letter->attachment_path])
            ->call('create')
            ->assertHasFormErrors(['attachment_upload']);

        $this->assertDatabaseCount(Correspondence::class, 1);
    }

    public function test_non_pdf_and_oversized_uploads_are_rejected(): void
    {
        Storage::fake('local');

        foreach ([
            UploadedFile::fake()->createWithContent('fake.pdf', 'This is not a PDF'),
            UploadedFile::fake()->create('large.pdf', 10241, 'application/pdf'),
        ] as $upload) {
            Livewire::test(CreateCorrespondence::class)
                ->fillForm([...$this->incomingData(), 'attachment_upload' => $upload])
                ->call('create')
                ->assertHasFormErrors(['attachment_upload']);
        }

        $this->assertDatabaseCount(Correspondence::class, 0);
    }

    /** @return array<string, string> */
    private function incomingData(): array
    {
        return [
            'direction' => 'incoming',
            'agenda_number' => '001',
            'sender_number' => 'EXT/02',
            'letter_date' => '2026-12-01',
            'received_on' => '2026-12-02',
            'sender' => 'Kantor Kemenag',
            'subject' => 'Surat pemberitahuan',
        ];
    }
}
