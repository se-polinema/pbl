<script setup>
import { computed } from 'vue';
import { Link, usePage } from '@inertiajs/vue3';
import RecentNotifications from '@/Components/Dashboard/RecentNotifications.vue';
import SummaryStrip from '@/Components/Dashboard/SummaryStrip.vue';
import WeekStrip from '@/Components/Logbook/WeekStrip.vue';
import { EmptyState, PageHeader, Panel, StatusBadge } from '@/Components/ui';

const props = defineProps({
    student: { type: Object, default: null },
    unreadCount: { type: Number, default: 0 },
    recentNotifications: { type: Array, default: () => [] },
});

const page = usePage();
const subtitle = computed(() => [page.props.auth?.user?.name, 'Student'].filter(Boolean).join(', '));

const team = computed(() => props.student?.team);
const logbook = computed(() => props.student?.logbookStats ?? {});
const contribution = computed(() => props.student?.contribution);
const contributionPct = computed(() => Math.round((contribution.value?.contribution_factor ?? 0) * 100));

const submittedWeeks = computed(() => (logbook.value.submitted ?? 0) + (logbook.value.verified ?? 0) + (logbook.value.needsRevision ?? 0));
const weekHref = (week) => route('logbooks.index', { team: team.value.id, week: week.start });

const totals = computed(() => [
    { label: 'Weeks submitted', value: submittedWeeks.value, note: `${logbook.value.verified ?? 0} verified`, href: route('my.logbook') },
    { label: 'Next tasks', value: props.student?.myTasks?.length ?? 0, note: 'open, up to 5', href: route('my.tasks') },
    // Held back until grades are released, which is not the same as zero.
    { label: 'Contribution', value: contribution.value ? `${contributionPct.value}%` : '—', note: contribution.value ? 'in your team' : 'after grades are released' },
    { label: 'Unread', value: props.unreadCount, note: 'notifications', href: route('notifications.index') },
]);

const logbookStates = computed(() => [
    { label: 'Waiting for review', value: logbook.value.submitted ?? 0 },
    { label: 'Verified', value: logbook.value.verified ?? 0 },
    { label: 'Needs revision', value: logbook.value.needsRevision ?? 0 },
]);

const link = 'focus-ring inline-flex items-center rounded text-accent underline-offset-2 hover:underline touch:min-h-11';
const row = 'flex min-h-9 items-center justify-between gap-3 px-4 py-1 text-sm';
</script>

<template>
    <div class="space-y-4 px-4 py-4 lg:px-6 lg:py-6">
        <PageHeader title="Dashboard" :description="subtitle" />
        <SummaryStrip :totals="totals" />

        <div class="grid grid-cols-1 items-start gap-4 lg:grid-cols-2">
            <Panel title="My team">
                <template v-if="team">
                    <div class="flex flex-wrap items-center gap-2">
                        <Link :href="route('teams.show', team.id)" :class="[link, 'text-sm font-semibold']">{{ team.name }}</Link>
                        <StatusBadge domain="team" :value="team.status" />
                    </div>
                    <p class="text-xs text-muted">{{ [team.block, team.term].filter(Boolean).join(' · ') }}</p>
                    <dl class="mt-3 space-y-1 text-sm">
                        <div class="flex gap-2"><dt class="w-20 shrink-0 text-muted">Project</dt><dd class="min-w-0 text-text">{{ team.project ?? 'None yet' }}</dd></div>
                        <div class="flex gap-2"><dt class="w-20 shrink-0 text-muted">Members</dt><dd class="tabular-nums text-text">{{ team.memberCount }}</dd></div>
                    </dl>
                </template>
                <EmptyState v-else title="You are not in a team yet">
                    <Link :href="route('teams.index')" :class="[link, 'text-sm font-semibold']">Browse teams</Link>
                </EmptyState>
            </Panel>

            <Panel title="Upcoming milestones" padding="none">
                <template v-if="team" #actions>
                    <Link :href="route('milestones.index', team.id)" :class="[link, 'text-sm font-semibold']">All milestones</Link>
                </template>
                <ul v-if="student?.upcomingMilestones?.length" class="divide-y divide-border">
                    <li v-for="milestone in student.upcomingMilestones" :key="milestone.id" :class="row">
                        <span class="min-w-0 text-text">
                            <Link :href="route('milestones.show', milestone.id)" :class="link">{{ milestone.label }}</Link>
                            <span v-if="milestone.is_defense || milestone.is_gate" class="ml-1 rounded-sm border border-border-strong px-1 text-xs text-muted">{{ milestone.is_defense ? 'Defense' : 'Gate' }}</span>
                        </span>
                        <span class="shrink-0 tabular-nums text-muted">{{ milestone.due_date }}</span>
                    </li>
                </ul>
                <EmptyState v-else title="No upcoming milestones" />
            </Panel>

            <Panel title="My tasks" padding="none">
                <template #actions>
                    <Link :href="route('my.tasks')" :class="[link, 'text-sm font-semibold']">Open task board</Link>
                </template>
                <ul v-if="student?.myTasks?.length" class="divide-y divide-border">
                    <li v-for="task in student.myTasks" :key="task.id" :class="row">
                        <span class="min-w-0 break-words text-text">{{ task.title }}</span>
                        <span class="flex shrink-0 items-center gap-2">
                            <span v-if="task.due_date" :class="['tabular-nums', task.overdue ? 'rounded-sm bg-danger-subtle px-1 font-semibold text-danger-text' : 'text-muted']">
                                <span v-if="task.overdue" class="sr-only">Overdue: </span>{{ task.due_date }}
                            </span>
                            <StatusBadge domain="taskPriority" :value="task.priority ?? 'low'" />
                        </span>
                    </li>
                </ul>
                <EmptyState v-else title="No open tasks" />
            </Panel>

            <Panel title="Logbook">
                <template #actions>
                    <Link :href="route('my.logbook')" :class="[link, 'text-sm font-semibold']">Open logbook</Link>
                </template>
                <WeekStrip v-if="logbook.weeks?.length" :weeks="logbook.weeks" :href="weekHref" />
                <p v-else class="text-sm text-muted">Your weeks appear once you are in a team.</p>
                <dl class="mt-3 space-y-1 text-sm">
                    <div v-for="state in logbookStates" :key="state.label" class="flex justify-between gap-3">
                        <dt class="text-muted">{{ state.label }}</dt>
                        <dd class="tabular-nums text-text">{{ state.value }}</dd>
                    </div>
                </dl>
                <p v-if="contribution" class="mt-3 border-t border-border pt-3 text-xs text-muted">
                    {{ contribution.logbook_hours }}h logged · {{ contribution.tasks_completed }} tasks done
                </p>
            </Panel>
        </div>

        <RecentNotifications :notifications="recentNotifications" />
    </div>
</template>
