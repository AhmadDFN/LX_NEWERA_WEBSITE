<?php

namespace App\Http\Middleware;

use App\Http\Controllers\ViewAsController;
use App\Support\RolePreview;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureViewAsReadOnly
{
    public function handle(Request $request, Closure $next): Response
    {
        if (RolePreview::current($request) !== null) {
            // Fortify can verify email or clear an unfinished 2FA setup on GET.
            $read = $request->isMethodSafe() && ! $request->routeIs('verification.verify', 'security.edit');
            $exit = $request->isMethod('DELETE') && $request->route()->getActionName() === ViewAsController::class.'@destroy';
            $logout = $request->isMethod('POST') && $request->routeIs('logout');

            abort_unless($read || $exit || $logout, 403, 'Keluar dari pratinjau untuk membuat perubahan.');
        }

        return $next($request);
    }
}
