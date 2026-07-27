<?php

namespace App\Http\Middleware;

use App\Services\TermContext;
use Illuminate\Http\Request;
use Inertia\Middleware;
use Tighten\Ziggy\Ziggy;

class HandleInertiaRequests extends Middleware
{
    /**
     * The root template that is loaded on the first page visit.
     *
     * @var string
     */
    protected $rootView = 'app';

    /**
     * Determine the current asset version.
     */
    public function version(Request $request): ?string
    {
        return parent::version($request);
    }

    /**
     * Define the props that are shared by default.
     *
     * @return array<string, mixed>
     */
    public function share(Request $request): array
    {
        return [
            ...parent::share($request),
            'auth' => [
                'user'        => $request->user(),
                'roles'       => $request->user()?->getRoleNames() ?? [],
                'unreadCount' => $request->user()?->unreadNotifications()->count() ?? 0,
            ],
            // ── Academic term selector ────────────────────────────────────────
            // Shared on every authenticated (and guest) page load so the
            // SemesterSelector and any page can read page.props.terms /
            // page.props.activeTermId without an extra API call.
            'terms' => fn () => app(TermContext::class)->all()->map(fn ($t) => [
                'id'        => $t->id,
                'name'      => $t->name,
                'code'      => $t->code,
                'is_active' => $t->is_active,
            ]),
            'activeTermId' => fn () => app(TermContext::class)->currentId(),
            'ziggy' => fn () => [
                ...(new Ziggy)->toArray(),
                'location' => $request->url(),
            ],
        ];
    }
}
