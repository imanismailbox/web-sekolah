<?php

namespace Tests\Feature\Filament;

use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\TestCase;

class SisumakuPanelAccessTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_is_redirected_to_sisumaku_login(): void
    {
        $this->get('/sisumaku')->assertRedirect('/sisumaku/login');
    }

    #[TestWith(['tu', true])]
    #[TestWith(['kepala_tu', true])]
    #[TestWith(['kepala_madrasah', true])]
    #[TestWith(['admin', false])]
    #[TestWith(['super_admin', false])]
    #[TestWith(['editor', false])]
    #[TestWith(['editor_pkkm', false])]
    #[TestWith([null, false])]
    public function test_sisumaku_panel_admits_only_its_roles(?string $role, bool $allowed): void
    {
        $this->seed(RolePermissionSeeder::class);
        $user = User::factory()->create();

        if ($role !== null) {
            $user->assignRole($role);
        }

        $response = $this->actingAs($user)->get('/sisumaku');

        if ($allowed) {
            $response->assertOk()->assertSee('Sisumaku');
        } else {
            $response->assertForbidden()->assertSee('Silakan logout dulu');
        }
    }

    public function test_panel_does_not_expose_admin_resources(): void
    {
        app()->setLocale('en');
        $this->seed(RolePermissionSeeder::class);
        $user = User::factory()->create(['created_at' => '2026-12-07 10:54:17'])->assignRole(['tu', 'super_admin']);

        $this->actingAs($user)->get('/sisumaku')->assertOk()
            ->assertDontSee('/sisumaku/users', false)
            ->assertDontSee('/sisumaku/shield/roles', false);
        $this->get('/sisumaku/users')->assertNotFound();
        $this->get('/sisumaku/correspondences')->assertNotFound();
        $this->get('/kelola-portal-madrasah/users')->assertOk()
            ->assertSee('07 Dec 2026')
            ->assertDontSee('7 Desember 2026');
    }
}
