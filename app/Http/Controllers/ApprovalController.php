<?php

namespace App\Http\Controllers;

use App\Enums\ApprovalType;
use App\Services\ApprovalQueue;
use App\Support\Uuid;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

class ApprovalController extends Controller
{
    public function index(Request $request, ApprovalQueue $queue): Response
    {
        Gate::authorize('approvals.viewAny');

        $user = $request->user();
        // An unknown type in an old link shows everything.
        $type = ApprovalType::tryFrom($request->string('type')->toString());
        $classId = Uuid::orFail($request->query('class'));

        $items = $queue->page($user, $type, $classId, $request->integer('page', 1), $request->url())->withQueryString();

        return Inertia::render('Approvals/Index', [
            'filters' => ['type' => $type, 'class' => $classId],
            'counts'  => $queue->counts($user),
            'classes' => $queue->classes($user, $type),
            'items'   => $items->items(),
            'links'   => $items->linkCollection(),
        ]);
    }
}
