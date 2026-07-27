<script setup>
import { computed } from 'vue';
import { Head, Link, usePage } from '@inertiajs/vue3';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import StatCard from '@/Components/StatCard.vue';
import DashboardSection from '@/Components/DashboardSection.vue';
import ActionItem from '@/Components/ActionItem.vue';
import {
    Users, Boxes, ClipboardCheck, BookOpen, FileCheck, Bell,
    AlertCircle, Calendar, CheckCircle2, Clock, TrendingUp,
    FolderKanban, ShieldCheck, BarChart2, MessageSquare, Layers,
} from 'lucide-vue-next';

const props = defineProps({
    unreadCount:         { type: Number, default: 0 },
    recentNotifications: { type: Array,  default: () => [] },
    student:             { type: Object, default: null },
    approver:            { type: Object, default: null },
    staff:               { type: Object, default: null },
});

const page = usePage();
const user  = computed(() => page.props.auth?.user ?? {});
const roles = computed(() => page.props.auth?.roles ?? []);

const isStudent  = computed(() => roles.value.includes('student'));
const isApprover = computed(() => ['lecturer','program_coordinator','kaprodi','kajur'].some(r => roles.value.includes(r)));
const isStaff    = computed(() => ['program_coordinator','kaprodi','kajur'].some(r => roles.value.includes(r)));

const roleLabel = computed(() => {
    const map = { student: 'Student', lecturer: 'Lecturer', program_coordinator: 'Program Coordinator', kaprodi: 'Head of Program', kajur: 'Head of Department' };
    return roles.value.map(r => map[r] ?? r).join(', ') || 'User';
});

// ── Student helpers ───────────────────────────────────────────────────────
const logbookTotal = computed(() => props.student?.logbookStats?.total ?? 0);
const logbookVerifiedPct = computed(() => {
    if (!logbookTotal.value) return 0;
    return Math.round((props.student?.logbookStats?.verified ?? 0) / logbookTotal.value * 100);
});
const contributionPct = computed(() =>
    Math.round((props.student?.contribution?.contribution_factor ?? 0) * 100)
);

// ── Approver helpers ──────────────────────────────────────────────────────
const totalPendingActions = computed(() => {
    const a = props.approver;
    if (!a) return 0;
    return (a.logbooksToVerify ?? 0) + (a.gatesToApprove ?? 0)
        + (a.deliverablesUnderReview ?? 0) + (a.proposalsToReview ?? 0);
});

// ── Staff helpers ─────────────────────────────────────────────────────────
const blockStats = computed(() => props.staff?.blockSummary ?? null);
const programStats = computed(() => props.staff?.programSummary ?? null);
</script>

<template>
    <Head title="Dashboard" />

    <AuthenticatedLayout>
        <template #header>
            <div class="flex items-center gap-2">
                <h2 class="text-base font-semibold text-gray-700 dark:text-gray-200">Dashboard</h2>
            </div>
        </template>

        <div class="mx-auto max-w-7xl px-4 py-8 sm:px-6 lg:px-8">

        <!-- ── Greeting ──────────────────────────────────────────────── -->
        <div class="mb-6">
            <div class="flex flex-wrap items-start justify-between gap-3">
                <div>
                    <h1 class="text-2xl font-bold tracking-tight text-gray-900 dark:text-white">
                        Welcome back, {{ user.name?.split(' ')[0] ?? 'there' }} 👋
                    </h1>
                    <p class="mt-1 text-sm text-gray-500 dark:text-gray-400">
                        Here's what's happening in your PBL workspace.
                    </p>
                </div>
                <span class="inline-flex items-center rounded-full bg-indigo-100 px-3 py-1 text-xs font-medium text-indigo-700 dark:bg-indigo-500/20 dark:text-indigo-300">
                    {{ roleLabel }}
                </span>
            </div>
        </div>

        <!-- ════════════════════════════════════════════════════════════ -->
        <!-- STUDENT VIEW                                                 -->
        <!-- ════════════════════════════════════════════════════════════ -->
        <template v-if="isStudent">
            <!-- KPI row -->
            <div class="mb-6 grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
                <StatCard
                    label="Logbooks Submitted"
                    :value="student?.logbookStats?.total ?? 0"
                    :icon="BookOpen"
                    color="indigo"
                    :sub="`${student?.logbookStats?.verified ?? 0} verified`"
                />
                <StatCard
                    label="Tasks In Progress"
                    :value="student?.myTasks?.length ?? 0"
                    :icon="ClipboardCheck"
                    color="blue"
                    sub="assigned to you"
                />
                <StatCard
                    label="Contribution"
                    :value="`${contributionPct}%`"
                    :icon="TrendingUp"
                    color="green"
                    sub="in your team"
                />
                <StatCard
                    label="Unread Notifications"
                    :value="unreadCount"
                    :icon="Bell"
                    color="amber"
                    :href="route('notifications.index')"
                />
            </div>

            <div class="grid gap-6 lg:grid-cols-2">
                <!-- My Team -->
                <DashboardSection title="My Team">
                    <div v-if="student?.team" class="space-y-3">
                        <div class="flex items-center gap-3">
                            <div class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-indigo-100 text-indigo-600 dark:bg-indigo-500/20 dark:text-indigo-400">
                                <Users :size="18" />
                            </div>
                            <div class="min-w-0">
                                <p class="truncate font-semibold text-gray-900 dark:text-white">{{ student.team.name }}</p>
                                <p class="text-xs text-gray-400">{{ student.team.block }} · {{ student.team.term }}</p>
                            </div>
                            <span :class="[
                                'ml-auto shrink-0 rounded-full px-2 py-0.5 text-xs font-medium',
                                student.team.status === 'active' ? 'bg-green-100 text-green-700 dark:bg-green-500/20 dark:text-green-300' : 'bg-gray-100 text-gray-600 dark:bg-gray-700 dark:text-gray-400',
                            ]">{{ student.team.status }}</span>
                        </div>
                        <div v-if="student.team.project" class="rounded-lg bg-gray-50 px-3 py-2 dark:bg-gray-700/40">
                            <p class="text-xs font-medium text-gray-500 dark:text-gray-400">Project</p>
                            <p class="mt-0.5 text-sm font-medium text-gray-800 dark:text-gray-100">{{ student.team.project }}</p>
                        </div>
                        <div class="flex items-center gap-2 text-xs text-gray-500 dark:text-gray-400">
                            <Users :size="13" />
                            <span>{{ student.team.memberCount }} members</span>
                        </div>
                        <Link :href="route('teams.index')" class="mt-1 block text-right text-xs font-medium text-indigo-600 hover:text-indigo-800 dark:text-indigo-400">
                            View team →
                        </Link>
                    </div>
                    <div v-else class="flex flex-col items-center py-6 text-center">
                        <Users :size="32" class="mb-2 text-gray-300 dark:text-gray-600" />
                        <p class="text-sm text-gray-500 dark:text-gray-400">You're not in a team yet.</p>
                        <Link :href="route('teams.index')" class="mt-2 text-xs font-medium text-indigo-600 dark:text-indigo-400">Browse teams →</Link>
                    </div>
                </DashboardSection>

                <!-- Upcoming Milestones -->
                <DashboardSection title="Upcoming Milestones">
                    <div v-if="student?.upcomingMilestones?.length" class="space-y-2">
                        <div
                            v-for="m in student.upcomingMilestones"
                            :key="m.id"
                            class="flex items-center justify-between rounded-lg px-3 py-2.5 hover:bg-gray-50 dark:hover:bg-gray-700/40"
                        >
                            <div class="flex items-center gap-2.5">
                                <div :class="[
                                    'flex h-7 w-7 shrink-0 items-center justify-center rounded-lg',
                                    m.is_defense ? 'bg-red-100 text-red-600 dark:bg-red-500/20 dark:text-red-400' : m.is_gate ? 'bg-amber-100 text-amber-600 dark:bg-amber-500/20 dark:text-amber-400' : 'bg-blue-100 text-blue-600 dark:bg-blue-500/20 dark:text-blue-400',
                                ]">
                                    <Calendar :size="13" />
                                </div>
                                <span class="text-sm text-gray-700 dark:text-gray-300">{{ m.label }}</span>
                            </div>
                            <span class="shrink-0 text-xs text-gray-400">{{ m.due_date }}</span>
                        </div>
                    </div>
                    <div v-else class="flex flex-col items-center py-6 text-center">
                        <Calendar :size="32" class="mb-2 text-gray-300 dark:text-gray-600" />
                        <p class="text-sm text-gray-500 dark:text-gray-400">No upcoming milestones.</p>
                    </div>
                </DashboardSection>

                <!-- My Tasks -->
                <DashboardSection title="My Tasks">
                    <div v-if="student?.myTasks?.length" class="space-y-1.5">
                        <div
                            v-for="task in student.myTasks"
                            :key="task.id"
                            class="flex items-center justify-between rounded-lg px-3 py-2 hover:bg-gray-50 dark:hover:bg-gray-700/40"
                        >
                            <div class="flex items-center gap-2.5 min-w-0">
                                <AlertCircle v-if="task.overdue" :size="14" class="shrink-0 text-red-500" />
                                <CheckCircle2 v-else :size="14" class="shrink-0 text-gray-300 dark:text-gray-600" />
                                <span :class="['truncate text-sm', task.overdue ? 'text-red-700 dark:text-red-400' : 'text-gray-700 dark:text-gray-300']">
                                    {{ task.title }}
                                </span>
                            </div>
                            <div class="ml-2 flex shrink-0 items-center gap-1.5">
                                <span v-if="task.due_date" class="text-xs text-gray-400">{{ task.due_date }}</span>
                                <span :class="[
                                    'rounded px-1.5 py-0.5 text-[10px] font-medium uppercase',
                                    task.priority === 'high' ? 'bg-red-100 text-red-700 dark:bg-red-500/20 dark:text-red-300' : task.priority === 'medium' ? 'bg-amber-100 text-amber-700 dark:bg-amber-500/20 dark:text-amber-300' : 'bg-gray-100 text-gray-600 dark:bg-gray-700 dark:text-gray-400',
                                ]">{{ task.priority ?? 'low' }}</span>
                            </div>
                        </div>
                    </div>
                    <div v-else class="flex flex-col items-center py-6 text-center">
                        <CheckCircle2 :size="32" class="mb-2 text-gray-300 dark:text-gray-600" />
                        <p class="text-sm text-gray-500 dark:text-gray-400">No pending tasks.</p>
                    </div>
                </DashboardSection>

                <!-- Logbook & Contribution -->
                <DashboardSection title="Logbook & Contribution">
                    <div class="space-y-4">
                        <!-- Logbook progress bar -->
                        <div>
                            <div class="mb-1 flex items-center justify-between text-xs text-gray-500 dark:text-gray-400">
                                <span>Verified logbooks</span>
                                <span>{{ student?.logbookStats?.verified ?? 0 }} / {{ logbookTotal }}</span>
                            </div>
                            <div class="h-2 overflow-hidden rounded-full bg-gray-100 dark:bg-gray-700">
                                <div
                                    class="h-full rounded-full bg-green-500 transition-all duration-500"
                                    :style="{ width: logbookVerifiedPct + '%' }"
                                />
                            </div>
                        </div>
                        <div class="grid grid-cols-3 gap-2 text-center">
                            <div class="rounded-lg bg-blue-50 px-2 py-2 dark:bg-blue-500/10">
                                <p class="text-lg font-bold text-blue-700 dark:text-blue-300">{{ student?.logbookStats?.submitted ?? 0 }}</p>
                                <p class="text-[10px] text-blue-500 dark:text-blue-400">Pending</p>
                            </div>
                            <div class="rounded-lg bg-green-50 px-2 py-2 dark:bg-green-500/10">
                                <p class="text-lg font-bold text-green-700 dark:text-green-300">{{ student?.logbookStats?.verified ?? 0 }}</p>
                                <p class="text-[10px] text-green-500 dark:text-green-400">Verified</p>
                            </div>
                            <div class="rounded-lg bg-red-50 px-2 py-2 dark:bg-red-500/10">
                                <p class="text-lg font-bold text-red-700 dark:text-red-300">{{ student?.logbookStats?.rejected ?? 0 }}</p>
                                <p class="text-[10px] text-red-500 dark:text-red-400">Rejected</p>
                            </div>
                        </div>
                        <!-- Contribution bar -->
                        <div v-if="student?.contribution">
                            <div class="mb-1 flex items-center justify-between text-xs text-gray-500 dark:text-gray-400">
                                <span>Team contribution factor</span>
                                <span class="font-medium text-gray-700 dark:text-gray-300">{{ contributionPct }}%</span>
                            </div>
                            <div class="h-2 overflow-hidden rounded-full bg-gray-100 dark:bg-gray-700">
                                <div
                                    :class="['h-full rounded-full transition-all duration-500', contributionPct >= 80 ? 'bg-green-500' : contributionPct >= 50 ? 'bg-amber-400' : 'bg-red-400']"
                                    :style="{ width: contributionPct + '%' }"
                                />
                            </div>
                            <p class="mt-1 text-xs text-gray-400">
                                {{ student.contribution.logbook_hours }}h logged · {{ student.contribution.tasks_completed }} tasks done
                            </p>
                        </div>
                    </div>
                </DashboardSection>
            </div>
        </template>

        <!-- ════════════════════════════════════════════════════════════ -->
        <!-- APPROVER / LECTURER VIEW                                     -->
        <!-- ════════════════════════════════════════════════════════════ -->
        <template v-if="isApprover && !isStudent">
            <!-- KPI row -->
            <div class="mb-6 grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
                <StatCard label="Pending Actions" :value="totalPendingActions" :icon="AlertCircle" color="red"
                    sub="across all queues" />
                <StatCard label="Blocks" :value="approver?.blocksCount ?? 0" :icon="Boxes" color="indigo"
                    sub="coordinated / taught" />
                <StatCard label="Teams" :value="approver?.teamsCount ?? 0" :icon="Users" color="blue"
                    sub="in your blocks" />
                <StatCard label="Mentored Projects" :value="approver?.mentoredProjectsCount ?? 0" :icon="FolderKanban"
                    color="green" sub="as mentor" />
            </div>

            <div class="grid gap-6 lg:grid-cols-2">
                <!-- Action queues -->
                <DashboardSection title="Needs Your Action">
                    <div v-if="totalPendingActions > 0" class="space-y-0.5">
                        <ActionItem
                            v-if="(approver?.logbooksToVerify ?? 0) > 0"
                            label="Logbooks to Verify"
                            :icon="BookOpen"
                            :count="approver.logbooksToVerify"
                            :href="route('teams.index')"
                            color="amber"
                            :urgent="approver.logbooksToVerify > 5"
                        />
                        <ActionItem
                            v-if="(approver?.gatesToApprove ?? 0) > 0"
                            label="Milestone Gates to Approve"
                            :icon="ShieldCheck"
                            :count="approver.gatesToApprove"
                            :href="route('blocks.index')"
                            color="red"
                            urgent
                        />
                        <ActionItem
                            v-if="(approver?.deliverablesUnderReview ?? 0) > 0"
                            label="Deliverables Under Review"
                            :icon="FileCheck"
                            :count="approver.deliverablesUnderReview"
                            :href="route('teams.index')"
                            color="indigo"
                        />
                        <ActionItem
                            v-if="(approver?.proposalsToReview ?? 0) > 0"
                            label="Proposals to Review"
                            :icon="Layers"
                            :count="approver.proposalsToReview"
                            :href="route('projects.index')"
                            color="blue"
                        />
                    </div>
                    <div v-else class="flex flex-col items-center py-6 text-center">
                        <CheckCircle2 :size="32" class="mb-2 text-green-400" />
                        <p class="text-sm font-medium text-gray-700 dark:text-gray-300">All caught up!</p>
                        <p class="mt-0.5 text-xs text-gray-400">No pending actions at the moment.</p>
                    </div>
                </DashboardSection>

                <!-- Upcoming consultations -->
                <DashboardSection title="Upcoming Consultations">
                    <div v-if="approver?.upcomingConsultations?.length" class="space-y-2">
                        <div
                            v-for="c in approver.upcomingConsultations"
                            :key="c.id"
                            class="flex items-center gap-3 rounded-lg px-3 py-2.5 hover:bg-gray-50 dark:hover:bg-gray-700/40"
                        >
                            <div class="flex h-8 w-8 shrink-0 items-center justify-center rounded-lg bg-indigo-100 text-indigo-600 dark:bg-indigo-500/20 dark:text-indigo-400">
                                <MessageSquare :size="14" />
                            </div>
                            <div class="min-w-0 flex-1">
                                <p class="truncate text-sm font-medium text-gray-800 dark:text-gray-100">{{ c.topic }}</p>
                            </div>
                            <span class="shrink-0 text-xs text-gray-400">{{ c.scheduled_at }}</span>
                        </div>
                    </div>
                    <div v-else class="flex flex-col items-center py-6 text-center">
                        <Calendar :size="32" class="mb-2 text-gray-300 dark:text-gray-600" />
                        <p class="text-sm text-gray-500 dark:text-gray-400">No upcoming consultations.</p>
                    </div>
                </DashboardSection>
            </div>

            <!-- Staff analytics panel -->
            <div v-if="isStaff && staff" class="mt-6">
                <DashboardSection title="Program Overview">
                    <div v-if="staff.blockSummary || staff.programSummary">
                        <div class="grid gap-4 sm:grid-cols-3">
                            <div class="rounded-xl bg-indigo-50 p-4 text-center dark:bg-indigo-500/10">
                                <p class="text-2xl font-bold text-indigo-700 dark:text-indigo-300">
                                    {{ staff.programSummary?.total_students ?? staff.blockSummary?.total_students ?? '–' }}
                                </p>
                                <p class="mt-0.5 text-xs font-medium text-indigo-600 dark:text-indigo-400">Students</p>
                            </div>
                            <div class="rounded-xl bg-green-50 p-4 text-center dark:bg-green-500/10">
                                <p class="text-2xl font-bold text-green-700 dark:text-green-300">
                                    {{ staff.blockSummary?.total_teams ?? '–' }}
                                </p>
                                <p class="mt-0.5 text-xs font-medium text-green-600 dark:text-green-400">Teams</p>
                            </div>
                            <div class="rounded-xl bg-amber-50 p-4 text-center dark:bg-amber-500/10">
                                <p class="text-2xl font-bold text-amber-700 dark:text-amber-300">
                                    {{ staff.programSummary?.total_blocks ?? '–' }}
                                </p>
                                <p class="mt-0.5 text-xs font-medium text-amber-600 dark:text-amber-400">Blocks</p>
                            </div>
                        </div>
                        <!-- CPL attainment bars -->
                        <div v-if="staff.blockSummary?.avg_cpl_score != null" class="mt-4">
                            <div class="mb-1 flex justify-between text-xs text-gray-500 dark:text-gray-400">
                                <span>Avg CPL Score</span>
                                <span>{{ Math.round(staff.blockSummary.avg_cpl_score) }}%</span>
                            </div>
                            <div class="h-2.5 overflow-hidden rounded-full bg-gray-100 dark:bg-gray-700">
                                <div
                                    class="h-full rounded-full bg-indigo-500 transition-all duration-700"
                                    :style="{ width: Math.min(staff.blockSummary.avg_cpl_score, 100) + '%' }"
                                />
                            </div>
                        </div>
                        <div v-if="staff.blockSummary?.avg_cpmk_score != null" class="mt-3">
                            <div class="mb-1 flex justify-between text-xs text-gray-500 dark:text-gray-400">
                                <span>Avg CPMK Score</span>
                                <span>{{ Math.round(staff.blockSummary.avg_cpmk_score) }}%</span>
                            </div>
                            <div class="h-2.5 overflow-hidden rounded-full bg-gray-100 dark:bg-gray-700">
                                <div
                                    class="h-full rounded-full bg-green-500 transition-all duration-700"
                                    :style="{ width: Math.min(staff.blockSummary.avg_cpmk_score, 100) + '%' }"
                                />
                            </div>
                        </div>
                    </div>
                    <div v-else class="flex flex-col items-center py-6 text-center">
                        <BarChart2 :size="32" class="mb-2 text-gray-300 dark:text-gray-600" />
                        <p class="text-sm text-gray-500 dark:text-gray-400">No block data linked to your account yet.</p>
                    </div>
                </DashboardSection>
            </div>
        </template>

        <!-- ── Recent Notifications (all roles) ──────────────────────── -->
        <div class="mt-6">
            <DashboardSection title="Recent Notifications">
                <div v-if="recentNotifications.length" class="space-y-0.5">
                    <div
                        v-for="n in recentNotifications"
                        :key="n.id"
                        class="flex items-start gap-3 rounded-lg px-3 py-2.5 hover:bg-gray-50 dark:hover:bg-gray-700/40"
                    >
                        <div :class="['mt-0.5 h-2 w-2 shrink-0 rounded-full', n.read ? 'bg-transparent' : 'bg-indigo-500']" />
                        <p :class="['flex-1 text-sm', n.read ? 'text-gray-500 dark:text-gray-400' : 'font-medium text-gray-800 dark:text-gray-100']">
                            {{ n.message }}
                        </p>
                        <span class="shrink-0 text-xs text-gray-400">{{ n.time }}</span>
                    </div>
                    <div class="pt-2 text-right">
                        <Link :href="route('notifications.index')" class="text-xs font-medium text-indigo-600 hover:text-indigo-800 dark:text-indigo-400">
                            View all →
                        </Link>
                    </div>
                </div>
                <div v-else class="flex flex-col items-center py-6 text-center">
                    <Bell :size="32" class="mb-2 text-gray-300 dark:text-gray-600" />
                    <p class="text-sm text-gray-500 dark:text-gray-400">No notifications yet.</p>
                </div>
            </DashboardSection>
        </div>

        <!-- ── No-role fallback ──────────────────────────────────────── -->
        <div v-if="!isStudent && !isApprover" class="mt-6 rounded-xl bg-amber-50 p-6 dark:bg-amber-500/10">
            <div class="flex items-start gap-3">
                <AlertCircle class="mt-0.5 shrink-0 text-amber-500" :size="20" />
                <div>
                    <p class="font-semibold text-amber-800 dark:text-amber-300">No role assigned</p>
                    <p class="mt-1 text-sm text-amber-700 dark:text-amber-400">
                        Your account doesn't have an assigned role yet. Please contact your administrator.
                    </p>
                </div>
            </div>
        </div>

        </div><!-- /max-w-7xl container -->
    </AuthenticatedLayout>
</template>
