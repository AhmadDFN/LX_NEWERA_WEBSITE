<?php

namespace App\Http\Controllers\Admin;

use App\Services\CalendarProjectionEngine;
use App\Services\ScrimTiming;
use Illuminate\Http\Request;

class ScrimScheduleController
{
    public function update(Request $request, int $match, CalendarProjectionEngine $engine)
    {
        $scheduled = $engine->schedule($request, $match);

        return $request->expectsJson()
            ? response()->json(['match_id' => $scheduled->id, 'calendar_event_id' => $scheduled->calendar_event_id, 'version' => $scheduled->version])
            : back();
    }

    public function startGame(Request $request, int $match, CalendarProjectionEngine $engine)
    {
        $scheduled = $engine->overrideStart($request, $match);

        return $request->expectsJson()
            ? response()->json(['match_id' => $scheduled->id, 'version' => $scheduled->version, 'start_game_at' => ScrimTiming::start($scheduled)->toISOString(), 'start_game_overridden' => $scheduled->start_game_override_at !== null])
            : back();
    }

    public function extend(Request $request, int $match, CalendarProjectionEngine $engine)
    {
        $scheduled = $engine->extendDeadline($request, $match);

        return $request->expectsJson()
            ? response()->json(['match_id' => $scheduled->id, 'version' => $scheduled->version, 'deadline' => ScrimTiming::deadline($scheduled)->toISOString()])
            : back();
    }

    public function cancel(Request $request, int $match, CalendarProjectionEngine $engine)
    {
        $cancelled = $engine->cancel($request, $match);

        return $request->expectsJson()
            ? response()->json(['match_id' => $cancelled->id, 'calendar_event_id' => $cancelled->calendar_event_id, 'version' => $cancelled->version])
            : (str_contains(url()->previous(), '/management/scrims/') ? redirect()->route('scrims.overview') : back());
    }
}
