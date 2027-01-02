<?php

use App\Http\Controllers\Admin\AccountController;
use App\Http\Controllers\Admin\ActivityLogController;
use App\Http\Controllers\Admin\AllianceCampaignController;
use App\Http\Controllers\Admin\DiscordCenterController;
use App\Http\Controllers\Admin\RosterImportController;
use App\Http\Controllers\Admin\ScrimBuilderController;
use App\Http\Controllers\Admin\ScrimMapPhotoController;
use App\Http\Controllers\Admin\ScrimMatchController;
use App\Http\Controllers\Admin\ScrimScheduleController;
use App\Http\Controllers\Admin\SettingsController;
use App\Http\Controllers\Admin\SiteContentController;
use App\Http\Controllers\Admin\StaffController;
use App\Http\Controllers\Admin\StaffProfileController;
use App\Http\Controllers\Admin\SystemController;
use App\Http\Controllers\CalendarController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\MediaGalleryController;
use App\Http\Controllers\Public\HomeController;
use App\Http\Controllers\Public\RecruitmentController;
use App\Http\Controllers\Public\RosterController;
use App\Http\Controllers\ScrimOverviewController;
use App\Http\Controllers\ScrimRsvpController;
use App\Http\Controllers\ViewAsController;
use App\Http\Middleware\EnsurePrivilegedAuthentication;
use App\Http\Middleware\EnsureRole;
use App\Models\PlayerProfile;
use App\Services\AllianceCampaigns;
use App\Services\RosterAvatar;
use App\Services\SponsorLogo;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;

Route::get('/', HomeController::class)->name('home');
Route::get('/recruitment', RecruitmentController::class)->name('recruitment.index');
Route::get('/roster', RosterController::class)->name('roster.index');
Route::inertia('/draft', 'Draft')->name('draft.index');

Route::get('/sponsor-logos/{file}', function (string $file) {
    $path = 'sponsor-logos/'.$file;
    abort_unless(Schema::hasTable('sponsors') && DB::table('sponsors')->where('logo_path', $path)->where('is_active', true)->exists(), 404);
    abort_unless(Storage::disk('local')->exists($path), 404);

    return Storage::disk('local')->response($path, null, ['Content-Type' => 'image/webp', 'Cache-Control' => 'no-store', 'X-Content-Type-Options' => 'nosniff']);
})->where('file', SponsorLogo::FILENAME)->name('sponsor.logo');

Route::get('/alliance-media/{campaign}', [AllianceCampaignController::class, 'publicMedia'])->whereNumber('campaign')->name('alliance.media');
Route::get('/alliance/featured', fn (AllianceCampaigns $campaigns) => response()
    ->json(['campaign' => $campaigns->publicSelection()])
    ->header('Cache-Control', 'no-store'))->name('alliance.featured');

Route::get('/roster-avatars/{file}', function (string $file) {
    $path = 'roster-avatars/'.$file;
    abort_unless(PlayerProfile::where('avatar_path', $path)->where('status', 'active')->where('publish_consent', true)->exists(), 404);
    abort_unless(Storage::disk('local')->exists($path), 404);

    return Storage::disk('local')->response($path, null, ['Content-Type' => 'image/webp', 'Cache-Control' => 'no-store']);
})->where('file', RosterAvatar::PUBLIC_FILENAME)->name('roster.avatar');

Route::middleware('auth')->group(function () {
    Route::get('dashboard', [DashboardController::class, 'index'])->name('dashboard');
    Route::get('battle-records', [DashboardController::class, 'battleRecords'])->name('battle-records.index');
    Route::get('battle-records/media', MediaGalleryController::class)->name('battle-records.media');
    Route::get('/scrims', [ScrimOverviewController::class, 'index'])->name('scrims.overview');
    Route::post('/scrims/{match}/rsvp', ScrimRsvpController::class)->middleware([EnsurePrivilegedAuthentication::class, 'throttle:30,1'])->whereNumber('match')->name('scrims.rsvp');
    Route::get('/calendar', [CalendarController::class, 'index'])->name('calendar.index');
});

Route::middleware('auth')->group(function () {
    Route::post('/view-as', [ViewAsController::class, 'store'])->middleware(EnsurePrivilegedAuthentication::class);
    Route::delete('/view-as', [ViewAsController::class, 'destroy']);

    Route::middleware([EnsureRole::class.':management,superadmin', EnsurePrivilegedAuthentication::class])->group(function () {
        require __DIR__.'/scrim_media.php';
        require __DIR__.'/scrim_results.php';
        require __DIR__.'/scrim_calendar.php';
    });

    foreach (['management' => 'management,superadmin', 'superadmin' => 'superadmin'] as $area => $roles) {
        Route::prefix($area)->name($area.'.')->middleware([EnsureRole::class.':'.$roles, EnsurePrivilegedAuthentication::class])->group(function () use ($area) {
            if ($area === 'management') {
                Route::get('/alliance/campaigns', [AllianceCampaignController::class, 'index'])->name('alliance.index');
                Route::post('/alliance/campaigns', [AllianceCampaignController::class, 'save'])->name('alliance.store');
                Route::patch('/alliance/campaigns/{id}', [AllianceCampaignController::class, 'save'])->whereNumber('id')->name('alliance.update');
                Route::post('/alliance/campaigns/{id}/{state}', [AllianceCampaignController::class, 'transition'])->whereNumber('id')->whereIn('state', ['published', 'paused', 'archived'])->name('alliance.transition');
                Route::post('/alliance/campaigns/{id}/feature', [AllianceCampaignController::class, 'selectFeatured'])->whereNumber('id')->name('alliance.feature');
                Route::post('/alliance/campaigns/preview', [AllianceCampaignController::class, 'preview'])->name('alliance.preview');
                Route::get('/alliance/campaigns/{campaign}/media', [AllianceCampaignController::class, 'previewMedia'])->whereNumber('campaign')->name('alliance.preview-media');
                Route::redirect('/', '/dashboard')->name('overview');
                Route::get('/calendar', [CalendarController::class, 'index'])->name('calendar.index');
                Route::post('/calendar', [CalendarController::class, 'store'])->middleware('throttle:30,1')->name('calendar.store');
                Route::patch('/calendar/{id}', [CalendarController::class, 'update'])->whereNumber('id')->middleware('throttle:30,1')->name('calendar.update');
                Route::get('/scrims/records', [ScrimOverviewController::class, 'legacy'])->name('scrims.records');
                Route::get('/scrims', [ScrimOverviewController::class, 'legacy'])->name('scrims.index');
                Route::get('/scrims/maps', [ScrimMapPhotoController::class, 'index'])->name('scrims.maps');
                Route::get('/scrims/maps/{map}/{photo}', [ScrimMapPhotoController::class, 'show'])->whereNumber('map')->whereUuid('photo')->name('scrims.maps.photo');
                Route::match(['post', 'delete'], '/scrims/maps/{map}', [ScrimMapPhotoController::class, 'update'])->whereNumber('map')->middleware('throttle:30,1')->name('scrims.maps.update');
                Route::get('/scrims/builder', [ScrimBuilderController::class, 'create'])->name('scrims.builder');
                Route::get('/scrims/{match}', [ScrimMatchController::class, 'show'])->whereNumber('match')->name('scrims.show');
                Route::get('/scrims/{match}/builder', [ScrimBuilderController::class, 'edit'])->whereNumber('match')->name('scrims.builder.edit');
                Route::post('/scrims', [ScrimBuilderController::class, 'store'])->middleware('throttle:30,1')->name('scrims.store');
                Route::put('/scrims/{match}', [ScrimBuilderController::class, 'update'])->whereNumber('match')->middleware('throttle:30,1')->name('scrims.update');
                Route::put('/scrims/{match}/schedule', [ScrimScheduleController::class, 'update'])->whereNumber('match')->middleware('throttle:30,1')->name('scrims.schedule');
                Route::post('/scrims/{match}/cancel', [ScrimScheduleController::class, 'cancel'])->whereNumber('match')->middleware('throttle:30,1')->name('scrims.cancel');
                Route::post('/scrims/{match}/decline', [ScrimMatchController::class, 'decline'])->whereNumber('match')->middleware('throttle:30,1')->name('scrims.decline');
                Route::post('/scrims/{match}/confirm', [ScrimMatchController::class, 'confirm'])->whereNumber('match')->middleware('throttle:30,1')->name('scrims.confirm');
                Route::post('/calendar/{id}/discord', [CalendarController::class, 'publishDiscord'])->whereNumber('id')->middleware('throttle:10,1')->name('calendar.discord');
                Route::post('/calendar/{id}/whatsapp', [CalendarController::class, 'publishWhatsapp'])->whereNumber('id')->middleware('throttle:5,1')->name('calendar.whatsapp');
                Route::get('/roster/import', [RosterImportController::class, 'index']);
                Route::post('/roster/import', [RosterImportController::class, 'store']);
                Route::get('/roster/import/template', [RosterImportController::class, 'template']);
                Route::post('/teams', [App\Http\Controllers\Admin\RosterController::class, 'team']);
                Route::patch('/teams/{team}', [App\Http\Controllers\Admin\RosterController::class, 'updateTeam']);
                Route::delete('/teams/{team}', [App\Http\Controllers\Admin\RosterController::class, 'destroyTeam']);
                Route::post('/teams/{team}/players', [App\Http\Controllers\Admin\RosterController::class, 'fillSlot']);
                Route::post('/players/{profile}', [App\Http\Controllers\Admin\RosterController::class, 'update']);
                Route::resource('players', App\Http\Controllers\Admin\RosterController::class)->only(['index', 'store', 'update', 'destroy'])->parameters(['players' => 'profile']);
                Route::resource('roster', App\Http\Controllers\Admin\RosterController::class)->only(['index', 'store', 'update', 'destroy'])->parameters(['roster' => 'profile']);
                Route::get('/staff', [StaffProfileController::class, 'index']);
                Route::match(['patch', 'post'], '/staff/{profile}', [StaffProfileController::class, 'update']);
                Route::get('/settings', [SettingsController::class, 'index']);
                Route::patch('/settings', [SettingsController::class, 'update']);
            } else {
                Route::redirect('/', '/dashboard')->name('overview');
                Route::resource('staff', StaffController::class)->only(['index', 'store', 'update'])->parameters(['staff' => 'account']);
                Route::patch('/accounts/{account}/profile', [StaffController::class, 'profile']);
                Route::post('/accounts/{account}/profile', [StaffController::class, 'profile']);
                Route::match(['patch', 'post'], '/official-staff/{profile}', [StaffController::class, 'officialProfile']);
                Route::get('/discord', DiscordCenterController::class)->name('discord.index');
                Route::get('/system', [SystemController::class, 'index']);
                Route::patch('/system/fonnte', [SystemController::class, 'updateFonnte']);
                Route::post('/system/fonnte/groups/refresh', [SystemController::class, 'refreshFonnteGroups'])->middleware('throttle:3,1');
                Route::patch('/system/{flag}', [SystemController::class, 'update']);
            }
            Route::get('/content', [SiteContentController::class, 'index'])->name('content.index');
            Route::post('/content/{section}/{id?}', [SiteContentController::class, 'save'])->whereNumber('id')->name('content.save');
            Route::resource('accounts', AccountController::class)->only(['index', 'store', 'update', 'destroy'])->parameters(['accounts' => 'account']);
            Route::get('/logs', [ActivityLogController::class, 'index'])->name('logs.index');
            Route::get('/logs/{log}', [ActivityLogController::class, 'show'])->whereNumber('log')->name('logs.show');
        });
    }
});

require __DIR__.'/settings.php';

require __DIR__.'/imp02.php';
require __DIR__.'/imp04.php';
require __DIR__.'/imp05.php';
require __DIR__.'/imp06.php';
