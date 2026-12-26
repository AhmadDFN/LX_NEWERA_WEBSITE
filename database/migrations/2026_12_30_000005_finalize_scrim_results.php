<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('scrim_result_revisions', function (Blueprint $table) {
            $table->string('reason', 500)->nullable();
            $table->timestamp('finalized_at')->nullable();
            $table->foreignId('finalized_by')->nullable()->constrained('users')->nullOnDelete();
        });
    }

    public function down(): void
    {
        throw new LogicException('Result history is forward-only.');
    }
};
