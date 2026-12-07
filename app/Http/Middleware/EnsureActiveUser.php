<?php

namespace App\Http\Middleware;

use App\Models\User;
use App\Services\CredentialSecurity;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class EnsureActiveUser
{
    public function handle(Request $request, Closure $next): Response
    {
        if ($request->user() && ! $request->user()->mayAuthenticate()) {
            return $this->signOut($request);
        }

        if ($request->user() && $request->session()->has(Auth::guard('web')->getName())
            && ! CredentialSecurity::matches($request->user(), $request->session()->get(CredentialSecurity::SESSION_KEY))) {
            return $this->signOut($request);
        }

        if ($request->routeIs('two-factor.login', 'two-factor.login.store') && $id = $request->session()->get('login.id')) {
            $challenged = User::find($id);
            if (! $challenged?->mayAuthenticate() || ! CredentialSecurity::matches($challenged, $request->session()->get(CredentialSecurity::CHALLENGE_KEY))) {
                return $this->signOut($request);
            }
        }

        $guest = $request->user() === null;
        $response = $next($request);

        // Also guard authentication mechanisms that do not use Fortify::authenticateUsing.
        return $guest && $request->user() && ! $request->user()->mayAuthenticate()
            ? $this->signOut($request)
            : $response;
    }

    private function signOut(Request $request): Response
    {
        Auth::guard('web')->logoutCurrentDevice();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return $request->expectsJson() ? response()->json(['message' => 'Unauthenticated.'], 401) : redirect()->route('login');
    }
}
