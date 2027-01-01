<script setup>
/* Every week of the block with its status (LOG-20). With `href`, the weeks are links. */
import { Link } from '@inertiajs/vue3';
import { STRIP, stripName } from '@/lib/logbook';

defineProps({
    weeks: { type: Array, required: true },
    selected: { type: String, default: '' },
    href: { type: Function, default: null }, // (week) => url
    label: { type: String, default: 'Weeks' },
});
</script>

<template>
    <ol class="grid grid-cols-4 gap-1 sm:grid-cols-8" :aria-label="label">
        <li v-for="week in weeks" :key="week.start">
            <component
                :is="href ? Link : 'div'"
                :href="href ? href(week) : undefined"
                :preserve-scroll="href ? true : undefined"
                :aria-current="week.start === selected ? 'date' : undefined"
                :title="stripName(week)"
                :class="[
                    'flex min-h-11 flex-col items-center justify-center rounded border px-1 py-1 text-xs',
                    STRIP[week.status].cell,
                    href && 'focus-ring',
                    week.start === selected && 'outline outline-2 outline-accent',
                ]"
            >
                <span class="sr-only">{{ stripName(week) }}</span>
                <span class="font-semibold tabular-nums" aria-hidden="true">W{{ week.number }}<span v-if="week.late" class="ml-0.5 text-danger-text">late</span></span>
                <span aria-hidden="true">{{ STRIP[week.status].short }}</span>
            </component>
        </li>
    </ol>
</template>
