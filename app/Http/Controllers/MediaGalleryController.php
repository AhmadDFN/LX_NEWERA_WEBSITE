<?php

namespace App\Http\Controllers;

use App\Http\Middleware\EnsurePrivilegedAuthentication;
use App\Models\ScrimMatch;
use App\Services\ScrimMediaGallery;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\Response as HttpResponse;

class MediaGalleryController
{
    public function __invoke(Request $request, ScrimMediaGallery $gallery): Response|HttpResponse
    {
        if ($step = EnsurePrivilegedAuthentication::missingStep($request)) {
            return Inertia::render('SecurityRequired', ['step' => $step])->toResponse($request)->setStatusCode(403);
        }
        Gate::authorize('viewAny', ScrimMatch::class);
        abort_unless(ScrimMediaGallery::ready(), 503);

        $manager = Gate::allows('create', ScrimMatch::class);
        $filters = $request->validate([
            'division' => 'nullable|in:warfare,operation,detonation',
            'kind' => 'nullable|in:screenshot,evidence,vod',
            'match' => 'nullable|integer|min:1',
            'page' => 'nullable|integer|min:1|max:1000000',
        ] + ($manager ? ['state' => 'nullable|in:review,visible,archived'] : []));
        unset($filters['page']);
        $filters = array_filter($filters);
        $match = isset($filters['match']) ? (int) $filters['match'] : null;

        return Inertia::render('BattleRecords/Media', [
            'items' => fn () => $gallery->paginate(['match' => $match] + $filters, $manager),
            'filters' => (object) $filters,
            'match' => fn () => $match ? $gallery->match($match, $manager) : null,
            'reviewCount' => fn () => $manager ? $gallery->reviewCount($filters['division'] ?? null) : null,
            'canManage' => $manager,
            'matches' => Inertia::optional(fn () => $manager ? $gallery->matches(mb_substr(trim((string) $request->string('opponent')), 0, 100)) : []),
        ]);
    }
}
