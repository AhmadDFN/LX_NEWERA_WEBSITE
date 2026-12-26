<?php

namespace App\Services;

use App\Models\SiteSetting;
use Closure;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Validator;

final class Recruitment
{
    public static function urlRules(): array
    {
        return ['bail', 'string', 'max:2048', 'url:http,https', static function (string $attribute, string $value, Closure $fail): void {
            if (parse_url($value, PHP_URL_USER) !== null) {
                $fail('Gunakan URL formulir tanpa kredensial.');
            }
        }];
    }

    public static function publicUrl(): ?string
    {
        if (! Schema::hasColumns('site_settings', ['id', 'recruitment_open', 'recruitment_url'])) {
            return null;
        }

        $url = SiteSetting::query()->whereKey(1)->where('recruitment_open', true)->value('recruitment_url');

        return filled($url) && Validator::make(['url' => $url], ['url' => self::urlRules()])->passes() ? $url : null;
    }
}
