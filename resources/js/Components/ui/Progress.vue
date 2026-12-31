<script setup>
import { computed } from 'vue';

const props = defineProps({
    value: { type: Number, required: true },
    max: { type: Number, default: 100 },
    label: { type: String, required: true },
    valueText: { type: String, default: '' },
});

const text = computed(() => props.valueText || `${props.value} of ${props.max}`);
const width = computed(() => `${Math.min(100, Math.max(0, (props.value / props.max) * 100))}%`);
</script>

<template>
    <div>
        <div class="mb-1 flex justify-between gap-3 text-xs">
            <span class="text-muted">{{ label }}</span>
            <span class="font-semibold tabular-nums text-text">{{ text }}</span>
        </div>
        <div role="progressbar" :aria-label="label" :aria-valuenow="value" aria-valuemin="0" :aria-valuemax="max" :aria-valuetext="text" class="h-1.5 overflow-hidden rounded-sm bg-surface-sunken">
            <div class="h-full bg-accent" :style="{ width }" />
        </div>
    </div>
</template>
