<?php

namespace Tests\Feature\Filament;

use App\Actions\ManageSisumakuDisposition;
use App\Enums\SisumakuIncomingLetterStatus as Status;
use App\Filament\Sisumaku\Resources\SisumakuDispositions\Pages\ListSisumakuDispositions;
use App\Filament\Sisumaku\Resources\SisumakuDispositions\Pages\ViewSisumakuDisposition;
use App\Filament\Sisumaku\Resources\SisumakuIncomingLetters\Pages\ViewSisumakuIncomingLetter;
use App\Models\Disposition;
use App\Models\IncomingLetter;
use App\Models\User;
use Filament\Facades\Filament;
use Filament\Livewire\DatabaseNotifications;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Livewire\Livewire;
use PHPUnit\Framework\Attributes\TestWith;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class SisumakuDispositionTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Filament::setCurrentPanel(Filament::getPanel('sisumaku'));
    }

    #[TestWith(['kepala_madrasah'])]
    #[TestWith(['kepala_tu'])]
    public function test_sisumaku_workflow_notifies_each_recipient_and_preserves_the_digital_sheet(string $issuerRole): void
    {
        $tu = $this->userWithRoles('tu');
        $otherTu = $this->userWithRoles('tu');
        $issuer = $this->userWithRoles($issuerRole);
        $bothHeads = $this->userWithRoles('kepala_madrasah', 'kepala_tu');
        $letter = IncomingLetter::factory()->for($tu, 'recorder')->create([
            'letter_number' => '03/KM/2026',
            'sender' => 'Kantor Kemenag',
        ]);

        $this->actingAs($tu);
        Livewire::test(ViewSisumakuIncomingLetter::class, ['record' => $letter->getRouteKey()])
            ->callAction('submitLetter')->assertHasNoActionErrors();
        $this->assertSame(Status::AwaitingDisposition, $letter->refresh()->status);
        $this->assertSame('Kepala Madrasah / Kepala TU', $letter->forwardedTo());
        $this->assertNotificationLink($issuer, "/sisumaku/surat-masuk/{$letter->id}");
        $this->assertNotificationLink($bothHeads, "/sisumaku/surat-masuk/{$letter->id}");
        $this->assertSame(0, $otherTu->notifications()->count());
        $this->get("/sisumaku/surat-masuk/{$letter->id}/edit")->assertForbidden();

        $this->actingAs($issuer);
        $this->get('/sisumaku')->assertOk()->assertSee('database-notifications', false);
        Livewire::test(DatabaseNotifications::class)->set('isOpen', true)
            ->assertSee('Surat masuk menunggu disposisi');
        Livewire::test(ViewSisumakuIncomingLetter::class, ['record' => $letter->getRouteKey()])
            ->callAction('issueDisposition', data: array_replace($this->issuanceData(), [
                'recipients' => [['name' => 'Waka Kurikulum'], ['name' => 'Guru Mapel']],
            ]))
            ->assertHasNoActionErrors();
        $disposition = Disposition::sole();
        $this->assertSame('Waka Kurikulum, Guru Mapel', $letter->refresh()->forwardedTo());
        $this->assertSame(Status::Disposed, $letter->status);
        $this->assertSame($issuer->id, $disposition->issued_by);
        $this->assertNotNull($disposition->issued_at);
        $this->assertNotificationLink($tu, "/sisumaku/disposisi/{$disposition->id}");

        Livewire::test(ViewSisumakuDisposition::class, ['record' => $disposition->getRouteKey()])
            ->assertActionHidden('completeDisposition')
            ->call('mountAction', 'completeDisposition')
            ->assertActionNotMounted('completeDisposition');
        $this->assertNull($disposition->refresh()->completed_at);

        $this->actingAs($tu);
        Livewire::test(ViewSisumakuDisposition::class, ['record' => $disposition->getRouteKey()])
            ->assertSee('03/KM/2026')->assertSee('Kantor Kemenag')
            ->assertSee('IDX-01')->assertDontSee('View IDX-01')
            ->callAction('completeDisposition', data: $this->completionData())
            ->assertHasNoActionErrors();
        $this->assertSame(Status::Completed, $letter->refresh()->status);
        $this->assertSame($tu->id, $disposition->refresh()->completed_by);
        $this->assertNotNull($disposition->completed_at);
        $this->assertSame('TU', $disposition->return_to);
        $this->assertSame('2026-01-09', $disposition->completed_on->toDateString());
        $this->assertNotificationLink($issuer, "/sisumaku/disposisi/{$disposition->id}", 2);
        $this->assertSame(1, $bothHeads->notifications()->count());
    }

    public function test_tu_cannot_issue_and_repeated_issuance_does_not_duplicate_disposition_or_notification(): void
    {
        $tu = $this->userWithRoles('tu');
        $issuer = $this->userWithRoles('kepala_madrasah');
        $backup = $this->userWithRoles('kepala_tu');
        $letter = IncomingLetter::factory()->for($tu, 'recorder')->create(['status' => Status::AwaitingDisposition]);
        $workflow = app(ManageSisumakuDisposition::class);

        $this->actingAs($tu);
        Livewire::test(ViewSisumakuIncomingLetter::class, ['record' => $letter->getRouteKey()])
            ->assertActionHidden('issueDisposition')
            ->call('mountAction', 'issueDisposition')
            ->assertActionNotMounted('issueDisposition');
        $this->assertDatabaseCount('dispositions', 0);

        $workflow->issue($letter, $issuer, $this->issuanceData());

        try {
            $workflow->issue($letter, $backup, $this->issuanceData());
            $this->fail('A second issuer should be denied even with a stale record.');
        } catch (AuthorizationException) {
            $this->assertDatabaseCount('dispositions', 1);
            $this->assertSame(1, $tu->notifications()->count());
        }
    }

    public function test_issuance_requires_at_least_one_manual_recipient(): void
    {
        $this->actingAs($this->userWithRoles('kepala_madrasah'));
        $letter = IncomingLetter::factory()->create(['status' => Status::AwaitingDisposition]);

        Livewire::test(ViewSisumakuIncomingLetter::class, ['record' => $letter->getRouteKey()])
            ->callAction('issueDisposition', data: array_replace($this->issuanceData(), ['recipients' => []]))
            ->assertHasActionErrors(['recipients']);
        $this->assertDatabaseCount('dispositions', 0);
    }

    public function test_rolled_back_transitions_do_not_notify(): void
    {
        $tu = $this->userWithRoles('tu');
        $issuer = $this->userWithRoles('kepala_madrasah');
        $letter = IncomingLetter::factory()->for($tu, 'recorder')->create();

        DB::beginTransaction();
        try {
            app(ManageSisumakuDisposition::class)->submit($letter, $tu);
            $this->assertSame(0, $issuer->notifications()->count());
        } finally {
            DB::rollBack();
        }

        $this->assertSame(Status::Recorded, $letter->refresh()->status);
        $this->assertSame(0, $issuer->notifications()->count());
    }

    public function test_disposition_table_and_detail_display_indonesian_eyd_dates_and_times(): void
    {
        app()->setLocale('en');
        $tu = $this->userWithRoles('tu');
        $issuer = $this->userWithRoles('kepala_madrasah');
        $letter = IncomingLetter::factory()->for($tu, 'recorder')->create([
            'received_on' => '2026-12-07',
            'letter_on' => '2026-12-05',
            'status' => Status::AwaitingDisposition,
        ]);

        $this->travelTo('2026-12-07 10:54:17');
        $disposition = app(ManageSisumakuDisposition::class)->issue($letter, $issuer, $this->issuanceData());

        $this->travelTo('2026-12-08 14:05:30');
        app(ManageSisumakuDisposition::class)->complete($disposition, $tu, [
            'follow_up' => 'Selesai ditindaklanjuti.',
            'completed_on' => '2026-12-08',
            'return_to' => 'TU',
            'returned_on' => '2026-12-09',
        ]);

        $this->actingAs($tu);
        Livewire::test(ListSisumakuDispositions::class)
            ->assertSee('7 Desember 2026 10.54')
            ->assertDontSee('07 Desember 2026')
            ->assertDontSee('7 Desember 2026 10:54');
        $this->get('/sisumaku/disposisi/'.$disposition->getKey())
            ->assertOk()
            ->assertSee('5 Desember 2026')
            ->assertSee('7 Desember 2026')
            ->assertSee('7 Desember 2026 10.54')
            ->assertSee('8 Desember 2026')
            ->assertSee('9 Desember 2026')
            ->assertSee('8 Desember 2026 14.05')
            ->assertDontSee('05 Desember 2026')
            ->assertDontSee('07 Desember 2026');
    }

    private function userWithRoles(string ...$names): User
    {
        return User::factory()->create()->assignRole(array_map(fn (string $name): Role => Role::findOrCreate($name, 'web'), $names));
    }

    private function assertNotificationLink(User $user, string $path, int $count = 1): void
    {
        $notifications = $user->notifications()->get();
        $this->assertCount($count, $notifications);
        $this->assertContains(url($path), $notifications->pluck('data.actions.0.url'));
    }

    /** @return array{file_index: string, summary: string, instructions: string, recipients: list<string>} */
    private function issuanceData(): array
    {
        return [
            'file_index' => 'IDX-01',
            'summary' => 'Undangan rapat koordinasi',
            'instructions' => 'Hadiri rapat dan buat laporan.',
            'recipients' => ['Waka Kurikulum', 'Guru Mapel'],
        ];
    }

    /** @return array{follow_up: string, completed_on: string, return_to: string, returned_on: string} */
    private function completionData(): array
    {
        return [
            'follow_up' => 'Rapat dihadiri dan laporan diserahkan.',
            'completed_on' => '2026-01-09',
            'return_to' => 'TU',
            'returned_on' => '2026-01-09',
        ];
    }
}
