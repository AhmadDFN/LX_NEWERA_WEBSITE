<?php

namespace App\Http\Controllers\Admin;

use App\Models\ScrimMatch;
use App\Models\ScrimMedia;
use App\Services\ScrimMediaVault;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

class ScrimMediaController
{
    private const HEADERS = ['Cache-Control' => 'private, no-store', 'X-Content-Type-Options' => 'nosniff'];

    private function check(ScrimMatch $match): void
    {
        Gate::authorize('update', $match);
        abort_unless(Schema::hasTable('scrim_media'), 503);
    }

    public function index(ScrimMatch $match): JsonResponse
    {
        $this->check($match);
        $items = ScrimMedia::where('scrim_match_id', $match->id)->latest('id')->simplePaginate(50);

        return response()->json(['data' => $items->getCollection()->map($this->project(...)), 'has_more' => $items->hasMorePages()], 200, self::HEADERS);
    }

    public function store(Request $request, ScrimMatch $match, ScrimMediaVault $vault): JsonResponse
    {
        $this->check($match);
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
        $this->check($match);
        $item = ScrimMedia::where('scrim_match_id', $match->id)->whereNotNull('path')->findOrFail($media);
        $bytes = Storage::disk('local')->get($item->path);
        abort_unless($bytes, 404);
        $vault->audit($request, $item, 'download');

        return response($bytes, 200, self::HEADERS + [
            'Content-Type' => 'image/webp',
            'Content-Disposition' => 'attachment; filename="scrim-'.$item->id.'.webp"',
        ]);
    }

    private function project(ScrimMedia $item): array
    {
        return $item->only('id', 'kind', 'width', 'height', 'bytes', 'vod_url', 'created_at') + [
            'game_id' => $item->scrim_game_id,
            'download_url' => $item->path ? route('scrim.media.download', [$item->scrim_match_id, $item->id], false) : null,
        ];
    }
}
