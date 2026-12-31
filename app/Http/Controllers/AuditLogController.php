<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Support\Like;
use App\Http\Resources\User\MemberUserResource;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Spatie\Activitylog\Models\Activity;

class AuditLogController extends Controller
{
    public function index(Request $request)
    {
        Gate::authorize('viewAny', Activity::class);

        $request->validate(['causer_id' => ['nullable', 'uuid']]);

        $query = Activity::with('causer', 'subject')
            ->latest();

        if ($request->filled('causer_id')) {
            $query->where('causer_id', $request->causer_id);
        }

        if ($request->filled('subject_type')) {
            Like::contains($query, 'subject_type', (string) $request->string('subject_type'));
        }

        if ($request->filled('date_from')) {
            $query->whereDate('created_at', '>=', $request->date_from);
        }

        if ($request->filled('date_to')) {
            $query->whereDate('created_at', '<=', $request->date_to);
        }

        $logs = $query->paginate(50)->withQueryString();

        // Accounts appear as resources, like everywhere else (SEC-16).
        foreach ($logs as $log) {
            foreach (['causer', 'subject'] as $relation) {
                if ($log->{$relation} instanceof User) {
                    $log->setRelation($relation, collect((new MemberUserResource($log->{$relation}))->resolve()));
                }
            }
        }

        return Inertia::render('AuditLog/Index', [
            'logs'    => $logs,
            'filters' => $request->only(['causer_id', 'subject_type', 'date_from', 'date_to']),
        ]);
    }
}
