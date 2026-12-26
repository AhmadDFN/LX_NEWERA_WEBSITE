<?php

namespace App\Providers;

use App\Models\ScrimMatch;
use App\Policies\ScrimMatchPolicy;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Vite;
use Illuminate\Support\ServiceProvider;
use Illuminate\Validation\Rules\Password;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        $this->configureDefaults();
        Gate::policy(ScrimMatch::class, ScrimMatchPolicy::class);

        $releaseOnly = app()->isLocal() && ! Vite::isRunningHot()
            && ! is_file(public_path('build/manifest.json'))
            && is_file(public_path('lx-build/manifest.json'));
        if (($releaseOnly || ! app()->environment(['local', 'testing'])) && is_file(public_path('lx-build/release.json'))) {
            Vite::useBuildDirectory('lx-build')->useHotFile(public_path('lx-build/.hot'));
        }
    }

    /**
     * Configure default behaviors for production-ready applications.
     */
    protected function configureDefaults(): void
    {
        Date::use(CarbonImmutable::class);

        DB::prohibitDestructiveCommands(
            app()->isProduction(),
        );

        Password::defaults(fn (): ?Password => app()->isProduction()
            ? Password::min(12)
                ->mixedCase()
                ->letters()
                ->numbers()
                ->symbols()
                ->uncompromised()
            : null,
        );
    }
}
