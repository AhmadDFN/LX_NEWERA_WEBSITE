<?php

namespace App\Http\Controllers\Admin;

use App\Services\CalendarProjectionEngine;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class ScrimMatchController
{
    public function decline(Request $request, int $match, CalendarProjectionEngine $engine): RedirectResponse
    {
        $engine->decline($request, $match);

        return back();
    }

    public function confirm(Request $request, int $match, CalendarProjectionEngine $engine): RedirectResponse
    {
        $engine->confirm($request, $match);

        return back();
    }
}
