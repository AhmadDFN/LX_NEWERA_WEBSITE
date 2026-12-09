<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('calendar_discord_messages', function (Blueprint $table) {
            $table->foreignId('calendar_event_id')->primary()->constrained()->restrictOnDelete();
            $table->string('webhook_id', 24);
            $table->string('channel_id', 24);
            $table->string('message_id', 24)->nullable();
            $table->unsignedInteger('synced_version')->default(0);
            $table->string('state', 16)->index();
            $table->uuid('attempt_id')->nullable();
            $table->dateTime('attempted_at')->nullable();
            $table->dateTime('retry_at')->nullable();
            $table->string('error_code', 40)->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        throw new LogicException('LX Discord calendar migration is forward-only. Use a forward fix or restore a verified backup.');
    }
};
