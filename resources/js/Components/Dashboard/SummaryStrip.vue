<script setup>
/* The figures at the top of a dashboard: one bordered strip, not a row of cards. */
defineProps({
    totals: { type: Array, required: true }, // { label, value, note }
});
</script>

<template>
    <dl class="grid grid-cols-2 gap-px overflow-hidden rounded-md border border-border bg-border lg:grid-cols-4">
        <div v-for="total in totals" :key="total.label" class="bg-surface px-4 py-2">
            <dt class="text-sm font-semibold text-text">{{ total.label }}</dt>
            <dd class="flex flex-wrap items-baseline gap-x-2">
                <span class="text-xl font-bold tabular-nums text-text">{{ total.value }}</span>
                <span class="text-xs text-muted">{{ total.note }}</span>
            </dd>
        </div>
    </dl>
</template>
