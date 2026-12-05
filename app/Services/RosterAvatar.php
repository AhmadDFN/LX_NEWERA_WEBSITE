<?php

namespace App\Services;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class RosterAvatar
{
    public function store(UploadedFile $file): string
    {
        $bytes = $file->get();
        $info = @getimagesizefromstring($bytes);
        if (! function_exists('imagewebp') || ! $info || ! in_array($info[2], [IMAGETYPE_JPEG, IMAGETYPE_PNG, IMAGETYPE_WEBP], true) || max($info[0], $info[1]) > 4096) {
            throw ValidationException::withMessages(['avatar' => 'Gunakan JPEG, PNG, atau WebP hingga 4096 piksel per sisi.']);
        }
        $image = @imagecreatefromstring($bytes);
        if (! $image) {
            throw ValidationException::withMessages(['avatar' => 'Gambar tidak dapat dibaca.']);
        }
        if (! imageistruecolor($image)) {
            imagepalettetotruecolor($image);
        }
        if (max($info[0], $info[1]) > 1200) {
            $image = imagescale($image, (int) round(1200 * $info[0] / max($info[0], $info[1])));
        }
        if (! $image) {
            throw ValidationException::withMessages(['avatar' => 'Ukuran gambar tidak dapat disesuaikan.']);
        }
        imagesavealpha($image, true);
        ob_start();
        try {
            $ok = imagewebp($image, null, 85);
            $blob = ob_get_contents();
        } finally {
            ob_end_clean();
        }
        $path = 'roster-avatars/'.Str::uuid().'.webp';
        if (! $ok || ! $blob || ! Storage::disk('local')->put($path, $blob)) {
            throw ValidationException::withMessages(['avatar' => 'Gambar tidak dapat disimpan.']);
        }

        return $path;
    }

    public function remove(?string $path): void
    {
        if ($path && str_starts_with($path, 'roster-avatars/')) {
            Storage::disk('local')->delete($path);
        }
    }
}
