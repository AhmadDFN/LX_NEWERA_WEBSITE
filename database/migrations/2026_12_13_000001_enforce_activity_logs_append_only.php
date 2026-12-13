<?php

use App\Support\ActivityLogDatabaseGuard;
use Illuminate\Database\Migrations\Migration;

return new class extends Migration
{
    public function up(): void
    {
        ActivityLogDatabaseGuard::install();
    }

    public function down(): void
    {
        throw new LogicException('Activity log database guards are forward-only. Use a forward fix or restore a verified backup.');
    }
};
