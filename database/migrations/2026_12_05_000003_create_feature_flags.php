<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('feature_flags', function (Blueprint $t) {
            $t->string('key', 40)->primary();
            $t->boolean('enabled');
        });
    }

    public function down(): void
    {
        throw new LogicException('LX Phase 1B migrations are forward-only. Use a forward fix or restore a verified backup.');
    }
};
