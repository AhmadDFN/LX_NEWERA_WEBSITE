<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('activity_log_outbox', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('activity_log_id')->unique();
            $table->string('event_id', 64)->unique();
            $table->longText('payload');
            $table->char('payload_sha256', 64);
            $table->timestamp('created_at');
            $table->timestamp('last_attempt_at')->nullable();
            $table->unsignedInteger('attempts')->default(0);
            $table->timestamp('delivered_at')->nullable();
            $table->index(['delivered_at', 'last_attempt_at', 'id']);
        });
    }

    public function down(): void
    {
        throw new LogicException('The audit outbox is forward-only. Preserve its pending events during recovery.');
    }
};
