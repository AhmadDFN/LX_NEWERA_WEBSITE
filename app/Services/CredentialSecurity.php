<?php

namespace App\Services;

use App\Http\Middleware\EnsurePrivilegedAuthentication;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;

class CredentialSecurity
{
    public const SESSION_KEY = 'lx.credentials';

    public const CHALLENGE_KEY = 'lx.credentials.challenge';

    public static function fingerprint(User $user): string
    {
        return hash_hmac('sha256', serialize([
            $user->id, $user->password, $user->username, $user->email,
            $user->role->value, $user->is_active,
        ]), config('app.key'));
    }

    public static function matches(User $user, mixed $proof): bool
    {
        return is_string($proof) && hash_equals(self::fingerprint($user), $proof);
    }

    /** Caller owns the user lock and transaction. */
    public static function save(User $user): bool
    {
        $changed = $user->exists && $user->isDirty(['password', 'email', 'username', 'role', 'is_active']);
        $previousEmail = $user->getRawOriginal('email');

        if ($changed) {
            $user->setRememberToken(Str::random(60));
        }

        $user->save();

        if ($changed) {
            $broker = Password::broker(config('fortify.passwords'));
            foreach (array_unique(array_filter([$previousEmail, $user->email])) as $email) {
                $identity = clone $user;
                $identity->email = $email;
                $broker->deleteToken($identity);
            }

            if (config('session.driver') === 'database') {
                DB::connection(config('session.connection'))
                    ->table(config('session.table'))
                    ->where('user_id', $user->id)
                    ->delete();
            }
        }

        return $changed;
    }

    /** Keep only the freshly reauthenticated browser; require fresh privileged proof. */
    public static function refreshCurrent(Request $request, User $user): void
    {
        Auth::guard('web')->setUser($user);
        $request->session()->forget([
            EnsurePrivilegedAuthentication::SESSION_KEY, self::CHALLENGE_KEY,
            'auth.password_confirmed_at', 'view_as',
        ]);
        $request->session()->put(self::SESSION_KEY, self::fingerprint($user));
        $request->session()->regenerate(true);
    }
}
