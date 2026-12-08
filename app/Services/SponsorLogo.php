<?php

namespace App\Services;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class SponsorLogo
{
    public const FILENAME = '[0-9a-f-]{36}\.webp';

    public static function validPath(string $path): bool
    {
        return filter_var($path, FILTER_VALIDATE_URL) && str_starts_with($path, 'https://')
            || preg_match('~^/?images/(?:[a-zA-Z0-9_-]+/)*[a-zA-Z0-9_.-]+\.(?:png|jpe?g|webp|gif)$~iD', $path)
            || preg_match('~^sponsor-logos/'.self::FILENAME.'$~D', $path);
    }

    public static function url(?string $path): ?string
    {
        if (! $path || ! self::validPath($path)) {
            return null;
        }

        return str_starts_with($path, 'sponsor-logos/')
            ? route('sponsor.logo', ['file' => basename($path)])
            : asset($path);
    }

    public function store(UploadedFile $file): string
    {
        $bytes = $file->get();
        $info = @getimagesizefromstring($bytes);
        if (! $info || max($info[0], $info[1]) > 4096 || ! in_array($info[2], [IMAGETYPE_JPEG, IMAGETYPE_PNG, IMAGETYPE_WEBP, IMAGETYPE_GIF], true) || ! function_exists('imagewebp')) {
            throw ValidationException::withMessages(['logo_upload' => 'Gunakan JPEG, PNG, WebP atau GIF hingga 4096 piksel per sisi.']);
        }
        $image = @imagecreatefromstring($bytes);
        if (! $image) {
            throw ValidationException::withMessages(['logo_upload' => 'Gambar tidak dapat dibaca.']);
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
        }
        $path = 'sponsor-logos/'.Str::uuid().'.webp';
        if (! $ok || ! $blob || ! Storage::disk('local')->put($path, $blob)) {
            throw ValidationException::withMessages(['logo_upload' => 'Logo tidak dapat disimpan.']);
        }

        return $path;
    }
}
