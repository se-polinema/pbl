<script setup>
/* A sheet that rises from the bottom of the screen. */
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
            <DialogContent :aria-describedby="undefined" class="ui-sheet fixed inset-x-0 bottom-0 z-50 flex max-h-[85dvh] flex-col rounded-t-md border-t border-border bg-surface pb-[env(safe-area-inset-bottom)] shadow-lg">
                <DialogTitle class="sr-only">{{ title }}</DialogTitle>
                <slot />
            </DialogContent>
        </DialogPortal>
    </DialogRoot>
</template>
