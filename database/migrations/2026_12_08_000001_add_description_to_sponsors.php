<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('sponsors', 'description')) {
            Schema::table('sponsors', function (Blueprint $table) {
                $table->text('description')->nullable()->after('logo_path');
            });
        }
    }

    public function down(): void
    {
        throw new LogicException('Sponsor description migration is forward-only. Use a forward fix or restore a verified backup.');
    }
};
