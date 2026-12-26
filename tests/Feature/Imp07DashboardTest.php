<?php

use App\Models\Division;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;

uses(RefreshDatabase::class);

it('scales lobby capacity by the number of teams without changing individual limits', function () {
    $division = Division::where('slug', 'operation')->firstOrFail();
    foreach (['East', 'West'] as $name) {
        DB::table('teams')->insert(['division_id' => $division->id, 'name' => $name]);
    }
    $count = $division->teams()->count();
    $this->actingAs(User::factory()->create())->get('/dashboard')->assertInertia(fn ($page) => $page
        ->where('divisionsStats', fn ($rows) => collect($rows)->firstWhere('slug', 'operation')['capacity'] === ['teams' => $count, 'starter' => 3 * $count, 'substitute' => 2 * $count]));
});
