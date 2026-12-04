<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('correspondence_dispositions', function (Blueprint $table): void {
            $table->foreignId('staff_id')->nullable()->change();
            $table->text('recipients')->nullable();
            $table->date('completed_on')->nullable();
            $table->string('returned_to')->nullable();
            $table->date('returned_on')->nullable();
        });
    }

    public function down(): void
    {
        if (DB::table('correspondence_dispositions')
            ->whereNull('staff_id')->orWhereNotNull('recipients')->orWhereNotNull('completed_on')
            ->orWhereNotNull('returned_to')->orWhereNotNull('returned_on')->exists()) {
            throw new RuntimeException('Data tindak lanjut pada lembar disposisi harus dipertahankan.');
        }

        Schema::table('correspondence_dispositions', function (Blueprint $table): void {
            $table->foreignId('staff_id')->change();
            $table->dropColumn(['recipients', 'completed_on', 'returned_to', 'returned_on']);
        });
    }
};
