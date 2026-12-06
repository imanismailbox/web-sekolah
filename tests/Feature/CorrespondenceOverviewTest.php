<?php

namespace Tests\Feature;

use App\Enums\DispositionStatus;
use App\Filament\Resources\Correspondences\Pages\ListCorrespondences;
use App\Filament\Widgets\CorrespondenceOverview;
use App\Models\Correspondence;
use App\Models\CorrespondenceDisposition;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Spatie\Permission\Models\Role;
use Tests\EnablesLegacyCorrespondence;
use Tests\TestCase;

class CorrespondenceOverviewTest extends TestCase
{
    use EnablesLegacyCorrespondence, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RolePermissionSeeder::class);
    }

    public function test_only_authorized_correspondence_roles_see_the_dashboard_widget(): void
    {
        foreach (['tu', 'kepala_tu', 'kepala_madrasah'] as $role) {
            $this->actingAs(User::factory()->create()->assignRole($role))
                ->get('/kelola-portal-madrasah')
                ->assertOk()
                ->assertSeeLivewire(CorrespondenceOverview::class);
        }

        foreach (['admin', 'editor', 'editor_pkkm', 'super_admin'] as $role) {
            $this->actingAs(User::factory()->create()->assignRole($role))
                ->get('/kelola-portal-madrasah')
                ->assertOk()
                ->assertDontSeeLivewire(CorrespondenceOverview::class);
        }

        Livewire::withoutLazyLoading()->test(CorrespondenceOverview::class)->assertForbidden();

        Role::findByName('tu', 'web')->revokePermissionTo('ViewAny:Correspondence');
        $this->actingAs(User::factory()->create()->assignRole('tu'))
            ->get('/kelola-portal-madrasah')
            ->assertOk()
            ->assertDontSeeLivewire(CorrespondenceOverview::class);
    }

    public function test_counts_and_agenda_filters_distinguish_unassigned_and_pending_letters(): void
    {
        $this->actingAs(User::factory()->create()->assignRole('tu'));
        $unassigned = Correspondence::factory()->create();
        $pending = CorrespondenceDisposition::factory()->create()->correspondence;
        $forwarded = CorrespondenceDisposition::factory()->create(['status' => DispositionStatus::Forwarded])->correspondence;
        $outgoing = Correspondence::factory()->outgoing()->create();

        Livewire::withoutLazyLoading()->test(CorrespondenceOverview::class)
            ->assertSeeInOrder(['Surat masuk', '3', 'Surat keluar', '1', 'Belum didisposisikan', '1', 'Menunggu diteruskan', '1'])
            ->assertSee('tab=incoming')
            ->assertSee('tab=outgoing')
            ->assertSee('filters%5Bdisposition_status%5D%5Bvalue%5D=unassigned')
            ->assertSee('filters%5Bdisposition_status%5D%5Bvalue%5D=pending');

        Livewire::withQueryParams(['tab' => 'incoming', 'filters' => ['disposition_status' => ['value' => 'unassigned']]])
            ->test(ListCorrespondences::class)
            ->assertCanSeeTableRecords([$unassigned])
            ->assertCanNotSeeTableRecords([$pending, $forwarded, $outgoing])
            ->filterTable('disposition_status', 'pending')
            ->assertCanSeeTableRecords([$pending])
            ->assertCanNotSeeTableRecords([$unassigned, $forwarded, $outgoing]);
    }
}
