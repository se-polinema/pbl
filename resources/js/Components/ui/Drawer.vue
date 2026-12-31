<script setup>
import { DialogContent, DialogOverlay, DialogPortal, DialogRoot, DialogTitle } from 'reka-ui';

defineProps({
    open: { type: Boolean, default: false },
    title: { type: String, required: true }, // read by screen readers only
});

defineEmits(['update:open']);
</script>

<template>
    <DialogRoot :open="open" @update:open="$emit('update:open', $event)">
        <DialogPortal>
            <DialogOverlay class="fixed inset-0 z-40 bg-black/60" />
            <DialogContent :aria-describedby="undefined" class="fixed inset-y-0 left-0 z-50 w-72 max-w-[85vw] border-r border-border bg-surface">
                <DialogTitle class="sr-only">{{ title }}</DialogTitle>
                <slot />
            </DialogContent>
        </DialogPortal>
    </DialogRoot>
</template>
