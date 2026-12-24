<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('calendar_fonnte_publications', function (Blueprint $table) {
            $table->id();
            $table->foreignId('calendar_event_id')->unique()->constrained('calendar_events')->cascadeOnDelete();
            $table->string('state', 24);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('calendar_fonnte_publications');
    }
};
