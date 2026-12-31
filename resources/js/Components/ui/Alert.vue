<script setup>
import { ref } from 'vue';
import { CircleAlert, CircleCheck, Info, TriangleAlert, X } from '@lucide/vue';

defineProps({
    tone: { type: String, default: 'info' }, // info, success, warning, danger
    title: { type: String, default: '' },
    dismissible: { type: Boolean, default: false },
});
const emit = defineEmits(['dismiss']);
const shown = ref(true);

const TONES = {
    info: [Info, 'border-info bg-info-subtle text-info-text'],
    success: [CircleCheck, 'border-success bg-success-subtle text-success-text'],
    warning: [TriangleAlert, 'border-warning bg-warning-subtle text-warning-text'],
    danger: [CircleAlert, 'border-danger bg-danger-subtle text-danger-text'],
};

function dismiss() {
    shown.value = false;
    emit('dismiss');
}
</script>

<template>
    <div v-if="shown" :role="tone === 'danger' ? 'alert' : 'status'" :class="['flex items-start gap-2 rounded border px-3 py-2 text-sm', TONES[tone][1]]">
        <component :is="TONES[tone][0]" :size="16" class="mt-0.5 shrink-0" aria-hidden="true" />
        <div class="min-w-0 flex-1">
            <p v-if="title" class="font-semibold">{{ title }}</p>
            <slot />
        </div>
        <button v-if="dismissible" type="button" class="focus-ring shrink-0 rounded p-0.5 touch:p-3.5" aria-label="Dismiss" @click="dismiss">
            <X :size="16" aria-hidden="true" />
        </button>
    </div>
</template>
