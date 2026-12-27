<?php

use App\Models\CalendarEvent;
use App\Models\Division;
use App\Models\ScrimMatch;
use App\Models\ScrimMedia;
use App\Models\User;
use App\Services\ScrimResults;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Testing\TestResponse;
use Inertia\Testing\AssertableInertia as Assert;

uses(RefreshDatabase::class);

beforeEach(function () {
    config(['lx.enforce_privileged_authentication' => false]);
    Storage::fake('local');
    $this->manager = User::factory()->create(['role' => 'management']);
    $this->member = User::factory()->create(['role' => 'user']);
    $this->ids = fn (User $user, string $query = '') => collect($this->actingAs($user)->get('/battle-records/media'.$query)
        ->assertOk()->inertiaProps('items.data'))->pluck('id')->sort()->values()->all();
});

function galleryMatch(string $status = 'COMPLETED', string $slug = 'warfare', string $opponent = 'Lawan', bool $scheduled = true): ScrimMatch
{
    $division = Division::where('slug', $slug)->sole();
    $event = $scheduled ? CalendarEvent::create(['title' => 'Scrim', 'category' => 'scrim', 'division_id' => $division->id, 'starts_at' => now()->subDay(), 'ends_at' => now(), 'status' => $status === 'COMPLETED' ? 'completed' : 'confirmed']) : null;

    return ScrimMatch::create(['calendar_event_id' => $event?->id, 'division_id' => $division->id, 'status' => $status, 'opponent' => $opponent, 'series_kind' => 'fixed', 'series_count' => 1]);
}

function galleryMedia(ScrimMatch $match, string $visibility = 'PRIVATE', bool $approved = false, string $kind = 'vod'): ScrimMedia
{
    $media = new ScrimMedia(['scrim_match_id' => $match->id, 'kind' => $kind, 'vod_url' => $kind === 'vod' ? 'https://youtu.be/abcdefghijk' : null, 'uploaded_by' => test()->manager->id]);
    $media->forceFill(['visibility' => $visibility, 'approved_at' => $approved ? now() : null])->save();

    return $media;
}

function uploadImage(ScrimMatch $match, int $width = 1920, int $height = 1080): TestResponse
{
    return test()->actingAs(test()->manager)->postJson("/management/scrims/{$match->id}/media", ['file' => UploadedFile::fake()->image('a.png', $width, $height)]);
}

it('shows members exactly what each match lists for them', function () {
    $matches = collect(ScrimMatch::STATUSES)->flatMap(fn ($status) => [galleryMatch($status), galleryMatch($status, scheduled: false)]);
    // The calendar names another team, so members do not see this match.
    $moved = galleryMatch();
    $moved->calendarEvent->update(['team_id' => $moved->division->teams()->create(['name' => 'Lain'])->id]);
    $other = galleryMatch();
    $other->calendarEvent->update(['category' => 'meeting']);
    $matches = $matches->push($moved, $other);
    foreach ($matches as $match) {
        foreach (['PRIVATE', 'MEMBER_VISIBLE', 'ARCHIVED'] as $visibility) {
            galleryMedia($match, $visibility);
            galleryMedia($match, $visibility, true);
        }
    }
    $listed = $matches->flatMap(function ($match) {
        $response = $this->actingAs($this->member)->getJson("/scrims/{$match->id}/media");

        return $response->isOk() ? array_column($response->json('data'), 'id') : [];
    })->sort()->values()->all();
    expect($listed)->toHaveCount(3)->and(($this->ids)($this->member))->toBe($listed);
});

it('gives managers the review queue', function () {
    $warfare = galleryMatch('BID', scheduled: false);
    $operation = galleryMatch('COMPLETED', 'operation');
    $wait = galleryMedia($warfare);
    $seen = galleryMedia($operation, 'MEMBER_VISIBLE', true);
    $also = galleryMedia($operation);
    $gone = galleryMedia($operation, 'ARCHIVED');
    expect(($this->ids)($this->manager))->toBe([$wait->id, $seen->id, $also->id])
        ->and(($this->ids)($this->manager, '?state=review'))->toBe([$wait->id, $also->id])
        ->and(($this->ids)($this->manager, '?state=visible'))->toBe([$seen->id])
        ->and(($this->ids)($this->manager, '?state=archived'))->toBe([$gone->id]);
    foreach (['/battle-records', '/battle-records/media'] as $path) {
        $this->get($path)->assertInertia(fn (Assert $page) => $page->where('reviewCount', 2)->where('canManage', true));
        $this->get($path.'?division=operation')->assertInertia(fn (Assert $page) => $page->where('reviewCount', 1));
    }
});

it('ignores the state filter for members', function () {
    $match = galleryMatch();
    galleryMedia($match);
    $seen = galleryMedia($match, 'MEMBER_VISIBLE', true);
    expect(($this->ids)($this->member, '?state=review'))->toBe([$seen->id]);
    $check = fn (Assert $page) => $page->where('reviewCount', null)->where('canManage', false)->has('items.data', 1)
        ->where('items.data.0.visibility', null)->where('items.data.0.id', $seen->id);
    $this->get('/battle-records/media?state=review')->assertInertia($check);
    $this->get('/battle-records')->assertInertia(fn (Assert $page) => $page->where('reviewCount', null));
    $this->actingAs($this->manager)->withSession(['view_as' => 'user'])->get('/battle-records/media?state=review')->assertInertia($check);
});

it('filters by division, kind and match, twenty four per page', function () {
    $warfare = galleryMatch();
    $operation = galleryMatch('CONFIRMED', 'operation', 'Tim Lain');
    foreach (range(1, 25) as $i) {
        galleryMedia($warfare, 'MEMBER_VISIBLE', true);
    }
    $shot = galleryMedia($operation, 'MEMBER_VISIBLE', true, 'screenshot');
    expect(($this->ids)($this->member))->toHaveCount(24)
        ->and(($this->ids)($this->member, '?page=2'))->toHaveCount(2)
        ->and(($this->ids)($this->member, '?division=operation'))->toBe([$shot->id])
        ->and(($this->ids)($this->member, '?kind=screenshot'))->toBe([$shot->id])
        ->and(($this->ids)($this->member, '?match='.$operation->id))->toBe([$shot->id]);
    $this->get('/battle-records/media?match='.$operation->id)->assertInertia(fn (Assert $page) => $page
        ->where('match', ['id' => $operation->id, 'opponent' => 'Tim Lain'])->has('divisionQuotas', 3)->where('items.data.0.division', 'operation'));
    $hidden = galleryMatch('BID', opponent: 'Rahasia', scheduled: false);
    $this->get('/battle-records/media?match='.$hidden->id)->assertDontSee('Rahasia')->assertInertia(fn (Assert $page) => $page->where('match', null)->has('items.data', 0));
});

it('shows the result only once it is final', function () {
    $match = galleryMatch('CONFIRMED');
    galleryMedia($match, 'MEMBER_VISIBLE', true);
    $result = fn () => $this->actingAs($this->member)->get('/battle-records/media')->inertiaProps('items.data.0.result');
    app(ScrimResults::class)->save($match, 1, [['game_number' => 1, 'winner' => 'lx']], $this->manager->id);
    expect($result())->toBeNull();
    app(ScrimResults::class)->finalize($match, 2, $this->manager->id);
    $record = $this->get('/battle-records')->inertiaProps('records.0');
    expect($result())->toBe(['result' => 'win', 'score_for' => 1, 'score_against' => 0, 'points' => null])
        ->and($result())->toBe(collect($record)->only('result', 'score_for', 'score_against', 'points')->sortKeysUsing(
            fn ($a, $b) => array_search($a, ['result', 'score_for', 'score_against', 'points']) <=> array_search($b, ['result', 'score_for', 'score_against', 'points']))->all());
});

it('offers managers the matches that accept media', function () {
    foreach (['BID', 'COMPLETED', 'CANCELLED', 'DECLINED'] as $status) {
        galleryMatch($status, opponent: "Lawan $status");
    }
    $partial = function (User $user, string $query = '') {
        $version = $this->flushHeaders()->actingAs($user)->get('/battle-records/media')->inertiaPage()['version'];
        $found = $this->withHeaders(['X-Inertia' => 'true', 'X-Inertia-Version' => $version, 'X-Inertia-Partial-Component' => 'BattleRecords/Media', 'X-Inertia-Partial-Data' => 'matches'])
            ->get('/battle-records/media'.$query)->json('props.matches');
        $this->flushHeaders();

        return array_column($found ?? [], 'opponent');
    };
    expect($partial($this->manager))->toBe(['Lawan COMPLETED', 'Lawan BID'])
        ->and($partial($this->manager, '?opponent=bid'))->toBe(['Lawan BID'])
        ->and($partial($this->member))->toBe([]);
    $this->actingAs($this->manager)->get('/battle-records/media')->assertInertia(fn (Assert $page) => $page->missing('matches'));
});

it('serves a small preview with the same access as the file', function () {
    $match = galleryMatch();
    $id = uploadImage($match)->assertCreated()->json('data.id');
    $manage = "/management/scrims/{$match->id}/media/$id";
    $member = "/scrims/{$match->id}/media/$id/preview";
    $response = $this->get("$manage/preview")->assertOk()->assertHeader('Content-Type', 'image/webp')->assertHeader('X-Content-Type-Options', 'nosniff');
    expect($response->headers->get('Cache-Control'))->toContain('no-store')->toContain('private');
    [$width, $height] = getimagesizefromstring($response->getContent());
    expect([$width, $height])->toBe([960, 540]);
    $this->assertDatabaseMissing('activity_logs', ['action' => 'scrim.media.download']);

    $this->actingAs($this->member)->get("$manage/preview")->assertForbidden();
    $this->get($member)->assertNotFound();
    $this->actingAs($this->manager)->patchJson("$manage/visibility", ['visibility' => 'MEMBER_VISIBLE'])->assertOk()->assertJsonPath('data.preview_url', "$manage/preview");
    $this->actingAs($this->member)->get($member)->assertOk();
    expect($this->get('/battle-records/media')->inertiaProps('items.data.0.preview_url'))->toBe($member);
    $this->actingAs($this->manager)->patchJson("$manage/visibility", ['visibility' => 'PRIVATE'])->assertOk();
    $this->actingAs($this->member)->get($member)->assertNotFound();

    $vod = galleryMedia($match, 'MEMBER_VISIBLE', true);
    $this->get("/scrims/{$match->id}/media/{$vod->id}/preview")->assertNotFound();
    $this->actingAs($this->manager)->get('/management/scrims/'.galleryMatch()->id."/media/$id/preview")->assertNotFound();
});

it('makes the preview once', function () {
    $match = galleryMatch();
    $big = uploadImage($match)->json('data.preview_url');
    $first = $this->get($big)->assertOk()->getContent();
    $files = Storage::disk('local')->allFiles();
    expect($files)->toHaveCount(2)->and($this->get($big)->getContent())->toBe($first)
        ->and(Storage::disk('local')->allFiles())->toBe($files);
    $small = uploadImage($match, 640, 360)->json('data.preview_url');
    $this->get($small)->assertOk();
    expect(Storage::disk('local')->allFiles())->toHaveCount(3);
});

it('refuses uploads for closed matches', function (string $status) {
    $match = galleryMatch($status);
    $old = galleryMedia($match);
    uploadImage($match)->assertUnprocessable()->assertJsonStructure(['errors' => ['match']]);
    $this->postJson("/management/scrims/{$match->id}/media", ['vod_url' => 'https://youtu.be/abcdefghijk'])->assertUnprocessable();
    expect(Storage::disk('local')->allFiles())->toBeEmpty()->and(ScrimMedia::count())->toBe(1);
    $this->getJson("/management/scrims/{$match->id}/media")->assertOk()->assertJsonCount(1, 'data');
    $this->patchJson("/management/scrims/{$match->id}/media/{$old->id}/visibility", ['visibility' => 'ARCHIVED'])->assertOk();
})->with(['CANCELLED', 'DECLINED']);

it('names the game of a media and lists the recorded games', function () {
    $match = galleryMatch('CONFIRMED');
    app(ScrimResults::class)->save($match, 1, [['game_number' => 1, 'winner' => 'lx']], $this->manager->id);
    $game = $match->games()->sole();
    $this->actingAs($this->manager)->postJson("/management/scrims/{$match->id}/media", ['vod_url' => 'https://youtu.be/abcdefghijk', 'game_id' => $game->id])
        ->assertCreated()->assertJsonPath('data.game_number', 1);
    $this->get("/management/scrims/{$match->id}")->assertInertia(fn (Assert $page) => $page->where('match.games', [['id' => $game->id, 'number' => 1]]));
    $this->get('/battle-records/media')->assertInertia(fn (Assert $page) => $page->where('items.data.0.game_number', 1));
});
