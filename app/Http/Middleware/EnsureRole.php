<?php

namespace App\Http\Middleware;

use App\Support\RolePreview;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureRole
{
    public function handle(Request $request, Closure $next, string ...$roles): Response
    {
        abort_unless(in_array(RolePreview::effective($request)?->value, $roles, true), 403);

        return $next($request);
    }
}
