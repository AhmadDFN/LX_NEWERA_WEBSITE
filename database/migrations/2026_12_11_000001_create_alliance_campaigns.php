<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('alliance_campaigns', function (Blueprint $table) {
            $table->id();
            $table->foreignId('sponsor_id')->constrained()->restrictOnDelete();
            $table->string('title', 160);
            $table->enum('media_kind', ['tiktok', 'image'])->default('tiktok');
            $table->string('source_url', 2048)->nullable();
            $table->string('post_id', 32)->nullable();
            $table->string('media_path', 255)->nullable();
            $table->enum('placement', ['featured'])->default('featured');
            $table->unsignedTinyInteger('priority')->default(50);
            $table->enum('publish_state', ['draft', 'published', 'paused', 'archived'])->default('draft');
            $table->timestamp('starts_at')->nullable();
            $table->timestamp('ends_at')->nullable();
            $table->unsignedInteger('version')->default(1);
            $table->timestamps();
            $table->index(['publish_state', 'starts_at', 'ends_at']);
            $table->index(['sponsor_id', 'placement']);
        });

        Schema::create('alliance_settings', function (Blueprint $table) {
            $table->unsignedTinyInteger('id')->primary();
            $table->foreignId('featured_campaign_id')->nullable()->constrained('alliance_campaigns')->nullOnDelete();
            $table->unsignedInteger('version')->default(1);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        throw new LogicException('Alliance migrations are forward-only. Use a forward fix or restore a verified backup.');
    }
};
