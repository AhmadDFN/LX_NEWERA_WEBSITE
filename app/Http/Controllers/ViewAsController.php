<?php

namespace App\Http\Controllers;

use App\Enums\UserRole;
use App\Services\ActivityLogger;
use App\Support\RolePreview;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class ViewAsController extends Controller
{
    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate(['role' => ['required', Rule::enum(UserRole::class)]]);
        $target = UserRole::from($data['role']);
        abort_unless($target->level() < RolePreview::effective($request)->level(), 403);
        ActivityLogger::record($request, 'access', 'view_as.start', 'Mulai pratinjau role', null, null, ['role' => RolePreview::current($request)?->value], ['role' => $target->value]);
        $request->session()->put('view_as', $target->value);

        return redirect($target->destination());
    }

    public function destroy(Request $request): RedirectResponse
    {
        if ($preview = RolePreview::current($request)) {
            ActivityLogger::record($request, 'access', 'view_as.exit', 'Keluar dari pratinjau role', null, null, ['role' => $preview->value], ['role' => null]);
        }
        $request->session()->forget('view_as');

        return redirect($request->user()->role->destination());
    }
}
