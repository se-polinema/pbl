<script setup>
import { AlertDialogContent, AlertDialogDescription, AlertDialogOverlay, AlertDialogPortal, AlertDialogRoot, AlertDialogTitle } from 'reka-ui';
import Button from './Button.vue';

const props = defineProps({
    open: { type: Boolean, default: false },
    title: { type: String, required: true },
    message: { type: String, required: true },
    confirmLabel: { type: String, default: 'Confirm' },
    cancelLabel: { type: String, default: 'Cancel' },
    tone: { type: String, default: 'default' }, // default, danger
    pending: { type: Boolean, default: false },
});
const emit = defineEmits(['confirm', 'cancel']);

// The safe answer has the focus when the action destroys something.
function focusFirst(event) {
    event.preventDefault();
    event.target.querySelector(`[data-answer="${props.tone === 'danger' ? 'cancel' : 'confirm'}"]`)?.focus();
}
</script>

<template>
    <AlertDialogRoot :open="open" @update:open="(value) => !value && !pending && emit('cancel')">
        <AlertDialogPortal>
            <AlertDialogOverlay class="fixed inset-0 z-50 bg-black/50" />
            <AlertDialogContent class="fixed left-1/2 top-1/2 z-50 w-[calc(100vw-2rem)] max-w-sm -translate-x-1/2 -translate-y-1/2 rounded-md border border-border bg-surface-raised p-4 text-text shadow-lg" @open-auto-focus="focusFirst">
                <AlertDialogTitle class="text-lg font-semibold">{{ title }}</AlertDialogTitle>
                <AlertDialogDescription class="mt-1 text-sm text-muted">{{ message }}</AlertDialogDescription>
                <div class="mt-4 flex justify-end gap-2">
                    <Button data-answer="cancel" :disabled="pending" @click="emit('cancel')">{{ cancelLabel }}</Button>
                    <Button data-answer="confirm" :variant="tone === 'danger' ? 'danger' : 'primary'" :loading="pending" @click="emit('confirm')">{{ confirmLabel }}</Button>
                </div>
            </AlertDialogContent>
        </AlertDialogPortal>
    </AlertDialogRoot>
</template>
