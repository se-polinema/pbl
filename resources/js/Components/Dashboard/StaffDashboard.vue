<script setup>
/* The dashboard of lecturers, program coordinators, kaprodi and kajur. */
import { computed } from 'vue';
import { Link, usePage } from '@inertiajs/vue3';
import RecentNotifications from '@/Components/Dashboard/RecentNotifications.vue';
import SummaryStrip from '@/Components/Dashboard/SummaryStrip.vue';
import OversightOverview from '@/Components/OversightOverview.vue';
import { EmptyState, PageHeader, Panel, Progress } from '@/Components/ui';
import { APPROVAL_TYPES } from '@/lib/approvals';

const props = defineProps({
    roleLabel: { type: String, required: true },
    recentNotifications: { type: Array, default: () => [] },
    approver: { type: Object, default: null },
    staff: { type: Object, default: null },
    oversight: { type: Object, default: null },
});

const page = usePage();
const subtitle = computed(() => [page.props.auth?.user?.name, props.roleLabel].filter(Boolean).join(', '));

// A lecturer's rows open the Review queue already filtered, a coordinator's the
// Approvals list. Without a review queue only gates wait besides those, and they
// are decided from the blocks.
const queued = (type, otherwise) => (page.props.auth?.can?.review ? route('review.index', { type }) : otherwise);

const queues = computed(() => {
    const a = props.approver ?? {};

    return [
        { label: 'Logbooks to verify', count: a.logbooksToVerify, href: queued('logbooks', route('teams.index')), urgent: a.logbooksToVerify > 5 },
        { label: 'Milestone gates to approve', count: a.gatesToApprove, href: queued('gates', route('blocks.index')), urgent: true },
        { label: 'Deliverables to review', count: a.deliverablesUnderReview, href: queued('deliverables', route('teams.index')) },
        ...APPROVAL_TYPES.map((type) => ({ label: type.row, count: a.approvals?.[type.key], href: route('approvals.index', { type: type.key }) })),
    ].filter((queue) => queue.count > 0);
});

// What the pending figure counts: the menu badge the viewer works from.
const pendingNote = computed(() => {
    if (page.props.auth?.can?.review) return 'in your review queue';

    return page.props.auth?.can?.approvals ? 'in your Approvals list' : 'waiting for you';
});

const totals = computed(() => [
    { label: 'Pending actions', value: props.approver?.pendingActions ?? 0, note: pendingNote.value },
    { label: 'Blocks', value: props.approver?.blocksCount ?? 0, note: 'coordinated or taught', href: route('blocks.index') },
    { label: 'Teams', value: props.approver?.teamsCount ?? 0, note: page.props.auth?.can?.review ? 'in your classes' : 'in your blocks', href: route('teams.index') },
    { label: 'Mentored projects', value: props.approver?.mentoredProjectsCount ?? 0, note: 'as mentor', href: route('projects.index') },
]);

const attainment = computed(() => {
    const summary = props.staff?.blockSummary;
    if (!summary) return null;

    return [
        ['Average CPL score', summary.avg_cpl_score],
        ['Average CPMK score', summary.avg_cpmk_score],
    ].filter(([, score]) => score != null);
});

</script>

<template>
    <div class="space-y-4 px-4 py-4 lg:px-6 lg:py-6">
        <PageHeader title="Dashboard" :description="subtitle" />

        <SummaryStrip :totals="totals" />

        <div class="grid items-start gap-4 lg:grid-cols-2">
            <Panel title="Needs your action" padding="none">
                <ul v-if="queues.length" class="divide-y divide-border">
                    <li v-for="queue in queues" :key="queue.label">
                        <Link :href="queue.href" class="focus-ring flex min-h-9 items-center justify-between gap-3 px-4 text-sm text-text hover:bg-accent-subtle focus-visible:-outline-offset-2 touch:min-h-11">
                            <span>{{ queue.label }}</span>
                            <span :class="['min-w-8 rounded-sm px-1.5 text-center font-bold tabular-nums', queue.urgent ? 'bg-warning-subtle text-warning-text' : '']">
                                {{ queue.count }}<span v-if="queue.urgent" class="sr-only"> urgent</span>
                            </span>
                        </Link>
                    </li>
                </ul>
                <EmptyState v-else title="Nothing is waiting for you" />
            </Panel>

            <Panel title="Upcoming consultations" padding="none">
                <ul v-if="approver?.upcomingConsultations?.length" class="divide-y divide-border">
                    <li v-for="item in approver.upcomingConsultations" :key="item.id" class="flex min-h-9 items-center justify-between gap-3 px-4 text-sm">
                        <span class="min-w-0 truncate text-text">{{ item.topic }}</span>
                        <span class="shrink-0 tabular-nums text-muted">{{ item.scheduled_at }}</span>
                    </li>
                </ul>
                <EmptyState v-else title="No upcoming consultations" />
            </Panel>
        </div>

        <OversightOverview v-if="oversight" :oversight="oversight" />

        <Panel v-if="attainment" title="Block attainment">
            <div v-if="attainment.length" class="grid gap-4 sm:grid-cols-2">
                <Progress v-for="[label, score] in attainment" :key="label" :label="label" :value="Math.round(score)" :value-text="`${Math.round(score)}%`" />
            </div>
            <p v-else class="text-sm text-muted">No scores recorded yet.</p>
        </Panel>

        <RecentNotifications :notifications="recentNotifications" />
    </div>
</template>
