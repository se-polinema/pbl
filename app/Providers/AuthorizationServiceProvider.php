<?php

namespace App\Providers;

use App\Models\ExpoFeedback;
use App\Models\PblBlock;
use App\Policies\AnalyticsPolicy;
use App\Policies\ApprovalQueuePolicy;
use App\Policies\AuditLogPolicy;
use App\Policies\BlockPolicy;
use App\Policies\ExpoPolicy;
use App\Policies\ReportPolicy;
use App\Policies\ReviewQueuePolicy;
use App\Policies\ShowcasePolicy;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;
use Spatie\Activitylog\Models\Activity;

/** Policies that auto-discovery cannot find: the rest follow the {Model}Policy name. */
class AuthorizationServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        Gate::policy(PblBlock::class, BlockPolicy::class);
        Gate::policy(ExpoFeedback::class, ExpoPolicy::class);
        Gate::policy(Activity::class, AuditLogPolicy::class);

        Gate::define('approvals.viewAny', [ApprovalQueuePolicy::class, 'viewAny']);
        Gate::define('review.viewAny', [ReviewQueuePolicy::class, 'viewAny']);
        Gate::define('report.block', [ReportPolicy::class, 'block']);
        Gate::define('report.grades', [ReportPolicy::class, 'grades']);
        Gate::define('report.logbook', [ReportPolicy::class, 'logbook']);
        Gate::define('analytics.block', [AnalyticsPolicy::class, 'block']);
        Gate::define('analytics.program', [AnalyticsPolicy::class, 'program']);
        Gate::define('analytics.department', [AnalyticsPolicy::class, 'department']);
        Gate::define('showcase.curate', [ShowcasePolicy::class, 'curate']);
        Gate::define('showcase.moderateAny', [ShowcasePolicy::class, 'moderateAny']);
        Gate::define('showcase.moderate', [ShowcasePolicy::class, 'moderate']);
    }
}
