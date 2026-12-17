<?php

namespace Tests\Feature\Filament;

use App\Filament\Pages\ManageGeneralSettings;
use App\Models\User;
use App\Settings\GeneralSettings;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;

class HomePopupSettingsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('public');
        $this->seed(RolePermissionSeeder::class);
        $this->actingAs(User::factory()->create()->assignRole('admin'));
    }

    public function test_admin_enables_home_popup_and_uploads_image(): void
    {
        Livewire::test(ManageGeneralSettings::class)
            ->fillForm([
                'home_popup_enabled' => true,
                'home_popup_image' => UploadedFile::fake()->image('popup.jpg', 800, 1000),
            ])
            ->call('save')
            ->assertHasNoFormErrors();

        $settings = app(GeneralSettings::class)->refresh();
        $this->assertTrue($settings->home_popup_enabled);
        $this->assertNotNull($settings->home_popup_image);
        Storage::disk('public')->assertExists($settings->home_popup_image);
    }

    public function test_admin_can_disable_home_popup(): void
    {
        $settings = app(GeneralSettings::class);
        $settings->home_popup_enabled = true;
        $settings->home_popup_image = 'settings/popup.jpg';
        $settings->save();

        Livewire::test(ManageGeneralSettings::class)
            ->fillForm([
                'home_popup_enabled' => false,
            ])
            ->call('save')
            ->assertHasNoFormErrors();

        $this->assertFalse(app(GeneralSettings::class)->refresh()->home_popup_enabled);
    }

    public function test_home_popup_rejects_non_image_file(): void
    {
        Livewire::test(ManageGeneralSettings::class)
            ->fillForm([
                'home_popup_image' => UploadedFile::fake()->create('dokumen.pdf', 100, 'application/pdf'),
            ])
            ->call('save')
            ->assertHasFormErrors(['home_popup_image']);
    }
}
