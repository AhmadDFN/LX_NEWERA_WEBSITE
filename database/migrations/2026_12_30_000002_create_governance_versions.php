<?php

use App\Services\GovernanceRules;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('governance_versions', function (Blueprint $table) {
            $table->unsignedInteger('version')->primary();
            $table->json('rules');
            $table->unsignedInteger('restored_from')->nullable();
            $table->timestamp('created_at');
        });
        DB::table('governance_versions')->insert([
            'version' => 0, 'rules' => json_encode(GovernanceRules::DEFAULTS), 'created_at' => now(),
        ]);
    }

    public function down(): void
    {
        Schema::dropIfExists('governance_versions');
    }
};
