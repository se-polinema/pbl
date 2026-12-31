<script setup>
import { Check, TriangleAlert } from '@lucide/vue';

const props = defineProps({
    steps: { type: Array, required: true }, // { key, label, error? }
    current: { type: Number, default: 0 },
    label: { type: String, default: 'Progress' },
});

const state = (step, index) => (step.error ? 'error' : index < props.current ? 'complete' : index === props.current ? 'current' : 'upcoming');

const MARKS = {
    complete: 'border-accent bg-accent text-accent-contrast',
    current: 'border-accent bg-accent-subtle text-accent',
    upcoming: 'border-border-strong text-muted',
    error: 'border-danger bg-danger-subtle text-danger-text',
};
const WORDS = { complete: 'completed', current: 'current step', upcoming: 'not started', error: 'has errors' };
</script>

<template>
    <ol :aria-label="label" class="flex flex-wrap gap-x-6 gap-y-2">
        <li v-for="(step, index) in steps" :key="step.key" :aria-current="index === current ? 'step' : undefined" class="flex items-center gap-2 text-sm">
            <span :class="['flex h-6 w-6 shrink-0 items-center justify-center rounded-full border text-xs font-semibold tabular-nums', MARKS[state(step, index)]]" aria-hidden="true">
                <Check v-if="state(step, index) === 'complete'" :size="12" :stroke-width="3" />
                <TriangleAlert v-else-if="state(step, index) === 'error'" :size="12" />
                <template v-else>{{ index + 1 }}</template>
            </span>
            <span :class="index === current ? 'font-semibold text-text' : 'text-muted'">{{ step.label }}<span class="sr-only">, {{ WORDS[state(step, index)] }}</span></span>
        </li>
    </ol>
</template>
