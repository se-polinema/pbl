<script setup>
/* The dashboard of program coordinator, kaprodi and kajur. */
import { computed } from 'vue';
import { Link, usePage } from '@inertiajs/vue3';
import OversightOverview from '@/Components/OversightOverview.vue';
import { EmptyState, PageHeader, Panel, Progress } from '@/Components/ui';

const props = defineProps({
    roleLabel: { type: String, required: true },
    recentNotifications: { type: Array, default: () => [] },
    approver: { type: Object, default: null },
    staff: { type: Object, default: null },
    oversight: { type: Object, default: null },
});

const page = usePage();
const subtitle = computed(() => [page.props.auth?.user?.name, props.roleLabel].filter(Boolean).join(', '));

const queues = computed(() => {
    const a = props.approver ?? {};

    return [
        { label: 'Logbooks to verify', count: a.logbooksToVerify, href: route('teams.index'), urgent: a.logbooksToVerify > 5 },
        { label: 'Milestone gates to approve', count: a.gatesToApprove, href: route('blocks.index'), urgent: true },
        { label: 'Deliverables under review', count: a.deliverablesUnderReview, href: route('teams.index') },
        { label: 'Proposals to review', count: a.proposalsToReview, href: route('projects.index') },
    ].filter((queue) => queue.count > 0);
});

const totals = computed(() => [
    { label: 'Pending actions', value: queues.value.reduce((sum, q) => sum + q.count, 0), note: 'across all queues' },
    { label: 'Blocks', value: props.approver?.blocksCount ?? 0, note: 'coordinated or taught' },
    { label: 'Teams', value: props.approver?.teamsCount ?? 0, note: 'in your blocks' },
    { label: 'Mentored projects', value: props.approver?.mentoredProjectsCount ?? 0, note: 'as mentor' },
]);

const attainment = computed(() => {
    const summary = props.staff?.blockSummary;
    if (!summary) return null;

    return [
        ['Average CPL score', summary.avg_cpl_score],
        ['Average CPMK score', summary.avg_cpmk_score],
    ].filter(([, score]) => score != null);
});

const link = 'focus-ring rounded text-accent underline-offset-2 hover:underline';
</script>

<template>
    <div class="space-y-4 px-4 py-4 lg:px-6 lg:py-6">
        <PageHeader title="Dashboard" :description="subtitle" />

        <dl class="grid grid-cols-2 gap-px overflow-hidden rounded-md border border-border bg-border lg:grid-cols-4">
            <div v-for="total in totals" :key="total.label" class="bg-surface px-4 py-2">
                <dt class="text-sm font-semibold text-text">{{ total.label }}</dt>
                <dd class="flex items-baseline gap-2">
                    <span class="text-xl font-bold tabular-nums text-text">{{ total.value }}</span>
                    <span class="text-xs text-muted">{{ total.note }}</span>
                </dd>
            </div>
        </dl>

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

        <Panel title="Recent notifications" padding="none">
            <template v-if="recentNotifications.length" #actions>
                <Link :href="route('notifications.index')" :class="[link, 'inline-flex items-center text-sm font-semibold touch:min-h-11']">View all</Link>
            </template>
            <ul v-if="recentNotifications.length" class="divide-y divide-border">
                <li v-for="note in recentNotifications" :key="note.id" class="flex min-h-9 items-center gap-2 px-4 py-1 text-sm">
                    <span :class="['h-2 w-2 shrink-0 rounded-full', note.read ? '' : 'bg-accent']" aria-hidden="true" />
                    <p :class="['min-w-0 flex-1', note.read ? 'text-muted' : 'font-semibold text-text']">
                        <span v-if="!note.read" class="sr-only">Unread: </span>{{ note.message }}
                    </p>
                    <span class="shrink-0 text-xs text-muted">{{ note.time }}</span>
                </li>
            </ul>
            <EmptyState v-else title="No notifications yet" />
        </Panel>
    </div>
</template>
