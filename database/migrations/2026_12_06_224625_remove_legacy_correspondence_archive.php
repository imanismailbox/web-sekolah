<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Spatie\Permission\PermissionRegistrar;

return new class extends Migration
{
    public $withinTransaction = false;

    public function up(): void
    {
        $this->deleteDirectory('local', 'correspondence');

        $exports = DB::table('exports')
            ->where('exporter', 'App\Filament\Resources\Correspondences\Exports\CorrespondenceExporter');

        $exports->select(['id', 'file_disk'])->chunkById(100, function (Collection $batch): void {
            foreach ($batch as $export) {
                $this->deleteDirectory($export->file_disk, 'filament_exports/'.$export->id);
            }
        });
        $exports->delete();

        DB::table('notifications')->where('data->actions[0]->name', 'viewCorrespondence')->delete();
        DB::table('activity_log')->whereIn('subject_type', ['App\Models\Correspondence', 'App\Models\CorrespondenceDisposition'])->delete();
        DB::table('permissions')->where('name', 'like', '%:Correspondence')->delete();
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        Schema::dropIfExists('correspondence_dispositions');
        Schema::dropIfExists('correspondences');
    }

    public function down(): void
    {
        throw new RuntimeException('The deleted legacy correspondence archive can only be recovered from a backup.');
    }

    private function deleteDirectory(string $diskName, string $directory): void
    {
        $disk = Storage::disk($diskName);

        if ($disk->directoryExists($directory) && ! $disk->deleteDirectory($directory)) {
            throw new RuntimeException("Could not remove the legacy directory [{$directory}] from disk [{$diskName}].");
        }
    }
};
