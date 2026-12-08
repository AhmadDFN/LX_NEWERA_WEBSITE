<?php

return [
    'enabled' => env('IZUNA_ENABLED', false),
    'application_id' => env('IZUNA_APPLICATION_ID'),
    'public_key' => env('IZUNA_PUBLIC_KEY'),
    'guild_id' => env('IZUNA_GUILD_ID'),
    'channel_id' => env('IZUNA_CHANNEL_ID'),
    'member_role_id' => env('IZUNA_MEMBER_ROLE_ID'),
    // Fail-closed allowlist of verified human role IDs (FAMS/Administrator/Compe).
    // Replaces the single member_role_id check; empty or malformed config denies all commands.
    'allowed_role_ids' => array_values(array_filter(
        array_map('trim', explode(',', (string) env('IZUNA_ALLOWED_ROLE_IDS', ''))),
        fn (string $id) => preg_match('/^[0-9]{17,20}$/D', $id) === 1,
    )),
];
