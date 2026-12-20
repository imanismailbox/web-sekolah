<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('album_photos', function (Blueprint $table) {
            $table->string('youtube_url')->nullable()->after('image');
            $table->string('image')->nullable()->change();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        DB::table('album_photos')->whereNull('image')->delete();

        Schema::table('album_photos', function (Blueprint $table) {
            $table->string('image')->nullable(false)->change();
            $table->dropColumn('youtube_url');
        });
    }
};
