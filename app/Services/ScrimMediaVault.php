<?php

namespace App\Services;

use App\Models\ScrimGame;
use App\Models\ScrimMatch;
use App\Models\ScrimMedia;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Throwable;

class ScrimMediaVault
{
    public function store(Request $request, ScrimMatch $match, array $input): ScrimMedia
    {
        $game = $input['game_id'] ?? null;
        $file = $input['file'] ?? null;
        $bytes = $file ? $this->webp($file) : null;
        $path = $file ? 'scrim-media/'.Str::uuid().'.webp' : null;
        $disk = Storage::disk('local');

        try {
            return DB::transaction(function () use ($request, $match, $input, $game, $bytes, $path, $disk) {
                ScrimMatch::whereKey($match->id)->lockForUpdate()->firstOrFail();
                if ($game !== null && ! ScrimGame::where('scrim_match_id', $match->id)->whereKey($game)->lockForUpdate()->first()) {
                    throw ValidationException::withMessages(['game_id' => 'Game tidak valid.']);
                }
                $attributes = ['kind' => 'vod', 'vod_url' => $input['vod_url'] ?? null];
                if ($path !== null) {
                    abort_unless($disk->put($path, $bytes, 'private'), 503);
                    [$width, $height] = getimagesizefromstring($bytes);
                    $attributes = compact('path', 'width', 'height') + ['bytes' => strlen($bytes), 'kind' => $input['kind'] ?? 'screenshot'];
                }
                $media = ScrimMedia::create($attributes + [
                    'scrim_match_id' => $match->id, 'scrim_game_id' => $game, 'uploaded_by' => $request->user()->id,
                ]);
                $this->audit($request, $media, 'upload');

                return $media;
            });
        } catch (Throwable $error) {
            if ($path !== null) {
                $disk->delete($path);
            }
            throw $error;
        }
    }

    public function audit(Request $request, ScrimMedia $media, string $action): void
    {
        ActivityLogger::record($request, 'scrim', 'scrim.media.'.$action, 'Scrim media '.$action, 'scrim_media', $media->id, [], $media->only('scrim_match_id', 'scrim_game_id', 'kind'));
    }

    private function webp(UploadedFile $file): string
    {
        abort_unless(function_exists('imagewebp') && function_exists('imagecreatefromstring'), 503);
        $invalid = ValidationException::withMessages(['file' => 'Gambar tidak valid.']);
        $info = @getimagesize($file->getPathname());
        if (! $info || ! in_array($info[2], [IMAGETYPE_PNG, IMAGETYPE_JPEG, IMAGETYPE_WEBP], true)
            || max($info[0], $info[1]) > 4096 || $info[0] * $info[1] > 10000000) {
            throw $invalid;
        }
        $image = @imagecreatefromstring($file->get());
        if (! $image || imagesx($image) !== $info[0] || imagesy($image) !== $info[1]) {
            throw $invalid;
        }
        imagepalettetotruecolor($image);
        ob_start();
        try {
            $ok = @imagewebp($image, null, 90);
            $bytes = ob_get_contents();
        } finally {
            ob_end_clean();
        }
        if (! $ok || ! $bytes || strlen($bytes) > 8388608 || ! @getimagesizefromstring($bytes)) {
            throw $invalid;
        }

        return $bytes;
    }
}
