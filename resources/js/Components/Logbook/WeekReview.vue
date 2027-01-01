<script setup>
/*
 * One week with its days, reviews and earlier versions. With `editable` the
 * author records in it; with `canReview` a lecturer reviews it.
 */
import { computed, ref } from 'vue';
import { router } from '@inertiajs/vue3';
import DayCard from '@/Components/Logbook/DayCard.vue';
import ReviewForm from '@/Components/Logbook/ReviewForm.vue';
import { Button, StatusBadge } from '@/Components/ui';
import { coverageText, markSummary, reasonLabel } from '@/lib/logbook';

const props = defineProps({
    week: { type: Object, required: true },
    subject: { type: String, required: true },
    editable: { type: Boolean, default: false },
    canReview: { type: Boolean, default: false },
    canRequestRevision: { type: Boolean, default: true },
    teamId: { type: String, default: '' },
    tasks: { type: Array, default: () => [] },
    level: { type: Number, default: 3 },
});

const remarks = computed(() => {
    const byActivity = {};
    for (const review of props.week.reviews.filter((r) => r.version === props.week.version)) {
        for (const remark of review.remarks) (byActivity[remark.activityId] ??= []).push({ reviewer: review.reviewer, remark: remark.remark });
    }
    return byActivity;
});

const activities = computed(() => props.week.days.flatMap((day) => day.activities.map((a) => ({
    id: a.id,
    label: `${day.label}: ${a.description.length > 50 ? `${a.description.slice(0, 50)}...` : a.description}`,
}))));

// The author gets today open (D55); a reader, every day with something in it.
const startOpen = (day) => (props.editable ? day.today : day.activities.length > 0);
// Weekends show only when they can take an entry or hold one.
const days = computed(() => props.week.days.filter((day, index) => index < 5 || day.activities.length || day.mark || (props.editable && day.recordable)));

const editing = ref(null);
const resolve = (id) => router.post(route('logbooks.reviews.resolve', [props.week.logbookId, id]), {}, { preserveScroll: true });
const DECISIONS = { approve: 'Approved', request_revision: 'Requested a revision' };
</script>

<template>
    <div class="divide-y divide-border">
        <div class="flex flex-wrap items-center gap-2 px-4 py-2 text-sm">
            <StatusBadge domain="logbook" :value="week.status" />
            <span class="tabular-nums text-muted">{{ week.hours }} h</span>
            <span v-if="markSummary(week.marked)" class="text-muted">{{ markSummary(week.marked) }}</span>
            <span v-if="week.lateDays !== null" class="rounded-sm bg-warning-subtle px-1.5 text-xs font-semibold text-warning-text">Submitted {{ week.lateDays }} d late</span>
            <span v-if="week.version > 1" class="text-muted">Version {{ week.version }}</span>
            <span v-if="week.reopened" class="text-muted">Reopened: {{ week.reopenReason }}</span>
        </div>

        <ul class="divide-y divide-border">
            <DayCard
                v-for="day in days"
                :key="`${week.start}-${day.date}`"
                :day="day"
                :editable="editable"
                :team-id="teamId"
                :logbook-id="week.logbookId"
                :tasks="tasks"
                :remarks="remarks"
                :start-open="startOpen(day)"
            />
        </ul>

        <slot />

        <section v-if="week.submitted || week.reviews.length" class="space-y-3 px-4 py-3" aria-label="Reviews">
            <div class="flex flex-wrap items-baseline justify-between gap-2">
                <component :is="`h${level}`" class="text-sm font-semibold text-text">Reviews</component>
                <p class="text-xs text-muted">{{ coverageText(week.coverage) }}<template v-if="week.coverage.waiting.length">. Not yet: {{ week.coverage.waiting.join(', ') }}</template></p>
            </div>

            <ol v-if="week.reviews.length" class="space-y-3">
                <li v-for="review in week.reviews" :key="review.id" class="space-y-1 text-sm">
                    <p class="flex flex-wrap items-center gap-2">
                        <span class="font-semibold text-text">{{ review.reviewer }}</span>
                        <span class="text-muted">{{ DECISIONS[review.decision] ?? 'Commented' }}</span>
                        <span class="text-xs tabular-nums text-muted">version {{ review.version }}, {{ review.at }}</span>
                    </p>
                    <p v-if="review.comment" class="max-w-prose whitespace-pre-line break-words text-text">{{ review.comment }}</p>
                    <p v-if="review.resolved && review.decision === 'request_revision'" class="text-xs text-muted">
                        Closed {{ review.resolved }}<template v-if="review.resolveReason">: {{ review.resolveReason }}</template>
                    </p>
                    <div v-if="review.canEdit || review.canResolve" class="flex flex-wrap gap-1">
                        <Button v-if="review.canEdit" variant="ghost" :aria-expanded="editing === review.id" @click="editing = editing === review.id ? null : review.id">Edit review</Button>
                        <Button v-if="review.canResolve" @click="resolve(review.id)">Close request</Button>
                    </div>
                    <ReviewForm
                        v-if="editing === review.id"
                        :logbook-id="week.logbookId"
                        :version="week.version"
                        :activities="activities"
                        :can-request-revision="canRequestRevision"
                        :subject="subject"
                        :review="review"
                        @done="editing = null"
                    />
                </li>
            </ol>
            <p v-else class="text-sm text-muted">No review yet.</p>

            <ReviewForm
                v-if="canReview"
                :key="`${week.logbookId}-${week.version}`"
                :logbook-id="week.logbookId"
                :version="week.version"
                :activities="activities"
                :can-request-revision="canRequestRevision"
                :subject="subject"
            />
        </section>

        <section v-if="week.versions.length" class="px-4 py-2" aria-label="Earlier versions">
            <details v-for="old in week.versions" :key="old.version" class="text-sm">
                <summary class="focus-ring cursor-pointer rounded py-1 font-semibold text-text touch:min-h-11">Version {{ old.version }}, submitted {{ old.submittedAt }}</summary>
                <ul class="space-y-1 pb-2">
                    <li v-for="activity in old.activities" :key="activity.id" class="break-words text-text">
                        <span class="tabular-nums text-muted">{{ activity.date }}, {{ activity.hours }} h</span> {{ activity.description }}
                        <span v-for="item in activity.evidences" :key="item.id" class="block break-all text-xs text-muted">{{ item.ref }}</span>
                    </li>
                    <li v-for="mark in old.marks" :key="mark.date" class="text-muted">{{ mark.date }}: {{ reasonLabel(mark.reason) }}<template v-if="mark.note">, {{ mark.note }}</template></li>
                </ul>
            </details>
        </section>
    </div>
</template>
