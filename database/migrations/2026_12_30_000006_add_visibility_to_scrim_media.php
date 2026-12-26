<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('scrim_media', function (Blueprint $table) {
            $table->string('visibility', 20)->default('PRIVATE');
            $table->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('approved_at')->nullable();
            $table->index(['scrim_match_id', 'visibility', 'kind']);
        });
    }

    public function down(): void
    {
        Schema::table('scrim_media', function (Blueprint $table) {
            $table->dropIndex(['scrim_match_id', 'visibility', 'kind']);
            $table->dropConstrainedForeignId('approved_by');
            $table->dropColumn(['visibility', 'approved_at']);
        });
    }
};
