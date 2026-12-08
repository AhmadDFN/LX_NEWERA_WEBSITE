<?php

namespace App\Services;

use App\Models\CalendarEvent;

/**
 * Shared, validated Discord destination resolver for calendar publication.
 *
 * Every lookup fails closed: an unconfigured, malformed, duplicate or ambiguous
 * mapping yields null so callers never publish to a guessed destination and
 * never fall back to the general channel for scrim events.
 */
class DiscordDestinations
{
    public const SLUGS = ['detonation', 'warfare', 'operation'];

    private const WEBHOOK_PATTERN = '~^https://discord\.com/api/(?:v10/)?webhooks/([0-9]{17,20})/([A-Za-z0-9_-]{20,200})$~D';

    /**
     * Resolved publication destination for an event, or null when unroutable.
     * Scrim events require a supported division; there is no general-channel fallback.
     */
    public function forEvent(CalendarEvent $event): ?array
    {
        if (! config('services.discord.calendar_enabled')) {
            return null;
        }
        if ($event->category === 'scrim') {
            $slug = $event->division?->slug;

            return is_string($slug) ? $this->scrim($slug) : null;
        }

        return $this->calendar();
    }

    /** True when at least one publication destination is valid. */
    public function any(): bool
    {
        return $this->calendar() !== null || $this->scrims() !== [];
    }

    public function scrim(string $slug): ?array
    {
        return $this->scrims()[$slug] ?? null;
    }

    public function calendar(): ?array
    {
        return $this->validated()[0];
    }

    /** Division slug owning a scrim channel, for interaction routing. */
    public function slugForChannel(string $channelId): ?string
    {
        foreach ($this->scrims() as $slug => $destination) {
            if ($destination['channel_id'] === $channelId) {
                return $slug;
            }
        }

        return null;
    }

    /**
     * @return array{0: ?array<string, string>, 1: array<string, array<string, string>>}
     */
    private function validated(): array
    {
        // Master switch for all Discord publication; commands must not read bindings while disabled.
        if (! config('services.discord.calendar_enabled')) {
            return [null, []];
        }

        // Channel uniqueness is checked on DECLARED values, before invalid webhooks are
        // filtered out: a half-configured duplicate must still be rejected as ambiguous.
        $declared = [];
        foreach (self::SLUGS as $slug) {
            $declared[] = config("services.discord.scrims.$slug.channel_id");
        }
        $declared[] = config('services.discord.calendar_channel_id');
        $declared = array_values(array_filter($declared, fn ($c) => is_string($c) && $c !== ''));
        if (count($declared) !== count(array_unique($declared))) {
            return [null, []];
        }

        $calendar = $this->parse(config('services.discord.calendar_webhook'), config('services.discord.calendar_channel_id'));
        $scrims = [];
        foreach (self::SLUGS as $slug) {
            $destination = $this->parse(
                config("services.discord.scrims.$slug.webhook"),
                config("services.discord.scrims.$slug.channel_id"),
            );
            if ($destination) {
                $scrims[$slug] = $destination;
            }
        }

        // Duplicate or overlapping mappings are ambiguous: fail closed for every destination.
        $channels = array_filter([$calendar['channel_id'] ?? null, ...array_column($scrims, 'channel_id')]);
        $webhooks = array_filter([$calendar['webhook_id'] ?? null, ...array_column($scrims, 'webhook_id')]);
        if (count($channels) !== count(array_unique($channels)) || count($webhooks) !== count(array_unique($webhooks))) {
            return [null, []];
        }

        // A scrim channel must never be the general command channel; that would
        // expose aggregated scrim data where /help lives.
        $general = config('izuna.channel_id');
        foreach ($scrims as $destination) {
            if ($general && $destination['channel_id'] === $general) {
                return [null, []];
            }
        }

        return [$calendar, $scrims];
    }

    private function scrims(): array
    {
        return $this->validated()[1];
    }

    private function parse(mixed $url, mixed $channel): ?array
    {
        if (! is_string($url) || ! is_string($channel)
            || ! preg_match(self::WEBHOOK_PATTERN, $url, $matches)
            || ! preg_match('/^[0-9]{17,20}$/D', $channel)) {
            return null;
        }

        return ['url' => $url, 'webhook_id' => $matches[1], 'channel_id' => $channel];
    }
}
