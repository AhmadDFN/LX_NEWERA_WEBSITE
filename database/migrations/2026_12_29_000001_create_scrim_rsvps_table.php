<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('scrim_rsvps', function (Blueprint $table) {
            $table->id();
            $table->foreignId('scrim_match_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->enum('status', ['IN', 'TENTATIVE', 'OUT']);
            $table->timestamps();
            $table->unique(['scrim_match_id', 'user_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('scrim_rsvps');
    }
};
