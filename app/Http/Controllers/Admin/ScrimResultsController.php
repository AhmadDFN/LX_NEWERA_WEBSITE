<?php

namespace App\Http\Controllers\Admin;

use App\Models\ScrimMatch;
use App\Services\ScrimResults;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\ValidationException;

class ScrimResultsController
{
    public function show(int $match, ScrimResults $results): array
    {
        return $results->read($this->resolve($match));
    }

    public function history(int $match, ScrimResults $results): array
    {
        return $results->history($this->resolve($match));
    }

    public function finalize(Request $request, int $match, ScrimResults $results): array
    {
        $model = $this->resolve($match);
        $data = $request->validate(['version' => 'required|integer|min:1']);

        return $results->finalize($model, (int) $data['version'], $request->user()->id);
    }

    public function update(Request $request, int $match, ScrimResults $results): array|JsonResponse
    {
        try {
            $model = $this->resolve($match);
            $data = $request->validate(['reason' => 'nullable|string|max:500', 'version' => 'required|integer|min:1', 'games' => 'required|array|list|max:9', 'games.*' => 'required|array', 'games.*.game_number' => 'required|integer|between:1,9']);

            return $results->save($model, (int) $data['version'], $request->input('games'), $request->user()->id, $data['reason'] ?? null);
        } catch (ValidationException $e) {
            return response()->json(['message' => $e->getMessage(), 'errors' => $e->errors()], 422);
        }
    }

    private function resolve(int $id): ScrimMatch
    {
        Gate::authorize('create', ScrimMatch::class);
        foreach (['scrim_matches', 'scrim_games', 'scrim_result_revisions'] as $table) {
            abort_unless(Schema::hasTable($table), 503);
        }
        abort_unless(Schema::hasColumns('scrim_result_revisions', ['reason', 'finalized_by', 'finalized_at']), 503);
        $match = ScrimMatch::findOrFail($id);
        Gate::authorize('update', $match);
        abort_if($match->status === 'CANCELLED', 404);

        return $match;
    }
}
