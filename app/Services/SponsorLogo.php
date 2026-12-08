<?php

namespace App\Services;

use Illuminate\Http\UploadedFile;
use Illuminate\Validation\ValidationException;

/** Stores uploaded sponsor logos under public/images/sponsors with a random name. */
class SponsorLogo
{
    public function store(UploadedFile $file): string
    {
        $info = @getimagesize($file->getRealPath());
        if (! $info || ! in_array($info[2], [IMAGETYPE_JPEG, IMAGETYPE_PNG, IMAGETYPE_WEBP, IMAGETYPE_GIF], true)) {
            throw ValidationException::withMessages(['logo_upload' => 'Gunakan file gambar JPEG, PNG, WebP, atau GIF.']);
        }
        if ($file->getSize() > 2_000_000) {
            throw ValidationException::withMessages(['logo_upload' => 'Ukuran logo maksimum 2 MB.']);
        }
        $name = 'sponsors/'.bin2hex(random_bytes(12)).'.png';
        $file->storePubliclyAs('images', $name);

        return $name;
    }
}
