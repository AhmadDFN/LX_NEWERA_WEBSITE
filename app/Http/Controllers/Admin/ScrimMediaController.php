<?php

namespace App\Http\Controllers\Admin;

use App\Models\ScrimMatch;
use App\Models\ScrimMedia;
use App\Services\ActivityLogger;
use App\Services\ScrimMediaGallery;
use App\Services\ScrimMediaVault;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

class ScrimMediaController
{
    private const HEADERS = ['Cache-Control' => 'private, no-store', 'X-Content-Type-Options' => 'nosniff'];

    private const STATES = 'in:PRIVATE,MEMBER_VISIBLE,ARCHIVED';

    private function scoped(Request $request, ScrimMatch $match, bool $published = false): Builder
    {
        if ($published) {
            abort_unless(in_array($match->status, ScrimMatch::MEMBER_VISIBLE_STATUSES, true), 404);
            Gate::authorize('view', $match);
        } else {
            Gate::authorize('update', $match);
        }
        abort_unless(Schema::hasColumns('scrim_media', ['visibility', 'approved_by', 'approved_at']), 503);
        $query = ScrimMedia::where('scrim_match_id', $match->id);

        return $published ? $query->memberApproved() : $query;
    }

    public function visibility(Request $request, ScrimMatch $match, int $media): JsonResponse
    {
        $query = $this->scoped($request, $match);
        $state = $request->validate(['visibility' => ['required', 'string', self::STATES]])['visibility'];

        return DB::transaction(function () use ($request, $query, $media, $state) {
            $item = $query->lockForUpdate()->findOrFail($media);
            $before = $item->only('visibility', 'approved_by', 'approved_at');
            $item->visibility = $state;
            $item->approved_by = $state === 'MEMBER_VISIBLE' ? $request->user()->id : null;
            $item->approved_at = $state === 'MEMBER_VISIBLE' ? now() : null;
            $item->saveOrFail();
            ActivityLogger::record($request, 'scrim', 'scrim.media.visibility', 'Akses media scrim', 'scrim_media', $media,
                $before, $item->only('scrim_match_id', 'kind', 'visibility', 'approved_by', 'approved_at'));

            return response()->json(['data' => $this->project($item)], 200, self::HEADERS);
        });
    }

    public function index(Request $request, ScrimMatch $match): JsonResponse
    {
        return $this->listing($request, $match, false);
    }

    public function published(Request $request, ScrimMatch $match): JsonResponse
    {
        return $this->listing($request, $match, true);
    }

    private function listing(Request $request, ScrimMatch $match, bool $published): JsonResponse
    {
        $query = $this->scoped($request, $match, $published);
        $filters = $request->validate([
            'kind' => ['sometimes', 'string', 'in:vod,screenshot,evidence'],
            'visibility' => $published ? ['prohibited'] : ['sometimes', 'string', self::STATES],
            'game_id' => ['sometimes', 'integer', 'min:1'],
            'page' => ['sometimes', 'integer', 'between:1,100000'],
        ]);
        foreach (['kind', 'visibility', 'game_id'] as $key) {
            if (isset($filters[$key])) {
                $query->where($key === 'game_id' ? 'scrim_game_id' : $key, $filters[$key]);
            }
        }
        $items = $query->with('game:id,game_number')->latest('id')->simplePaginate(50);

        return response()->json([
            'data' => $items->getCollection()->map(fn ($item) => $this->project($item, $published)),
            'has_more' => $items->hasMorePages(),
        ], 200, self::HEADERS);
    }

    public function store(Request $request, ScrimMatch $match, ScrimMediaVault $vault): JsonResponse
    {
        $this->scoped($request, $match);
        $validator = validator($request->all(), [
            'game_id' => ['nullable', 'integer', 'min:1'],
            'kind' => ['sometimes', 'in:screenshot,evidence', 'prohibits:vod_url'],
            'file' => ['bail', 'required_without:vod_url', 'prohibits:vod_url', 'file', 'max:8192', 'mimetypes:image/jpeg,image/png,image/webp', 'extensions:jpg,jpeg,png,webp'],
            'vod_url' => ['required_without:file', 'string', 'max:255', 'regex:~\Ahttps://(?:(?:www\.)?youtube\.com/watch\?v=[a-zA-Z0-9_-]{11}|youtu\.be/[a-zA-Z0-9_-]{11}|(?:www\.)?twitch\.tv/videos/[0-9]{1,20})\z~'],
        ]);

        try {
            $item = $vault->store($request, $match, $validator->validate());
        } catch (ValidationException $exception) {
            return response()->json(['errors' => $exception->errors()], 422, self::HEADERS);
        }

        return response()->json(['data' => $this->project($item)], 201, self::HEADERS);
    }

    public function download(Request $request, ScrimMatch $match, int $media, ScrimMediaVault $vault): Response
    {
        return $this->file($request, $this->scoped($request, $match), $media, $vault);
    }

    public function attachment(Request $request, ScrimMatch $match, int $media, ScrimMediaVault $vault): Response
    {
        return $this->file($request, $this->scoped($request, $match, true), $media, $vault);
    }

    public function preview(Request $request, ScrimMatch $match, int $media, ScrimMediaVault $vault): Response
    {
        return $this->image($this->scoped($request, $match), $media, $vault);
    }

    public function memberPreview(Request $request, ScrimMatch $match, int $media, ScrimMediaVault $vault): Response
    {
        return $this->image($this->scoped($request, $match, true), $media, $vault);
    }

    /** Not audited: one gallery page would add a log row per card. */
    private function image(Builder $query, int $media, ScrimMediaVault $vault): Response
    {
        $bytes = $vault->preview($query->whereNotNull('path')->findOrFail($media));
        abort_unless($bytes, 404);

        return response($bytes, 200, self::HEADERS + ['Content-Type' => 'image/webp', 'Content-Disposition' => 'inline']);
    }

    private function file(Request $request, Builder $query, int $media, ScrimMediaVault $vault): Response
    {
        $item = $query->whereNotNull('path')->findOrFail($media);
        $bytes = Storage::disk('local')->get($item->path);
        abort_unless($bytes, 404);
        $vault->audit($request, $item, 'download');

        return response($bytes, 200, self::HEADERS + [
            'Content-Type' => 'image/webp',
            'Content-Disposition' => 'attachment; filename="scrim-'.$item->id.'.webp"',
        ]);
    }

    private function project(ScrimMedia $item, bool $published = false): array
    {
        return $item->only('id', 'kind', 'visibility', 'width', 'height', 'bytes', 'vod_url', 'created_at') + [
            'game_id' => $item->scrim_game_id,
            'game_number' => $item->game?->game_number,
        ] + ScrimMediaGallery::urls($item, $published);
    }
}
