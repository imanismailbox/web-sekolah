<?php

namespace Tests\Feature;

use App\Models\Correspondence;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\EnablesLegacyCorrespondence;
use Tests\TestCase;

class CorrespondenceAttachmentTest extends TestCase
{
    use EnablesLegacyCorrespondence, RefreshDatabase;

    public function test_only_authorized_staff_can_download_the_record_attachment(): void
    {
        $this->seed(RolePermissionSeeder::class);
        Storage::fake('local');
        Storage::disk('local')->put('correspondence/test.pdf', '%PDF-1.4 record attachment');
        Storage::disk('local')->put('correspondence/another.pdf', '%PDF-1.4 different attachment');
        $letter = Correspondence::factory()->create(['attachment_path' => 'correspondence/test.pdf']);
        $url = route('correspondences.attachment', ['correspondence' => $letter, 'path' => 'correspondence/another.pdf']);

        $this->get($url)->assertForbidden();

        foreach (['admin', 'editor', 'editor_pkkm'] as $role) {
            $this->actingAs(User::factory()->create()->assignRole($role))->get($url)->assertForbidden();
        }

        foreach (['tu', 'kepala_madrasah'] as $role) {
            $response = $this->actingAs(User::factory()->create()->assignRole($role))->get($url);

            $response->assertDownload('surat-'.$letter->id.'.pdf');
            $this->assertSame('%PDF-1.4 record attachment', $response->streamedContent());
        }

        Storage::disk('local')->delete('correspondence/test.pdf');
        $this->get($url)->assertNotFound();
    }
}
