<script setup>
import { ToastClose, ToastDescription, ToastRoot, ToastTitle } from 'reka-ui';
import { CircleAlert, CircleCheck, Info, TriangleAlert, X } from '@lucide/vue';

defineProps({
    tone: { type: String, default: 'info' },
    title: { type: String, required: true },
    message: { type: String, default: '' },
    duration: { type: Number, default: 5000 },
});
const emit = defineEmits(['close']);

const TONES = {
    info: [Info, 'text-info'],
    success: [CircleCheck, 'text-success'],
    warning: [TriangleAlert, 'text-warning'],
    danger: [CircleAlert, 'text-danger'],
};
</script>

<template>
    <!-- Must be inside a ToastProvider; Toaster is one. -->
    <ToastRoot :duration="duration" :type="tone === 'danger' ? 'foreground' : 'background'" class="focus-ring flex items-start gap-2 rounded-md border border-border bg-surface-raised p-3 text-sm text-text shadow-lg" @update:open="(open) => !open && emit('close')">
        <component :is="TONES[tone][0]" :size="16" :class="['mt-0.5 shrink-0', TONES[tone][1]]" aria-hidden="true" />
        <div class="min-w-0 flex-1">
            <ToastTitle class="font-semibold">{{ title }}</ToastTitle>
            <ToastDescription v-if="message" class="text-muted">{{ message }}</ToastDescription>
        </div>
        <ToastClose class="focus-ring shrink-0 rounded p-0.5 text-muted touch:p-3.5" aria-label="Dismiss">
            <X :size="16" aria-hidden="true" />
        </ToastClose>
    </ToastRoot>
</template>
