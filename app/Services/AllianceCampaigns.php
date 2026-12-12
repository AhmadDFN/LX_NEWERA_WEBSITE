<?php

namespace App\Services;

use App\Models\AllianceCampaign;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;

class AllianceCampaigns
{
    public function publicSelection(): ?array
    {
        if (! Schema::hasColumns('alliance_campaigns', ['id', 'sponsor_id', 'title', 'media_kind', 'post_id', 'source_url', 'media_path', 'placement', 'publish_state', 'starts_at', 'ends_at'])
            || ! Schema::hasColumns('alliance_settings', ['id', 'featured_campaign_id'])
            || ! Schema::hasColumns('sponsors', ['id', 'name', 'is_active'])) {
            return null;
        }

        $campaign = AllianceCampaign::query()
            ->join('sponsors', 'sponsors.id', '=', 'alliance_campaigns.sponsor_id')
            ->join('alliance_settings', 'alliance_settings.featured_campaign_id', '=', 'alliance_campaigns.id')
            ->where('alliance_settings.id', 1)
            ->where('sponsors.is_active', true)
            ->where('alliance_campaigns.publish_state', 'published')
            ->where(fn ($query) => $query->whereNull('alliance_campaigns.starts_at')->orWhere('alliance_campaigns.starts_at', '<=', now('UTC')))
            ->where(fn ($query) => $query->whereNull('alliance_campaigns.ends_at')->orWhere('alliance_campaigns.ends_at', '>', now('UTC')))
            ->select('alliance_campaigns.*', 'sponsors.name as partner_name')
            ->first();

        if (! $campaign) {
            return null;
        }

        return [
            'id' => (string) $campaign->id,
            'partnerName' => $campaign->partner_name,
            'title' => $campaign->title,
            'mediaKind' => $campaign->media_kind,
            'postId' => $campaign->post_id,
            'sourceUrl' => $campaign->source_url,
            'mediaUrl' => $campaign->media_path && Storage::disk('local')->exists($campaign->media_path)
                ? route('alliance.media', ['campaign' => $campaign->id]) : null,
            'placement' => $campaign->placement,
            'endsAt' => $campaign->ends_at,
        ];
    }

    public function selectFeatured(int $campaignId, int $expectedVersion, Request $request): void
    {
        DB::transaction(function () use ($campaignId, $expectedVersion, $request): void {
            $campaign = AllianceCampaign::query()->lockForUpdate()->findOrFail($campaignId);
            abort_if($campaign->version !== $expectedVersion, 409, 'Campaign was changed. Reload before selecting it.');
            abort_if($campaign->placement !== 'featured' || $campaign->publish_state !== 'published', 422, 'Only published featured campaigns can be selected.');
            $now = now('UTC');
            abort_if($campaign->ends_at && $campaign->ends_at->lessThanOrEqualTo($now), 422, 'Expired campaigns cannot be selected.');
            abort_if(! $campaign->sponsor()->where('is_active', true)->exists(), 422, 'Activate the partner before selecting this campaign.');

            DB::table('alliance_settings')->insertOrIgnore(['id' => 1, 'version' => 1, 'created_at' => now(), 'updated_at' => now()]);
            $settings = DB::table('alliance_settings')->where('id', 1)->lockForUpdate()->first();
            $before = ['featured_campaign_id' => $settings->featured_campaign_id ? (int) $settings->featured_campaign_id : null];
            DB::table('alliance_settings')->where('id', 1)->update(['featured_campaign_id' => $campaign->id, 'version' => $settings->version + 1, 'updated_at' => now()]);
            ActivityLogger::record($request, 'alliance', 'featured.select', 'Alliance featured campaign changed', 'alliance_campaign', $campaign->id, $before, ['featured_campaign_id' => $campaign->id]);
        });
    }
}
