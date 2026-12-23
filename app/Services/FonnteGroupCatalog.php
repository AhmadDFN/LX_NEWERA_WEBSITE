<?php

namespace App\Services;

use App\Models\FonnteConfig;
use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Validation\ValidationException;
use Throwable;

class FonnteGroupCatalog
{
    public const FETCH_ENDPOINT = 'https://api.fonnte.com/fetch-group';

    public const LIST_ENDPOINT = 'https://api.fonnte.com/get-whatsapp-group';

    public function refresh(): int
    {
        try {
            $token = app(FonnteConfig::class)->getDecryptedValue('token');
        } catch (DecryptException) {
            throw ValidationException::withMessages([
                'fonnte' => 'Token Fonnte tidak dapat dibaca. Perbarui token dari System sebelum memperbarui daftar grup.',
            ]);
        }

        if (! $token) {
            throw ValidationException::withMessages([
                'fonnte' => 'Token Fonnte belum dikonfigurasi.',
            ]);
        }

        try {
            $headers = ['Authorization' => $token];
            $fetched = Http::asForm()->withHeaders($headers)
                ->connectTimeout(5)->timeout(12)->withoutRedirecting()
                ->post(self::FETCH_ENDPOINT);
            if (! $fetched->successful() || $fetched->json('status') !== true) {
                throw new \RuntimeException('Fonnte group refresh failed.');
            }

            $listed = Http::asForm()->withHeaders($headers)
                ->connectTimeout(5)->timeout(12)->withoutRedirecting()
                ->post(self::LIST_ENDPOINT);
            if (! $listed->successful() || $listed->json('status') !== true) {
                throw new \RuntimeException('Fonnte group list failed.');
            }
        } catch (Throwable $exception) {
            if ($exception instanceof ValidationException) {
                throw $exception;
            }

            throw ValidationException::withMessages([
                'fonnte' => 'Daftar grup Fonnte tidak dapat diperbarui. Konfigurasi lama dipertahankan.',
            ]);
        }

        $groups = [];
        foreach ((array) $listed->json('data') as $group) {
            $id = trim((string) ($group['id'] ?? ''));
            $name = trim((string) ($group['name'] ?? ''));
            if (! preg_match('/^[0-9]+(?:-[0-9]+)?@g[.]us$/', $id) || $name === '') {
                continue;
            }
            $groups[$id] = ['id' => $id, 'name' => $name];
        }
        $groups = array_values($groups);

        if ($groups === []) {
            throw ValidationException::withMessages([
                'fonnte' => 'Fonnte tidak mengembalikan grup yang valid. Konfigurasi lama dipertahankan.',
            ]);
        }

        DB::transaction(function () use ($groups): void {
            FonnteConfig::query()->updateOrCreate(
                ['key' => 'groups'],
                ['value' => json_encode($groups, JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR), 'description' => 'Official Fonnte WhatsApp group catalogue'],
            );
            FonnteConfig::query()->updateOrCreate(
                ['key' => 'groups_refreshed_at'],
                ['value' => now()->toIso8601String(), 'description' => 'Last successful Fonnte group catalogue refresh'],
            );
        });

        return count($groups);
    }
}
