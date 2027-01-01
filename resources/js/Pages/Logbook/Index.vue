<script setup>
import { computed } from 'vue';
import { Head, Link, router, usePage } from '@inertiajs/vue3';
import TeamHubLayout from '@/Layouts/TeamHubLayout.vue';
import WeekReview from '@/Components/Logbook/WeekReview.vue';
import WeekStrip from '@/Components/Logbook/WeekStrip.vue';
import { Alert, Button, EmptyState, Panel } from '@/Components/ui';
import { markSummary } from '@/lib/logbook';

const props = defineProps({
    hub: { type: Object, required: true },
    team: { type: Object, required: true },
    member: { type: Object, default: null },
    strip: { type: Array, default: () => [] },
    week: { type: Object, default: null },
    teammates: { type: Array, default: () => [] },
    summary: { type: Array, default: () => [] },
    tasks: { type: Array, default: () => [] },
    can: { type: Object, required: true },
});

const page = usePage();
const refused = computed(() => page.props.errors?.logbook);
// Lecturers get the summary of the members; a student works on their own weeks.
const lecturer = computed(() => props.summary.length > 0);

const url = (week, member = props.member?.id) => route('logbooks.index', {
    team: props.team.id,
    week,
    ...(lecturer.value ? { member } : {}),
});

const subject = computed(() => `week ${props.week?.number} of ${props.member?.name}`);
const submittable = computed(() => props.can.record && props.week.logbookId);
const submit = () => router.post(route('logbooks.submit', props.week.logbookId), {}, { preserveScroll: true });
</script>

<template>
    <Head :title="`Logbook of ${hub.team.name}`" />

    <TeamHubLayout :hub="hub">
        <Alert v-if="refused" tone="danger" title="Not saved">{{ refused }}</Alert>

        <EmptyState v-if="!week" title="This team has no members" />

        <template v-else>
            <Panel v-if="lecturer" title="Members" :description="`Hours and days without PBL activity, week ${week.number} and the whole block.`" padding="none">
                <ul class="divide-y divide-border">
                    <li v-for="row in summary" :key="row.id">
                        <Link
                            :href="url(week.start, row.id)"
                            preserve-scroll
                            :aria-current="row.id === member.id ? 'true' : undefined"
                            :class="['focus-ring flex min-h-11 flex-wrap items-baseline gap-x-4 px-4 py-2 text-sm hover:bg-accent-subtle focus-visible:-outline-offset-2', row.id === member.id && 'bg-accent-subtle']"
                        >
                            <span class="w-full font-semibold text-text sm:w-48">{{ row.name }}</span>
                            <span class="tabular-nums text-text">Week {{ row.week.hours }} h<template v-if="markSummary(row.week.marks)">, {{ markSummary(row.week.marks) }}</template></span>
                            <span class="tabular-nums text-muted">Block {{ row.hours }} h: {{ row.onTimeHours }} on time, {{ row.lateHours }} late. {{ row.weeksMissing }} weeks never submitted<template v-if="markSummary(row.marks)">. Marked days: {{ markSummary(row.marks) }}</template></span>
                        </Link>
                    </li>
                </ul>
            </Panel>

            <Panel :title="lecturer ? `Weeks of ${member.name}` : 'My weeks'">
                <WeekStrip :weeks="strip" :selected="week.start" :href="(w) => url(w.start)" />
            </Panel>

            <Panel :title="`Week ${week.number}`" :description="week.label" padding="none">
                <WeekReview
                    :week="week"
                    :subject="subject"
                    :editable="can.record"
                    :can-review="can.review"
                    :can-request-revision="can.requestRevision"
                    :team-id="team.id"
                    :tasks="tasks"
                >
                    <div v-if="submittable" class="flex flex-wrap items-center gap-2 px-4 py-3">
                        <Button variant="primary" size="md" :disabled="week.missing.length > 0" @click="submit">
                            {{ week.submitted ? 'Submit again' : 'Submit week' }}
                        </Button>
                        <p v-if="week.missing.length" class="text-sm text-muted">Still to record or mark: {{ week.missing.join(', ') }}.</p>
                        <p v-else-if="week.status === 'needs_revision'" class="text-sm text-muted">Change what was asked for, then submit again.</p>
                    </div>
                </WeekReview>
            </Panel>

            <Panel v-if="teammates.length" title="Teammates" description="Their weeks and status; the text is theirs and their lecturers'.">
                <div class="space-y-3">
                    <div v-for="mate in teammates" :key="mate.name">
                        <p class="mb-1 text-sm font-semibold text-text">{{ mate.name }}</p>
                        <WeekStrip :weeks="mate.weeks" :label="`Weeks of ${mate.name}`" />
                    </div>
                </div>
            </Panel>
        </template>
    </TeamHubLayout>
</template>
