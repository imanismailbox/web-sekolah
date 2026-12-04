<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('correspondences', function (Blueprint $table): void {
            $table->string('file_index', 100)->nullable();
            $table->string('filing_code', 100)->nullable();
            $table->text('summary')->nullable();
        });
    }

    public function down(): void
    {
        if (DB::table('correspondences')->whereNotNull('file_index')->orWhereNotNull('filing_code')->orWhereNotNull('summary')->exists()) {
            throw new RuntimeException('Data lembar disposisi harus dipertahankan.');
        }

        Schema::table('correspondences', function (Blueprint $table): void {
            $table->dropColumn(['file_index', 'filing_code', 'summary']);
        });
    }
};
