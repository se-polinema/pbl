<?php

namespace App\Http\Middleware;

use App\Models\AcademicTerm;
use App\Models\ClassGroup;
use App\Models\User;
use App\Support\Access\ZiggyGroups;
use App\Http\Resources\User\SelfUserResource;
use App\Models\Setting;
use App\Services\ApprovalQueue;
use App\Services\ReviewQueue;
use App\Services\TermContext;
use App\Support\Access\ClosedTerms;
use Illuminate\Http\Request;
use Inertia\Middleware;
use Spatie\Activitylog\Models\Activity;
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
                'user'        => $request->user() ? (new SelfUserResource($request->user()))->resolve() : null,
                'roles'       => $request->user()?->getRoleNames() ?? [],
                // Menu visibility; the pages enforce the same policies.
                'can'         => fn () => $request->user() ? [
                    'moderateShowcase' => $request->user()->can('showcase.moderateAny'),
                    'viewAuditLog'     => $request->user()->can('viewAny', Activity::class),
                    'manageSettings'   => $request->user()->can('viewAny', Setting::class),
                    'manageStaff'      => $request->user()->can('viewAny', User::class),
                    'manageTerms'      => $request->user()->can('viewAny', AcademicTerm::class),
                    'manageClasses'    => $request->user()->can('viewAny', ClassGroup::class),
                    'review'           => $request->user()->can('review.viewAny'),
                    'approvals'        => $request->user()->can('approvals.viewAny'),
                    'ownTeam'          => $request->user()->isStudent(),
                ] : [],
                'unreadCount' => $request->user()?->unreadNotifications()->count() ?? 0,
                // The Review queue's menu badge; null for those who have no queue.
                'reviewCount' => fn () => $request->user()?->isLecturer()
                    ? app(ReviewQueue::class)->counts($request->user())['total']
                    : null,
                // The Approvals list's menu badge; null for those who coordinate nothing.
                'approvalCount' => fn () => $request->user()?->can('approvals.viewAny')
                    ? app(ApprovalQueue::class)->counts($request->user())['total']
                    : null,
            ],
            // ── Academic term selector ────────────────────────────────────────
            // Shared on every authenticated (and guest) page load so the
            // SemesterSelector and any page can read page.props.terms /
            // page.props.activeTermId without an extra API call.
            'terms' => fn () => app(TermContext::class)->all()->map(fn ($t) => [
                'id'        => $t->id,
                'label'     => $t->label,
                'is_active' => $t->is_active,
            ]),
            'activeTermId' => fn () => app(TermContext::class)->currentId(),
            // The name of the term this page is about, when that one is closed.
            'closedTerm' => fn () => $request->user() ? $this->closedTerm($request) : null,
            'flash' => fn () => [
                'success'  => $request->session()->get('success'),
                'rejected' => $request->session()->get('rejected'),
            ],
            'ziggy' => fn () => [
                ...(new Ziggy(ZiggyGroups::for($request->user())))->toArray(),
                'location' => $request->url(),
            ],
        ];
    }

    /**
     * A page of a record is about that record's term; any other page is about
     * the term selected in the header.
     */
    private function closedTerm(Request $request): ?string
    {
        $closed = app(ClosedTerms::class);

        if ($closed->ids() === []) {
            return null;
        }

        $ofPage = collect($request->route()?->parameters() ?? [])
            ->map(fn (mixed $parameter) => $closed->termOf($parameter))
            ->filter();
        $id = $ofPage->isEmpty()
            ? app(TermContext::class)->currentId()
            : $ofPage->first(fn (string $termId) => $closed->has($termId));

        return $closed->has($id) ? app(TermContext::class)->all()->firstWhere('id', $id)?->label : null;
    }
}
