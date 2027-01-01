<script setup>
/* The figures at the top of a dashboard: one bordered strip, not a row of cards. */
import { Link } from '@inertiajs/vue3';

defineProps({
    totals: { type: Array, required: true }, // { label, value, note, href? }
});
</script>

<template>
    <dl class="grid grid-cols-2 gap-px overflow-hidden rounded-md border border-border bg-border lg:grid-cols-4">
        <div v-for="total in totals" :key="total.label" :class="['relative bg-surface px-4 py-2', total.href && 'hover:bg-accent-subtle']">
            <dt class="text-sm font-semibold text-text">
                <!-- The link covers the whole cell. -->
                <Link v-if="total.href" :href="total.href" class="focus-ring after:absolute after:inset-0 focus-visible:-outline-offset-2">{{ total.label }}</Link>
                <template v-else>{{ total.label }}</template>
            </dt>
            <dd class="flex flex-wrap items-baseline gap-x-2">
                <span class="text-xl font-bold tabular-nums text-text">{{ total.value }}</span>
                <span class="text-xs text-muted">{{ total.note }}</span>
            </dd>
        </div>
    </dl>
</template>
