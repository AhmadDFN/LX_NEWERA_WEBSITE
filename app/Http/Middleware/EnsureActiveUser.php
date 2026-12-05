<?php

namespace App\Http\Middleware;

use App\Models\User;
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

        if ($request->routeIs('two-factor.login', 'two-factor.login.store') && $id = $request->session()->get('login.id')) {
            if (! User::find($id)?->mayAuthenticate()) {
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
        Auth::guard('web')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return $request->expectsJson() ? response()->json(['message' => 'Unauthenticated.'], 401) : redirect()->route('login');
    }
}
