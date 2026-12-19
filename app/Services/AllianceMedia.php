<?php

namespace App\Services;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class AllianceMedia
{
    public function store(UploadedFile $file): string
    {
        $bytes = $file->get();
        $info = @getimagesizefromstring($bytes);
        if (! $info || $info[0] < 1 || $info[1] < 1 || max($info[0], $info[1]) > 4096 || ! in_array($info[2], [IMAGETYPE_JPEG, IMAGETYPE_PNG, IMAGETYPE_WEBP, IMAGETYPE_GIF], true) || ! function_exists('imagewebp')) {
            throw ValidationException::withMessages(['media_upload' => 'Pilih JPEG, PNG, WebP atau GIF hingga 4096 piksel per sisi.']);
        }
        $image = @imagecreatefromstring($bytes);
        if (! $image) {
            throw ValidationException::withMessages(['media_upload' => 'Gambar tidak dapat dibaca.']);
        }
        if (! imageistruecolor($image)) {
            imagepalettetotruecolor($image);
        }
        imagesavealpha($image, true);
        ob_start();
        try {
            $ok = imagewebp($image, null, 85);
            $blob = ob_get_contents();
        } finally {
            ob_end_clean();
            imagedestroy($image);
        }

        $path = 'alliance-media/'.Str::uuid().'.webp';
        if (! $ok || ! $blob || ! Storage::disk('local')->put($path, $blob)) {
            throw ValidationException::withMessages(['media_upload' => 'Media tidak dapat disimpan.']);
        }

        return $path;
    }
}
