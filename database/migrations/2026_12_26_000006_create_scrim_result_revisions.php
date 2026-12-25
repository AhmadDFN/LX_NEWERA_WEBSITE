<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('scrim_result_revisions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('scrim_match_id')->constrained()->restrictOnDelete();
            $table->unsignedInteger('version');
            $table->foreignId('actor_id')->nullable()->constrained('users')->nullOnDelete();
            $table->json('games');
            $table->timestamp('created_at');
            $table->unique(['scrim_match_id', 'version']);
        });
    }

    public function down(): void
    {
        throw new LogicException('Result history is forward-only.');
    }
};
