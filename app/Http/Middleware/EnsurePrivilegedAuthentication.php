<?php

namespace App\Http\Middleware;

use App\Enums\UserRole;
use App\Models\User;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsurePrivilegedAuthentication
{
    public const SESSION_KEY = 'lx.privileged_authentication';

    public static function fingerprint(User $user): string
    {
        return hash_hmac('sha256', serialize([
            $user->id, $user->password, $user->two_factor_secret, $user->two_factor_confirmed_at?->getTimestamp(),
        ]), config('app.key'));
    }

    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if (! config('lx.enforce_privileged_authentication') || $user->role === UserRole::User) {
            return $next($request);
        }

        abort_unless($user->hasVerifiedEmail(), 403, 'Verify your email address in profile settings to continue.');
        abort_unless($user->hasEnabledTwoFactorAuthentication() && $user->two_factor_confirmed_at, 403,
            'Set up two-factor authentication in security settings to continue.');
        $proof = $request->session()->get(self::SESSION_KEY);
        abort_unless(is_string($proof) && hash_equals(self::fingerprint($user), $proof), 403,
            'Sign out and sign in with your password and two-factor code to continue.');

        return $next($request);
    }
}
