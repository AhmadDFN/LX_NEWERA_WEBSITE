<?php

namespace App\Services;

final class DiscordPolicy
{
    public static function enabled(): bool
    {
        return config('services.discord.enabled') === true;
    }

    public static function publicationEnabled(): bool
    {
        return self::enabled() && config('services.discord.calendar_enabled') === true;
    }
}
