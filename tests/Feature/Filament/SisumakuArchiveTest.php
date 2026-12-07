<?php

namespace Tests\Feature\Filament;

use App\Enums\SisumakuIncomingLetterStatus;
use App\Filament\Sisumaku\Resources\SisumakuIncomingLetters\Pages\CreateSisumakuIncomingLetter;
use App\Filament\Sisumaku\Resources\SisumakuIncomingLetters\Pages\EditSisumakuIncomingLetter;
use App\Filament\Sisumaku\Resources\SisumakuIncomingLetters\Pages\ListSisumakuIncomingLetters;
use App\Filament\Sisumaku\Resources\SisumakuIncomingLetters\Pages\ViewSisumakuIncomingLetter;
use App\Filament\Sisumaku\Resources\SisumakuOutgoingLetters\Pages\CreateSisumakuOutgoingLetter;
use App\Filament\Sisumaku\Resources\SisumakuOutgoingLetters\Pages\EditSisumakuOutgoingLetter;
use App\Filament\Sisumaku\Resources\SisumakuOutgoingLetters\Pages\ListSisumakuOutgoingLetters;
use App\Models\IncomingLetter;
use App\Models\OutgoingLetter;
use App\Models\User;
use Dom\HTMLDocument;
use Dom\XPath;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class SisumakuArchiveTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Filament::setCurrentPanel(Filament::getPanel('sisumaku'));
    }

    public function test_tu_records_incoming_mail_and_can_download_its_private_attachment(): void
    {
        $tu = $this->signInAs('tu');
        Storage::fake('local');

        Livewire::test(CreateSisumakuIncomingLetter::class)
            ->fillForm([
                'received_on' => '2026-01-05',
                'letter_number' => '03/2026',
                'letter_on' => null,
                'sender' => 'Kantor Kemenag',
                'subject' => 'Undangan koordinasi',
                'attachment_path' => [UploadedFile::fake()->create('undangan.pdf', 20, 'application/pdf')],
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        $letter = IncomingLetter::sole();
        $this->assertSame($tu->id, $letter->recorded_by);
        $this->assertNull($letter->letter_on);
        $this->assertSame(SisumakuIncomingLetterStatus::Recorded, $letter->status);
        $this->assertStringStartsWith('sisumaku/surat-masuk/', $letter->attachment_path);
        Storage::disk('local')->assertExists($letter->attachment_path);

        Livewire::test(EditSisumakuIncomingLetter::class, ['record' => $letter->getRouteKey()])
            ->fillForm(['notes' => 'Lampiran diterima'])
            ->call('save')->assertHasNoFormErrors();
        $this->assertSame($letter->attachment_path, $letter->fresh()->attachment_path);

        $this->signInAs('kepala_tu');
        $this->get('/sisumaku/surat-masuk/'.$letter->getKey())->assertOk()
            ->assertSee('Undangan koordinasi')
            ->assertDontSee('View Undangan koordinasi');
        Livewire::test(ViewSisumakuIncomingLetter::class, ['record' => $letter->getRouteKey()])
            ->callAction('downloadAttachment')
            ->assertFileDownloaded(basename($letter->attachment_path));

        $this->signInAs('admin');
        Livewire::test(ViewSisumakuIncomingLetter::class, ['record' => $letter->getRouteKey()])->assertForbidden();
    }

    public function test_form_rejects_non_documents_and_existing_paths_on_create(): void
    {
        $this->signInAs('tu');
        Storage::fake('local')->put('other/private.pdf', 'protected');
        $form = Livewire::test(CreateSisumakuIncomingLetter::class)->fillForm([
            'letter_number' => '03/2026',
            'sender' => 'Kemenag',
            'subject' => 'Undangan',
        ]);

        $form->fillForm(['attachment_path' => [UploadedFile::fake()->create('script.html', 2, 'text/html')]])
            ->call('create')->assertHasFormErrors(['attachment_path']);
        $form->fillForm(['attachment_path' => ['other/private.pdf']])
            ->call('create')->assertHasFormErrors(['attachment_path']);

        $this->assertDatabaseCount('incoming_letters', 0);
    }

    public function test_tu_can_create_and_edit_outgoing_mail_but_heads_cannot_edit(): void
    {
        $this->signInAs('tu');
        $form = Livewire::test(CreateSisumakuOutgoingLetter::class);
        $form->call('create')->assertHasFormErrors(['letter_number', 'recipient', 'subject']);
        $form->fillForm([
            'letter_number' => '05/2026',
            'letter_on' => '2026-01-06',
            'recipient' => 'Kantor Kemenag',
            'subject' => 'Surat balasan',
        ])->call('create')->assertHasNoFormErrors();

        $letter = OutgoingLetter::sole();
        Livewire::test(EditSisumakuOutgoingLetter::class, ['record' => $letter->getRouteKey()])
            ->fillForm(['subject' => 'Laporan kegiatan'])
            ->call('save')->assertHasNoFormErrors();
        $this->assertSame('Laporan kegiatan', $letter->refresh()->subject);

        $this->signInAs('kepala_madrasah');
        $this->get('/sisumaku/surat-keluar/'.$letter->getKey())->assertOk()
            ->assertSee('Laporan kegiatan')
            ->assertDontSee('View Laporan kegiatan');
        $this->get('/sisumaku/surat-keluar/'.$letter->getKey().'/edit')->assertForbidden();
        $this->get('/sisumaku/surat-masuk/create')->assertForbidden();
    }

    public function test_incoming_archive_can_be_searched_and_filtered_by_date_and_status(): void
    {
        $this->signInAs('tu');
        $match = IncomingLetter::factory()->create(['sender' => 'Kantor Kemenag', 'received_on' => '2026-01-08']);
        $older = IncomingLetter::factory()->create(['sender' => 'Kantor Kemenag', 'received_on' => '2025-12-15']);
        $waiting = IncomingLetter::factory()->create([
            'sender' => 'Kantor Kemenag',
            'received_on' => '2026-01-10',
            'status' => SisumakuIncomingLetterStatus::AwaitingDisposition,
        ]);
        $other = IncomingLetter::factory()->create(['sender' => 'Komite', 'received_on' => '2026-01-10']);

        Livewire::test(ListSisumakuIncomingLetters::class)
            ->searchTable('Kemenag')
            ->filterTable('received_on', ['from' => '2026-01-01', 'until' => '2026-01-31'])
            ->filterTable('status', SisumakuIncomingLetterStatus::Recorded->value)
            ->assertCanSeeTableRecords([$match])
            ->assertCanNotSeeTableRecords([$older, $waiting, $other]);
    }

    public function test_incoming_archive_row_numbers_continue_across_pages(): void
    {
        $recorder = $this->signInAs('tu');
        IncomingLetter::factory()->for($recorder, 'recorder')->count(7)->create();

        $list = Livewire::test(ListSisumakuIncomingLetters::class)
            ->set('tableRecordsPerPage', 5)
            ->call('setPage', 2);

        $html = HTMLDocument::createFromString($list->html(), LIBXML_NOERROR | \Dom\HTML_NO_DEFAULT_NS);
        $xpath = new XPath($html);
        $numbers = [];

        foreach ($xpath->query('//table/tbody/tr/td[1]') as $cell) {
            $numbers[] = trim($cell->textContent);
        }

        $this->assertSame(['6', '7'], $numbers);
    }

    public function test_archive_tables_and_details_display_indonesian_eyd_dates(): void
    {
        app()->setLocale('en');
        $this->signInAs('tu');
        $incoming = IncomingLetter::factory()->create([
            'received_on' => '2026-12-07',
            'letter_on' => '2026-02-03',
        ]);
        $outgoing = OutgoingLetter::factory()->create([
            'letter_on' => '2026-12-07',
        ]);

        Livewire::test(ListSisumakuIncomingLetters::class)
            ->assertSee('7 Desember 2026')
            ->assertDontSee('07 Desember 2026')
            ->assertDontSee('Dec 7, 2026');
        $this->get('/sisumaku/surat-masuk/'.$incoming->getKey())
            ->assertOk()
            ->assertSee('7 Desember 2026')
            ->assertSee('3 Februari 2026')
            ->assertDontSee('07 Desember 2026')
            ->assertDontSee('03 Februari 2026');

        Livewire::test(ListSisumakuOutgoingLetters::class)
            ->assertSee('7 Desember 2026')
            ->assertDontSee('07 Desember 2026');
        $this->get('/sisumaku/surat-keluar/'.$outgoing->getKey())
            ->assertOk()
            ->assertSee('7 Desember 2026')
            ->assertDontSee('07 Desember 2026');
    }

    private function signInAs(string $role): User
    {
        $user = User::factory()->create()->assignRole(Role::findOrCreate($role, 'web'));
        $this->actingAs($user);

        return $user;
    }
}
