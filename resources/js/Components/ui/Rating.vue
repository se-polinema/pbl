<script setup>
import { computed } from 'vue';
import { RadioGroupItem, RadioGroupRoot } from 'reka-ui';

const props = defineProps({
    max: { type: Number, default: 5 },
    labels: { type: Array, default: () => [] }, // one per step, lowest first
    label: { type: String, required: true },
    readonly: { type: Boolean, default: false },
});
const model = defineModel({ type: Number, default: undefined });

const steps = computed(() => Array.from({ length: props.max }, (_, i) => ({ value: i + 1, text: props.labels[i] })));
</script>

<template>
    <p v-if="readonly" class="text-sm text-text">
        <span class="sr-only">{{ label }}: </span>
        <span class="tabular-nums">{{ model ?? 'Not rated' }}<template v-if="model"> of {{ max }}</template></span>
        <span v-if="model && labels[model - 1]" class="text-muted"> ({{ labels[model - 1] }})</span>
    </p>
    <RadioGroupRoot v-else v-model="model" orientation="horizontal" :aria-label="label" class="inline-flex flex-wrap">
        <RadioGroupItem
            v-for="step in steps"
            :key="step.value"
            :value="step.value"
            class="focus-ring -ml-px flex min-h-8 min-w-10 flex-col items-center justify-center border border-border-strong bg-surface px-2 py-1 text-sm text-text first:ml-0 first:rounded-l last:rounded-r hover:bg-surface-sunken focus-visible:relative data-[state=checked]:bg-accent data-[state=checked]:text-accent-contrast touch:min-h-11 touch:min-w-11"
        >
            <span class="font-semibold tabular-nums">{{ step.value }}</span>
            <span v-if="step.text" class="text-xs">{{ step.text }}</span>
        </RadioGroupItem>
    </RadioGroupRoot>
</template>
