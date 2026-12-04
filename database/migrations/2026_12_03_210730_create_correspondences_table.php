<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('correspondences', function (Blueprint $table): void {
            $table->id();
            $table->string('direction', 8);
            $table->string('agenda_number', 100);
            $table->date('agenda_date')->index();
            $table->unsignedSmallInteger('agenda_year');
            $table->string('sender_number', 150)->nullable();
            $table->string('official_number', 150)->nullable();
            $table->date('letter_date');
            $table->date('received_on')->nullable();
            $table->string('sender')->nullable();
            $table->string('recipient')->nullable();
            $table->string('subject');
            $table->date('sent_on')->nullable();
            $table->string('delivery_method')->nullable();
            $table->string('attachment_path')->nullable();
            $table->timestamps();

            $table->unique(['direction', 'agenda_year', 'agenda_number'], 'correspondence_agenda_unique');
            $table->unique(['agenda_year', 'official_number'], 'correspondence_official_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('correspondences');
    }
};
