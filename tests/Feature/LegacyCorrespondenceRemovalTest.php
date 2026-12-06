<?php

namespace Tests\Feature;

use App\Models\IncomingLetter;
use App\Models\Staff;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Spatie\Permission\Models\Permission;
use Tests\TestCase;

class LegacyCorrespondenceRemovalTest extends TestCase
{
    use RefreshDatabase;

    public function test_cleanup_removes_the_legacy_archive_without_touching_sisumaku_or_other_exports(): void
    {
        $disk = Storage::fake('local');
        $user = User::factory()->create();
        $migrations = database_path('migrations');
        (require $migrations.'/2026_12_03_210730_create_correspondences_table.php')->up();
        (require $migrations.'/2026_12_03_210731_create_correspondence_dispositions_table.php')->up();

        $legacyLetter = DB::table('correspondences')->insertGetId([
            'direction' => 'incoming',
            'agenda_number' => '01',
            'agenda_date' => '2026-01-05',
            'agenda_year' => 2026,
            'letter_date' => '2026-01-05',
            'subject' => 'Surat lama',
            'attachment_path' => 'correspondence/surat.pdf',
        ]);
        DB::table('correspondence_dispositions')->insert([
            'correspondence_id' => $legacyLetter,
            'staff_id' => Staff::factory()->create()->id,
            'status' => 'pending',
            'instructions' => 'Tindak lanjuti',
        ]);
        $disk->put('correspondence/surat.pdf', 'Lampiran lama');
        $currentLetter = IncomingLetter::factory()->for($user, 'recorder')
            ->create(['attachment_path' => 'sisumaku/surat-masuk/surat.pdf']);
        $disk->put($currentLetter->attachment_path, 'Lampiran Sisumaku');

        $legacyExport = $this->createExport($user, 'App\Filament\Resources\Correspondences\Exports\CorrespondenceExporter');
        $staffExport = $this->createExport($user, 'App\Filament\Resources\Staff\Exports\StaffExporter');
        $disk->put("filament_exports/{$legacyExport}/surat.csv", 'Ekspor lama');
        $disk->put("filament_exports/{$staffExport}/pegawai.csv", 'Ekspor pegawai');
        $legacyNotice = $this->createNotification($user, 'viewCorrespondence');
        $currentNotice = $this->createNotification($user, 'view');
        $legacyPermission = Permission::findOrCreate('View:Correspondence', 'web');
        $currentPermission = Permission::findOrCreate('View:Staff', 'web');
        $legacyLog = DB::table('activity_log')->insertGetId([
            'description' => 'Surat dicatat',
            'subject_type' => 'App\Models\Correspondence',
            'subject_id' => $legacyLetter,
        ]);

        $migration = require $migrations.'/2026_12_06_224625_remove_legacy_correspondence_archive.php';
        $migration->up();
        $migration->up();

        $this->assertFalse(Schema::hasTable('correspondences'));
        $this->assertFalse(Schema::hasTable('correspondence_dispositions'));
        $disk->assertMissing(['correspondence/surat.pdf', "filament_exports/{$legacyExport}/surat.csv"]);
        $this->assertDatabaseMissing('exports', ['id' => $legacyExport]);
        $this->assertDatabaseMissing('notifications', ['id' => $legacyNotice]);
        $this->assertDatabaseMissing('activity_log', ['id' => $legacyLog]);
        $this->assertModelMissing($legacyPermission);

        $this->assertModelExists($currentLetter);
        $this->assertModelExists($currentPermission);
        $this->assertDatabaseHas('exports', ['id' => $staffExport]);
        $this->assertDatabaseHas('notifications', ['id' => $currentNotice]);
        $disk->assertExists([$currentLetter->attachment_path, "filament_exports/{$staffExport}/pegawai.csv"]);
    }

    private function createExport(User $user, string $exporter): int
    {
        return DB::table('exports')->insertGetId([
            'user_id' => $user->id,
            'file_disk' => 'local',
            'exporter' => $exporter,
            'total_rows' => 1,
        ]);
    }

    private function createNotification(User $user, string $action): string
    {
        $id = (string) Str::uuid();
        DB::table('notifications')->insert([
            'id' => $id,
            'type' => 'Filament\Notifications\DatabaseNotification',
            'notifiable_type' => User::class,
            'notifiable_id' => $user->id,
            'data' => json_encode(['actions' => [['name' => $action]]], JSON_THROW_ON_ERROR),
        ]);

        return $id;
    }
}
