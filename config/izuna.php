<?php

return [
    'enabled' => env('IZUNA_ENABLED', false),
    'application_id' => env('IZUNA_APPLICATION_ID'),
    'public_key' => env('IZUNA_PUBLIC_KEY'),
    'guild_id' => env('IZUNA_GUILD_ID'),
    'channel_id' => env('IZUNA_CHANNEL_ID'),
    'member_role_id' => env('IZUNA_MEMBER_ROLE_ID'),
    // Raw, fail-closed allowlist of human role IDs (FAMS/Administrator/Compe).
    // Malformed and duplicate entries are PRESERVED so the runtime validator can reject the
    // whole list; an empty value still yields an invalid (denied) list. Never falls back to
    // the legacy single member_role_id check, and the bot role must never be configured here.
    'allowed_role_ids' => array_values(array_map('trim', explode(',', (string) env('IZUNA_ALLOWED_ROLE_IDS', '')))),
];
