<?php

namespace Tests\Feature;

use App\Filament\Resources\Correspondences\CorrespondenceResource;
use App\Filament\Resources\Correspondences\Pages\CreateCorrespondence;
use App\Filament\Resources\Correspondences\Pages\EditCorrespondence;
use App\Filament\Resources\Correspondences\Pages\ViewCorrespondence;
use App\Models\Correspondence;
use App\Models\Staff;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\EnablesLegacyCorrespondence;
use Tests\TestCase;

class CorrespondenceNotificationTest extends TestCase
{
    use EnablesLegacyCorrespondence, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RolePermissionSeeder::class);
    }

    public function test_only_new_incoming_letters_notify_principal_and_deputy_once(): void
    {
        $principal = User::factory()->create()->assignRole('kepala_madrasah');
        $deputy = User::factory()->create()->assignRole('kepala_tu');
        $dualRole = User::factory()->create()->assignRole(['kepala_tu', 'kepala_madrasah']);
        $operator = User::factory()->create()->assignRole('tu');
        $admin = User::factory()->create()->assignRole('admin');
        $this->actingAs($operator);

        Livewire::test(CreateCorrespondence::class)
            ->fillForm([
                'direction' => 'incoming',
                'agenda_number' => '001',
                'letter_date' => '2026-12-02',
                'received_on' => '2026-12-03',
                'sender' => 'Kantor Kemenag',
                'subject' => 'Perihal privat',
            ])
            ->call('create')->assertHasNoFormErrors();
        $letter = Correspondence::query()->sole();

        Livewire::test(EditCorrespondence::class, ['record' => $letter->getRouteKey()])
            ->fillForm(['subject' => 'Koreksi perihal privat'])
            ->call('save')->assertHasNoFormErrors();
        Livewire::test(CreateCorrespondence::class)
            ->fillForm([
                'direction' => 'outgoing',
                'agenda_number' => '001',
                'official_number' => '001/MD/2026',
                'letter_date' => '2026-12-03',
                'recipient' => 'Kantor Kemenag',
                'subject' => 'Surat keluar',
            ])
            ->call('create')->assertHasNoFormErrors();

        foreach ([$principal, $deputy, $dualRole] as $manager) {
            $notification = $manager->unreadNotifications()->sole();
            $this->assertSame('Surat masuk baru', $notification->data['title']);
            $this->assertSame(CorrespondenceResource::getUrl('view', ['record' => $letter]), $notification->data['actions'][0]['url']);
            $this->assertStringNotContainsString('Perihal privat', json_encode($notification->data, JSON_THROW_ON_ERROR));
        }

        $this->assertFalse($operator->notifications()->exists());
        $this->assertFalse($admin->notifications()->exists());
    }

    public function test_a_deputy_assigning_a_disposition_notifies_all_tu_accounts_without_the_instructions(): void
    {
        $deputy = User::factory()->create()->assignRole('kepala_tu');
        $principal = User::factory()->create()->assignRole('kepala_madrasah');
        $operators = User::factory()->count(2)->create()->each(fn (User $user) => $user->assignRole('tu'));
        $recipient = Staff::factory()->create(['is_active' => true]);
        $letter = Correspondence::factory()->create();
        $this->actingAs($deputy);

        Livewire::test(ViewCorrespondence::class, ['record' => $letter->getRouteKey()])
            ->callAction('assignDisposition', data: ['staff_ids' => [$recipient->id], 'instructions' => 'Instruksi internal'])
            ->assertHasNoActionErrors()->assertRedirect();

        foreach ($operators as $operator) {
            $notification = $operator->unreadNotifications()->sole();
            $this->assertSame('Disposisi baru', $notification->data['title']);
            $this->assertSame(CorrespondenceResource::getUrl('view', ['record' => $letter]), $notification->data['actions'][0]['url']);
            $this->assertStringNotContainsString('Instruksi internal', json_encode($notification->data, JSON_THROW_ON_ERROR));
        }

        $this->assertFalse($deputy->notifications()->exists());
        $this->assertFalse($principal->notifications()->exists());
    }
}
