<?php

namespace Tests\Feature;

use App\Actions\ManageCorrespondenceDisposition;
use App\Enums\DispositionStatus;
use App\Filament\Resources\Correspondences\Pages\ListCorrespondences;
use App\Filament\Resources\Correspondences\Pages\ViewCorrespondence;
use App\Models\Correspondence;
use App\Models\CorrespondenceDisposition;
use App\Models\Staff;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;
use Spatie\Activitylog\Models\Activity;
use Tests\EnablesLegacyCorrespondence;
use Tests\TestCase;

class CorrespondenceDispositionTest extends TestCase
{
    use EnablesLegacyCorrespondence, RefreshDatabase;

    private User $principal;

    private User $operator;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RolePermissionSeeder::class);
        $this->principal = User::factory()->create()->assignRole('kepala_madrasah');
        $this->operator = User::factory()->create()->assignRole('tu');
    }

    public function test_principal_assigns_and_tu_records_follow_up(): void
    {
        $letter = Correspondence::factory()->create();
        $firstRecipient = Staff::factory()->create(['name' => 'Waka Kurikulum', 'is_active' => true]);
        $secondRecipient = Staff::factory()->create(['name' => 'Kepala TU', 'is_active' => true]);
        $parameters = ['record' => $letter->getRouteKey()];

        $this->actingAs($this->operator);
        Livewire::test(ViewCorrespondence::class, $parameters)->assertActionHidden('assignDisposition');

        $this->actingAs($this->principal);
        Livewire::test(ViewCorrespondence::class, $parameters)
            ->callAction('assignDisposition', data: ['staff_ids' => [$firstRecipient->id, $secondRecipient->id], 'instructions' => 'Periksa jadwal kegiatan'])
            ->assertHasNoActionErrors();

        $disposition = $letter->dispositions()->sole();
        $this->assertSame(DispositionStatus::Pending, $disposition->status);
        $this->assertNull($disposition->staff_id);
        $firstRecipient->update(['name' => 'Nama Baru']);
        Livewire::test(ViewCorrespondence::class, $parameters)
            ->assertActionHidden('forwardDisposition')
            ->assertSeeInOrder(['Waka Kurikulum', 'Kepala TU']);

        $this->actingAs($this->operator);
        Livewire::test(ViewCorrespondence::class, $parameters)
            ->assertActionHidden('cancelDisposition')
            ->callAction('forwardDisposition', arguments: ['disposition' => $disposition->id])
            ->assertHasNoActionErrors();
        $this->assertSame(DispositionStatus::Forwarded, $disposition->refresh()->status);

        Livewire::test(ViewCorrespondence::class, $parameters)
            ->callAction('completeDisposition', data: ['completed_on' => today()->addDay()->toDateString(), 'closing_note' => 'Jadwal dikonfirmasi'], arguments: ['disposition' => $disposition->id])
            ->assertHasActionErrors(['completed_on']);
        $this->assertSame(DispositionStatus::Forwarded, $disposition->refresh()->status);

        $completedOn = today()->subDay()->toDateString();

        Livewire::test(ViewCorrespondence::class, $parameters)
            ->callAction('completeDisposition', data: ['completed_on' => $completedOn, 'closing_note' => 'Jadwal sudah dikonfirmasi'], arguments: ['disposition' => $disposition->id])
            ->assertHasNoActionErrors()
            ->assertRedirect();

        Livewire::test(ViewCorrespondence::class, $parameters)->assertSee('Jadwal sudah dikonfirmasi');

        $this->assertSame(DispositionStatus::Completed, $disposition->refresh()->status);
        $this->assertSame($completedOn, $disposition->completed_on->toDateString());
        $this->assertNull($disposition->returned_on);
        $activity = Activity::query()->whereMorphedTo('subject', $disposition)->where('event', 'completed')->sole();
        $this->assertTrue($activity->causer->is($this->operator));
        $this->assertArrayNotHasKey('closing_note', $activity->properties);
    }

    public function test_cancelling_allows_reassignment_without_erasing_history_and_filter_shows_latest_status(): void
    {
        $letter = Correspondence::factory()->create();
        $staff = Staff::factory()->create(['is_active' => true]);
        $first = CorrespondenceDisposition::factory()->for($letter)->for($staff)->create(['instructions' => 'Instruksi lama']);
        $this->actingAs($this->principal);
        $parameters = ['record' => $letter->getRouteKey()];

        Livewire::test(ViewCorrespondence::class, $parameters)
            ->callAction('cancelDisposition', data: ['closing_note' => 'Ubah penugasan'], arguments: ['disposition' => $first->id]);
        Livewire::test(ViewCorrespondence::class, $parameters)
            ->callAction('assignDisposition', data: ['staff_ids' => [$staff->id], 'instructions' => 'Instruksi baru'])
            ->assertRedirect();
        Livewire::test(ViewCorrespondence::class, $parameters)->assertSeeInOrder(['Instruksi lama', 'Instruksi baru']);

        $this->assertSame(DispositionStatus::Cancelled, $first->refresh()->status);
        $this->assertNull($first->completionDate());
        $this->assertSame(DispositionStatus::Pending, $letter->latestDisposition()->sole()->status);
        Livewire::test(ListCorrespondences::class)
            ->filterTable('disposition_status', 'cancelled')
            ->assertCanNotSeeTableRecords([$letter])
            ->filterTable('disposition_status', 'pending')
            ->assertCanSeeTableRecords([$letter]);
    }

    public function test_outgoing_letter_cannot_receive_a_disposition(): void
    {
        $this->actingAs($this->principal);
        $letter = Correspondence::factory()->outgoing()->create();
        $this->expectException(ValidationException::class);
        $this->expectExceptionMessage('Hanya surat masuk');

        app(ManageCorrespondenceDisposition::class)->assign($letter, [1], 'Periksa', null);
    }

    public function test_a_second_active_assignment_is_rejected(): void
    {
        $this->actingAs($this->principal);
        $existing = CorrespondenceDisposition::factory()->create();
        $this->expectException(ValidationException::class);
        $this->expectExceptionMessage('disposisi yang masih aktif');

        app(ManageCorrespondenceDisposition::class)->assign($existing->correspondence, [$existing->staff_id], 'Periksa', null);
    }

    public function test_disposition_rejects_inactive_recipients(): void
    {
        $this->actingAs($this->principal);
        $letter = Correspondence::factory()->create();
        $active = Staff::factory()->create(['is_active' => true]);
        $inactive = Staff::factory()->create(['is_active' => false]);

        $this->expectException(ValidationException::class);
        $this->expectExceptionMessage('Pilih guru atau pegawai yang masih aktif.');

        app(ManageCorrespondenceDisposition::class)->assign($letter, [$active->id, $inactive->id], 'Periksa', null);
    }

    public function test_tu_can_record_actual_return_independently_of_completion(): void
    {
        $disposition = CorrespondenceDisposition::factory()->create([
            'status' => DispositionStatus::Forwarded,
            'forwarded_at' => now(),
        ]);
        $letter = $disposition->correspondence;
        $parameters = ['record' => $letter->getRouteKey()];
        $returnedOn = today()->toDateString();
        $this->actingAs($this->principal);
        Livewire::test(ViewCorrespondence::class, $parameters)->assertActionHidden('recordReturn');

        $this->actingAs($this->operator);
        Livewire::test(ViewCorrespondence::class, $parameters)
            ->callAction('recordReturn', data: ['returned_to' => 'Arsip TU', 'returned_on' => $returnedOn])
            ->assertHasNoActionErrors()
            ->assertRedirect();

        $this->assertSame(DispositionStatus::Forwarded, $disposition->refresh()->status);
        $this->assertNull($disposition->completionDate());
        $this->assertSame($returnedOn, $disposition->returned_on->toDateString());
        Livewire::test(ViewCorrespondence::class, $parameters)->assertSee('Arsip TU');
    }

    public function test_return_cannot_be_recorded_on_another_letters_disposition(): void
    {
        $this->actingAs($this->operator);
        $disposition = CorrespondenceDisposition::factory()->create([
            'status' => DispositionStatus::Forwarded,
            'forwarded_at' => now(),
        ]);

        $this->expectException(ValidationException::class);
        $this->expectExceptionMessage('Pilih disposisi surat ini');

        app(ManageCorrespondenceDisposition::class)->recordReturn(Correspondence::factory()->create(), $disposition->id, 'Arsip TU', today()->toDateString());
    }

    public function test_legacy_disposition_keeps_staff_name_and_completion_date(): void
    {
        $staff = Staff::factory()->create(['name' => 'Penerima Lama']);
        $disposition = CorrespondenceDisposition::factory()->for($staff)->create([
            'status' => DispositionStatus::Completed,
            'closed_at' => '2026-11-20 09:00:00',
        ]);
        $this->actingAs($this->operator);

        Livewire::test(ViewCorrespondence::class, ['record' => $disposition->correspondence->getRouteKey()])
            ->assertSee('Penerima Lama')
            ->assertSee('20/11/2026');
    }

    public function test_pending_disposition_cannot_be_completed_before_forwarding(): void
    {
        $this->actingAs($this->operator);
        $disposition = CorrespondenceDisposition::factory()->create();

        $this->expectException(ValidationException::class);
        $this->expectExceptionMessage('Status disposisi sudah berubah');

        app(ManageCorrespondenceDisposition::class)->transition($disposition->correspondence, $disposition->id, DispositionStatus::Completed, 'Selesai');
    }
}
