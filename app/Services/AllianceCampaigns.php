<?php

namespace App\Services;

use App\Models\AllianceCampaign;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

class AllianceCampaigns
{
    public function eligibleCampaign(): ?AllianceCampaign
    {
        if (! Schema::hasColumns('alliance_campaigns', ['id', 'sponsor_id', 'title', 'media_kind', 'post_id', 'source_url', 'media_path', 'placement', 'publish_state', 'starts_at', 'ends_at'])
            || ! Schema::hasColumns('alliance_settings', ['id', 'featured_campaign_id'])
            || ! Schema::hasColumns('sponsors', ['id', 'name', 'is_active'])) {
            return null;
        }

        $now = now('UTC');

        return AllianceCampaign::query()
            ->join('sponsors', 'sponsors.id', '=', 'alliance_campaigns.sponsor_id')
            ->join('alliance_settings', 'alliance_settings.featured_campaign_id', '=', 'alliance_campaigns.id')
            ->where('alliance_settings.id', 1)
            ->where('sponsors.is_active', true)
            ->where('alliance_campaigns.publish_state', 'published')
            ->where('alliance_campaigns.placement', 'featured')
            ->where(fn ($query) => $query->whereNull('alliance_campaigns.starts_at')->orWhere('alliance_campaigns.starts_at', '<=', $now))
            ->where(fn ($query) => $query->whereNull('alliance_campaigns.ends_at')->orWhere('alliance_campaigns.ends_at', '>', $now))
            ->select('alliance_campaigns.*', 'sponsors.name as partner_name', 'alliance_settings.version as selection_version')
            ->first();
    }

    public function mediaRevision(AllianceCampaign $campaign): string
    {
        return hash('sha256', implode(':', [$campaign->id, $campaign->version, $campaign->selection_version]));
    }

    public function publicSelection(): ?array
    {
        $campaign = $this->eligibleCampaign();
        $hasMedia = $campaign?->media_path && Storage::disk('local')->exists($campaign->media_path);
        if (! $campaign || ($campaign->media_kind === 'image' && ! $hasMedia)) {
            return null;
        }

        return [
            'id' => (string) $campaign->id,
            'partnerName' => $campaign->partner_name,
            'title' => $campaign->title,
            'mediaKind' => $campaign->media_kind,
            'postId' => $campaign->post_id,
            'sourceUrl' => $campaign->source_url,
            'mediaUrl' => $hasMedia
                ? route('alliance.media', ['campaign' => $campaign->id, 'revision' => $this->mediaRevision($campaign)]) : null,
            'placement' => $campaign->placement,
            'endsAt' => $campaign->ends_at,
        ];
    }

    public function selectFeatured(int $campaignId, int $expectedVersion, int $expectedSettingsVersion, Request $request): void
    {
        DB::transaction(function () use ($campaignId, $expectedVersion, $expectedSettingsVersion, $request): void {
            DB::table('alliance_settings')->insertOrIgnore(['id' => 1, 'version' => 0, 'created_at' => now(), 'updated_at' => now()]);
            $settings = DB::table('alliance_settings')->where('id', 1)->lockForUpdate()->first();
            if ((int) $settings->version !== $expectedSettingsVersion) {
                throw ValidationException::withMessages(['selection' => 'Pilihan Featured sudah berubah. Periksa pilihan terbaru sebelum mencoba lagi.']);
            }
            $campaign = AllianceCampaign::query()->lockForUpdate()->findOrFail($campaignId);
            if ($campaign->version !== $expectedVersion) {
                throw ValidationException::withMessages(['selection' => 'Campaign sudah berubah. Periksa perubahan sebelum memilihnya.']);
            }
            $now = now('UTC');
            if ($campaign->placement !== 'featured' || $campaign->publish_state !== 'published'
                || ($campaign->ends_at && $campaign->ends_at->lessThanOrEqualTo($now))
                || ! $campaign->sponsor()->where('is_active', true)->exists()
                || ($campaign->media_kind === 'image' && (! $campaign->media_path || ! Storage::disk('local')->exists($campaign->media_path)))) {
                throw ValidationException::withMessages(['selection' => 'Campaign ini tidak dapat dipilih sebagai Featured. Periksa status, partner, jadwal dan media.']);
            }

            $before = ['featured_campaign_id' => $settings->featured_campaign_id ? (int) $settings->featured_campaign_id : null];
            DB::table('alliance_settings')->where('id', 1)->update(['featured_campaign_id' => $campaign->id, 'version' => $settings->version + 1, 'updated_at' => now()]);
            ActivityLogger::record($request, 'alliance', 'featured.select', 'Alliance featured campaign changed', 'alliance_campaign', $campaign->id, $before, ['featured_campaign_id' => $campaign->id]);
        });
    }
}
