<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('scrim_matches', function (Blueprint $table) {
            $table->unsignedSmallInteger('start_interval_minutes')->nullable();
            $table->string('rsvp_deadline', 16)->nullable();
        });
        DB::table('scrim_matches')->where(function ($query) {
            $query->whereNotNull('open_room_at')->orWhereNotNull('calendar_event_id');
        })->update(['start_interval_minutes' => 15, 'rsvp_deadline' => 'open_room']);
    }

    public function down(): void
    {
        Schema::table('scrim_matches', fn (Blueprint $table) => $table->dropColumn(['start_interval_minutes', 'rsvp_deadline']));
    }
};
