<script setup>
import { computed } from 'vue';

const props = defineProps({
    stats: { type: Object, required: true },
});

const STATUS_LABELS = {
    draft: 'draft',
    submitted: 'submitted',
    under_review: 'under review',
    revision_requested: 'revision requested',
    accepted: 'accepted',
    rejected: 'rejected',
};

const figures = computed(() => {
    const s = props.stats;
    const deliverables = Object.entries(STATUS_LABELS)
        .filter(([status]) => s.deliverables[status])
        .map(([status, label]) => `${s.deliverables[status]} ${label}`)
        .join(', ');

    return [
        ['Students', s.students],
        ['Teams', s.teams],
        ['Without a team', s.studentsWithoutTeam, true],
        // No share while no week has ended or the block is not running.
        ['Logbook weeks', s.logbookShare === null ? undefined : `${s.logbookShare}% (${s.logbookSubmitted}/${s.logbookExpected})`],
        ['Weeks without review', s.weeksWithoutReview, true],
        ['Deliverables', deliverables || 'none'],
        ['Milestones done', s.milestonesTotal ? `${s.milestonesDone}/${s.milestonesTotal}` : undefined],
        ['Gates pending', s.gatesPending, true],
        ['Proposals waiting', s.proposalsWaiting, true],
    ].filter(([, value]) => value !== undefined);
});
</script>

<template>
    <dl class="flex flex-wrap gap-x-4 gap-y-1 text-xs">
        <div v-for="[label, value, flag] in figures" :key="label" class="flex gap-1">
            <dt class="text-gray-500 dark:text-gray-400">{{ label }}</dt>
            <dd :class="flag && value > 0
                ? 'font-semibold text-amber-700 dark:text-amber-300'
                : 'font-medium text-gray-800 dark:text-gray-200'">{{ value }}</dd>
        </div>
    </dl>
</template>
