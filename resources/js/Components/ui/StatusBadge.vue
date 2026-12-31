<script setup>
import { computed } from 'vue';
import { statusOf } from '@/lib/status';

const props = defineProps({
    domain: { type: String, required: true },
    value: { type: String, required: true },
});

const TONES = {
    neutral: 'border-border-strong text-muted',
    info: 'border-transparent bg-info-subtle text-info-text',
    success: 'border-transparent bg-success-subtle text-success-text',
    warning: 'border-transparent bg-warning-subtle text-warning-text',
    danger: 'border-transparent bg-danger-subtle text-danger-text',
};

const status = computed(() => statusOf(props.domain, props.value));
</script>

<template>
    <span :class="['inline-block whitespace-nowrap rounded-sm border px-1.5 text-xs font-semibold leading-5', TONES[status.tone]]">{{ status.label }}</span>
</template>
