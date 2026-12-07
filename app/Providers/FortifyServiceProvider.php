<?php

namespace App\Providers;

use App\Actions\Fortify\ResetUserPassword;
use App\Http\Middleware\EnsurePrivilegedAuthentication;
use App\Models\User;
use App\Services\CredentialSecurity;
use Illuminate\Auth\Events\Login;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password;
use Inertia\Inertia;
use Laravel\Fortify\Events\TwoFactorAuthenticationChallenged;
use Laravel\Fortify\Events\ValidTwoFactorAuthenticationCodeProvided;
use Laravel\Fortify\Features;
use Laravel\Fortify\Fortify;

class FortifyServiceProvider extends ServiceProvider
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
        Event::listen(TwoFactorAuthenticationChallenged::class, function (TwoFactorAuthenticationChallenged $event): void {
            request()->session()->put(CredentialSecurity::CHALLENGE_KEY, CredentialSecurity::fingerprint($event->user));
        });

        Event::listen(ValidTwoFactorAuthenticationCodeProvided::class, function (ValidTwoFactorAuthenticationCodeProvided $event): void {
            request()->attributes->set(
                EnsurePrivilegedAuthentication::SESSION_KEY,
                EnsurePrivilegedAuthentication::fingerprint($event->user),
            );
        });

        Event::listen(Login::class, function (Login $event): void {
            $request = request();
            if ($event->guard !== 'web' || ! $request->hasSession()) {
                return;
            }

            $key = EnsurePrivilegedAuthentication::SESSION_KEY;
            $request->session()->forget([$key, CredentialSecurity::CHALLENGE_KEY, 'view_as', 'auth.password_confirmed_at']);
            $request->session()->put(CredentialSecurity::SESSION_KEY, CredentialSecurity::fingerprint($event->user));
            if ($proof = $request->attributes->get($key)) {
                $request->session()->put($key, $proof);
            }
        });

        $this->configureActions();
        $this->configureViews();
        $this->configureRateLimiting();
    }

    /**
     * Configure Fortify actions.
     */
    private function configureActions(): void
    {
        Fortify::resetUserPasswordsUsing(ResetUserPassword::class);
        Fortify::confirmPasswordsUsing(fn (User $user, ?string $password): bool => $password !== null
            && Hash::check($password, $user->getAuthPassword()));
        Fortify::authenticateUsing(function (Request $request): ?User {
            $login = strtolower(trim((string) $request->input('login')));
            $column = str_contains($login, '@') ? 'email' : 'username';
            $user = User::query()->whereRaw("LOWER({$column}) = ?", [$login])->first();

            return $user && Hash::check($request->string('password')->value(), $user->password) && $user->mayAuthenticate()
                ? $user : null;
        });
    }

    /**
     * Configure Fortify views.
     */
    private function configureViews(): void
    {
        Fortify::loginView(fn (Request $request) => Inertia::render('auth/Login', [
            'canResetPassword' => Features::enabled(Features::resetPasswords()),
            'status' => $request->session()->get('status'),
        ]));

        Fortify::resetPasswordView(fn (Request $request) => Inertia::render('auth/ResetPassword', [
            'email' => $request->email,
            'token' => $request->route('token'),
            'passwordRules' => Password::defaults()->toPasswordRulesString(),
        ]));

        Fortify::requestPasswordResetLinkView(fn (Request $request) => Inertia::render('auth/ForgotPassword', [
            'status' => $request->session()->get('status'),
        ]));

        Fortify::verifyEmailView(fn (Request $request) => Inertia::render('auth/VerifyEmail', [
            'status' => $request->session()->get('status'),
        ]));

        Fortify::twoFactorChallengeView(fn () => Inertia::render('auth/TwoFactorChallenge'));

        Fortify::confirmPasswordView(fn () => Inertia::render('auth/ConfirmPassword'));
    }

    /**
     * Configure rate limiting.
     */
    private function configureRateLimiting(): void
    {
        RateLimiter::for('two-factor', function (Request $request) {
            return Limit::perMinute(5)->by($request->session()->get('login.id'));
        });

        RateLimiter::for('login', function (Request $request) {
            $throttleKey = Str::transliterate(Str::lower(trim((string) $request->input(Fortify::username()))).'|'.$request->ip());

            return Limit::perMinute(5)->by($throttleKey);
        });

        RateLimiter::for('passkeys', function (Request $request) {
            return Limit::perMinute(10)->by(
                ($request->input('credential.id') ?: $request->session()->getId()).'|'.$request->ip(),
            );
        });
    }
}
