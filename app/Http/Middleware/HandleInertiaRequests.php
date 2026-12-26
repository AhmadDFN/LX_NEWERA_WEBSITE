<?php

namespace App\Http\Middleware;

use App\Enums\UserRole;
use App\Models\Division;
use App\Services\DiscordDestinations;
use App\Services\GovernanceRules;
use App\Support\RolePreview;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Vite;
use Inertia\Middleware;

class HandleInertiaRequests extends Middleware
{
    /**
     * The root template that's loaded on the first page visit.
     *
     * @see https://inertiajs.com/server-side-setup#root-template
     *
     * @var string
     */
    protected $rootView = 'app';

    private const PRIVATE_FIELDS = ['account_uid', 'province', 'city', 'primary_role', 'secondary_roles', 'vehicle_specialties', 'is_ladies', 'pathway'];

    public function resolveValidationErrors(Request $request): object
    {
        $errors = parent::resolveValidationErrors($request);
        if (! (array) $errors || $request->routeIs('profile.edit') && RolePreview::current($request) === null) {
            return $errors;
        }
        if (RolePreview::current($request) !== null) {
            $this->removeFields($errors, ['name', 'username', 'email']);
        }
        if ($request->is('management/*', 'superadmin/*') && in_array(RolePreview::effective($request), [UserRole::Management, UserRole::Superadmin], true)) {
            return $errors;
        }

        return $this->removeFields($errors, self::PRIVATE_FIELDS);
    }

    private function removeFields(object $errors, array $fields): object
    {
        foreach ($errors as $key => $value) {
            if (array_intersect(preg_split('/[.\[\]]/', $key), $fields)) {
                unset($errors->{$key});
            } elseif (is_object($value)) {
                $this->removeFields($value, $fields);
            }
        }

        return $errors;
    }

    /**
     * Determines the current asset version.
     *
     * @see https://inertiajs.com/asset-versioning
     */
    public function version(Request $request): ?string
    {
        return Vite::manifestHash() ?? parent::version($request);
    }

    /**
     * Define the props that are shared by default.
     *
     * @see https://inertiajs.com/shared-data
     *
     * @return array<string, mixed>
     */
    public function share(Request $request): array
    {
        $user = $request->user();
        $preview = RolePreview::current($request);

        return [
            ...parent::share($request),
            'name' => config('app.name'),
            'auth' => [
                'user' => $preview ? ['id' => 0, 'name' => 'View As'] : $user?->only('id', 'name'),
                'viewAs' => $preview?->value,
                'effectiveRole' => RolePreview::effective($request)?->value,
            ],
            'sidebarOpen' => ! $request->hasCookie('sidebar_state') || $request->cookie('sidebar_state') === 'true',
            ...($user && $request->routeIs('dashboard', 'scrims.overview', 'battle-records.index')
                ? ['divisionQuotas' => fn () => $this->divisionQuotas()] : []),
        ];
    }

    /** @return list<array{slug: string, name: string, starter: int, substitute: int}> */
    private function divisionQuotas(): array
    {
        if (! Schema::hasTable('divisions')) {
            return [];
        }

        return Division::query()->whereIn('slug', DiscordDestinations::SLUGS)->orderBy('id')->get(['slug', 'name'])
            ->map(fn (Division $division): array => ['slug' => $division->slug, 'name' => $division->name]
                + collect(GovernanceRules::quota($division->slug))->only(['starter', 'substitute'])->all())->all();
    }
}
