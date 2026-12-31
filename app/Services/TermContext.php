<?php

namespace App\Services;

use App\Models\AcademicTerm;
use App\Support\Uuid;

/**
 * Per-request term resolver.
 *
 * Bound as `scoped` in AppServiceProvider so resolution (including the
 * session read) is memoised for the duration of each request. All
 * controllers that need the active term should resolve this via
 * `app(TermContext::class)` rather than calling `session()` directly.
 */
class TermContext
{
    private bool $resolved = false;
    private ?AcademicTerm $term = null;
    private ?\Illuminate\Database\Eloquent\Collection $all = null;

    /**
     * Resolve the term the current user is viewing.
     *
     * Priority:
     *   1. Explicitly selected via session (semester switcher).
     *   2. The single term that has is_active = true.
     *   3. null → controllers apply no term filter (show all).
     *
     * We deliberately do NOT fall back to "the newest term" when no active
     * term exists; that would cause test factories (which create terms with
     * is_active = false) to accidentally scope list queries and break
     * pagination tests.
     */
    public function current(): ?AcademicTerm
    {
        if (! $this->resolved) {
            $this->resolved = true;

            if ($id = Uuid::orNull(session('active_term_id'))) {
                $this->term = AcademicTerm::find($id);
            }

            if (! $this->term) {
                $this->term = AcademicTerm::where('is_active', true)
                    ->latest('start_date')
                    ->first();
            }
        }

        return $this->term;
    }

    public function currentId(): ?string
    {
        return $this->current()?->id;
    }

    /**
     * All terms, newest first (used by the semester selector dropdown).
     */
    public function all(): \Illuminate\Database\Eloquent\Collection
    {
        return $this->all ??= AcademicTerm::orderByDesc('start_date')->get();
    }
}
