<?php

namespace App\Http\Controllers\Admin;

use App\Models\AllianceCampaign;
use App\Services\ActivityLogger;
use App\Services\AllianceCampaigns;
use App\Services\AllianceMedia;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;

class AllianceCampaignController
{
    public function index()
    {
        abort_unless(Schema::hasTable('alliance_campaigns') && Schema::hasTable('alliance_settings'), 503, 'Jalankan migrasi Alliance terlebih dahulu.');
        $campaigns = AllianceCampaign::query()->with('sponsor:id,name,is_active')->orderByDesc('updated_at')->get()
            ->map(fn (AllianceCampaign $campaign) => $this->managementRow($campaign));
        $settings = DB::table('alliance_settings')->find(1);

        return Inertia::render('admin/AllianceCampaigns', [
            'campaigns' => $campaigns,
            'partners' => DB::table('sponsors')->orderBy('name')->get(['id', 'name', 'is_active']),
            'featuredCampaignId' => $settings?->featured_campaign_id === null ? null : (int) $settings->featured_campaign_id,
            'settingsVersion' => (int) ($settings->version ?? 0),
            'previewUrl' => route('management.alliance.preview'),
        ]);
    }

    public function save(Request $request, AllianceMedia $media, ?int $id = null)
    {
        $allowed = ['sponsor_id', 'title', 'media_kind', 'source_url', 'placement', 'priority', 'starts_at', 'ends_at', 'version', 'media_upload'];
        if ($id && $request->isMethod('PATCH')) {
            $allowed[] = '_method';
        }
        abort_if(array_diff(array_keys($request->all()), $allowed) !== [], 403);
        $data = $request->validate([
            'sponsor_id' => ['required', 'integer', Rule::exists('sponsors', 'id')],
            'title' => ['required', 'string', 'max:160'],
            'media_kind' => ['required', Rule::in(['tiktok', 'image'])],
            'source_url' => ['nullable', 'string', 'max:2048'],
            'placement' => ['required', Rule::in(['featured'])],
            'priority' => ['required', 'integer', 'min:1', 'max:100'],
            'starts_at' => ['nullable', 'date_format:Y-m-d\TH:i'],
            'ends_at' => ['nullable', 'date_format:Y-m-d\TH:i'],
            'version' => [$id ? 'required' : 'prohibited', 'integer', 'min:1'],
            'media_upload' => ['nullable', 'file', 'mimetypes:image/jpeg,image/png,image/webp,image/gif', 'max:5120'],
        ]);

        $postId = null;
        if ($data['media_kind'] === 'tiktok') {
            $postId = $this->tiktokPostId($data['source_url'] ?? '');
            if (! $postId) {
                throw ValidationException::withMessages(['source_url' => 'Gunakan URL post TikTok HTTPS dengan format /@akun/video/ID.']);
            }
            $segments = explode('/', trim((string) parse_url($data['source_url'], PHP_URL_PATH), '/'));
            $data['source_url'] = 'https://www.tiktok.com/'.rawurldecode($segments[0]).'/video/'.$postId;
        } else {
            $data['source_url'] = null;
            if (! $id && ! $request->hasFile('media_upload')) {
                throw ValidationException::withMessages(['media_upload' => 'Campaign gambar memerlukan media yang disetujui.']);
            }
        }
        $data['post_id'] = $postId;
        $data['starts_at'] = $this->toUtc($data['starts_at'] ?? null);
        $data['ends_at'] = $this->toUtc($data['ends_at'] ?? null);
        if ($data['starts_at'] && $data['ends_at'] && $data['ends_at']->lessThanOrEqualTo($data['starts_at'])) {
            throw ValidationException::withMessages(['ends_at' => 'Tanggal akhir harus setelah tanggal mulai.']);
        }
        $freshPath = $request->hasFile('media_upload') ? $media->store($request->file('media_upload')) : null;

        $oldPath = null;
        try {
            DB::transaction(function () use ($request, $id, $data, $freshPath, &$oldPath): void {
                $campaign = $id ? AllianceCampaign::query()->lockForUpdate()->findOrFail($id) : new AllianceCampaign;
                if ($campaign->publish_state === 'archived') {
                    throw ValidationException::withMessages(['campaign' => 'Campaign yang diarsipkan tidak dapat diedit.']);
                }
                if ($id && $campaign->version !== (int) $data['version']) {
                    throw ValidationException::withMessages(['version' => 'Campaign telah berubah. Muat ulang sebelum menyimpan.']);
                }
                $before = $id ? $this->auditFields($campaign) : [];
                $oldPath = $campaign->media_path;
                $fields = collect($data)->except(['version', 'media_upload'])->all();
                if ($freshPath) {
                    $fields['media_path'] = $freshPath;
                } elseif (! $id) {
                    $fields['media_path'] = null;
                }
                $fields['version'] = $id ? $campaign->version + 1 : 1;
                $campaign->fill($fields)->save();
                if ($campaign->publish_state === 'published') {
                    $this->assertPublishable($campaign);
                }
                ActivityLogger::record($request, 'alliance', $id ? 'campaign.update' : 'campaign.create', 'Alliance campaign saved', 'alliance_campaign', $campaign->id, $before, $this->auditFields($campaign->fresh()));
            });
        } catch (\Throwable $exception) {
            if ($freshPath) {
                Storage::disk('local')->delete($freshPath);
            }
            throw $exception;
        }
        if ($oldPath && $oldPath !== $freshPath && ! AllianceCampaign::where('media_path', $oldPath)->exists()) {
            Storage::disk('local')->delete($oldPath);
        }

        return back();
    }

    public function transition(Request $request, int $id, string $state)
    {
        abort_unless(in_array($state, ['published', 'paused', 'archived'], true), 404);
        abort_if(array_diff(array_keys($request->all()), ['version']) !== [], 403);
        $data = $request->validate(['version' => ['required', 'integer', 'min:1']]);
        DB::transaction(function () use ($request, $id, $state, $data): void {
            $campaign = AllianceCampaign::query()->lockForUpdate()->findOrFail($id);
            if ($campaign->version !== (int) $data['version']) {
                throw ValidationException::withMessages(['version' => 'Campaign telah berubah. Muat ulang sebelum melanjutkan.']);
            }
            $allowed = match ($campaign->publish_state) {
                'draft', 'paused' => ['published', 'archived'],
                'published' => ['paused', 'archived'],
                default => [],
            };
            if (! in_array($state, $allowed, true)) {
                throw ValidationException::withMessages(['state' => 'Perubahan status ini tidak tersedia untuk campaign tersebut.']);
            }
            if ($state === 'published') {
                $this->assertPublishable($campaign);
            }
            $before = $this->auditFields($campaign);
            $campaign->forceFill(['publish_state' => $state, 'version' => $campaign->version + 1])->save();
            ActivityLogger::record($request, 'alliance', 'campaign.'.$state, 'Alliance campaign '.$state, 'alliance_campaign', $id, $before, $this->auditFields($campaign->fresh()));
        });

        return back();
    }

    public function selectFeatured(Request $request, AllianceCampaigns $campaigns, int $id)
    {
        abort_if(array_diff(array_keys($request->all()), ['version', 'settings_version']) !== [], 403);
        $data = $request->validate([
            'version' => ['required', 'integer', 'min:1'],
            'settings_version' => ['required', 'integer', 'min:0'],
        ]);
        $campaigns->selectFeatured($id, (int) $data['version'], (int) $data['settings_version'], $request);

        return back();
    }

    public function preview(Request $request)
    {
        $data = $request->validate(['campaign_id' => ['required', 'integer', Rule::exists('alliance_campaigns', 'id')]]);
        $campaign = AllianceCampaign::with('sponsor:id,name,is_active')->findOrFail($data['campaign_id']);

        return Inertia::render('admin/AllianceCampaignPreview', ['campaign' => $this->managementRow($campaign, true)]);
    }

    public function previewMedia(int $campaign)
    {
        abort_unless(Schema::hasTable('alliance_campaigns'), 404);

        return $this->imageResponse(AllianceCampaign::findOrFail($campaign));
    }

    public function publicMedia(Request $request, int $campaign, AllianceCampaigns $campaigns)
    {
        $record = $campaigns->eligibleCampaign();
        $revision = $request->query('revision');
        abort_unless($record && (int) $record->id === $campaign && is_string($revision)
            && hash_equals($campaigns->mediaRevision($record), $revision), 404);

        return $this->imageResponse($record);
    }

    private function imageResponse(AllianceCampaign $campaign)
    {
        $stream = $campaign->media_path ? Storage::disk('local')->readStream($campaign->media_path) : null;
        abort_unless(is_resource($stream), 404);

        return response()->stream(function () use ($stream): void {
            try {
                fpassthru($stream);
            } finally {
                fclose($stream);
            }
        }, 200, ['Content-Type' => 'image/webp', 'Cache-Control' => 'private, no-store', 'X-Content-Type-Options' => 'nosniff']);
    }

    private function assertPublishable(AllianceCampaign $campaign): void
    {
        if (! $campaign->sponsor()->where('is_active', true)->exists()) {
            throw ValidationException::withMessages(['sponsor_id' => 'Partner harus aktif sebelum campaign dipublikasikan.']);
        }
        if ($campaign->media_kind === 'tiktok' && ! $this->tiktokPostId($campaign->source_url ?? '')) {
            throw ValidationException::withMessages(['source_url' => 'URL post TikTok tidak valid.']);
        }
        if ($campaign->media_kind === 'image' && (! $campaign->media_path || ! Storage::disk('local')->exists($campaign->media_path))) {
            throw ValidationException::withMessages(['media_upload' => 'Campaign gambar memerlukan file media yang tersedia.']);
        }
    }

    private function tiktokPostId(string $url): ?string
    {
        $parts = parse_url($url);
        if (! is_array($parts) || ($parts['scheme'] ?? null) !== 'https' || ! in_array(strtolower($parts['host'] ?? ''), ['tiktok.com', 'www.tiktok.com'], true)
            || isset($parts['user']) || isset($parts['pass']) || isset($parts['port']) || ! preg_match('~^/@[A-Za-z0-9._-]+/video/([0-9]{1,32})$~D', $parts['path'] ?? '', $match)) {
            return null;
        }

        return $match[1];
    }

    private function toUtc(?string $value): ?CarbonImmutable
    {
        return $value ? CarbonImmutable::createFromFormat('!Y-m-d\TH:i', $value, 'Asia/Jakarta')->utc() : null;
    }

    private function auditFields(AllianceCampaign $campaign): array
    {
        return $campaign->only(['sponsor_id', 'title', 'media_kind', 'source_url', 'post_id', 'media_path', 'placement', 'priority', 'publish_state', 'starts_at', 'ends_at', 'version']);
    }

    private function managementRow(AllianceCampaign $campaign, bool $preview = false): array
    {
        $current = now('UTC');
        $lifecycle = match (true) {
            $campaign->publish_state !== 'published' => $campaign->publish_state,
            ! $campaign->sponsor?->is_active => 'partner-inactive',
            $campaign->ends_at?->lessThanOrEqualTo($current) => 'expired',
            $campaign->starts_at?->greaterThan($current) => 'scheduled',
            default => 'active',
        };

        $row = [
            ...$this->auditFields($campaign),
            'id' => (int) $campaign->id,
            'partnerName' => $campaign->sponsor?->name,
            'partnerActive' => (bool) $campaign->sponsor?->is_active,
            'lifecycle' => $lifecycle,
            'managementMediaUrl' => $campaign->media_path ? route('management.alliance.preview-media', ['campaign' => $campaign, 'v' => $campaign->version]) : null,
            'publicEligible' => $lifecycle === 'active',
            'canSelectFeatured' => $campaign->publish_state === 'published' && $campaign->placement === 'featured'
                && $campaign->sponsor?->is_active && (! $campaign->ends_at || $campaign->ends_at->greaterThan($current)),
            'preview' => $preview,
        ];
        $row['starts_at'] = $campaign->starts_at?->setTimezone('Asia/Jakarta')->format('Y-m-d\TH:i');
        $row['ends_at'] = $campaign->ends_at?->setTimezone('Asia/Jakarta')->format('Y-m-d\TH:i');

        return $row;
    }
}
