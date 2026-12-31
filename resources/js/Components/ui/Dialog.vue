<script setup>
import { DialogClose, DialogContent, DialogDescription, DialogOverlay, DialogPortal, DialogRoot, DialogTitle } from 'reka-ui';
import { X } from '@lucide/vue';

defineProps({
    title: { type: String, required: true },
    description: { type: String, default: '' },
    size: { type: String, default: 'md' }, // sm, md, lg
});
const open = defineModel('open', { type: Boolean, default: false });

const SIZES = { sm: 'max-w-sm', md: 'max-w-lg', lg: 'max-w-3xl' };
</script>

<template>
    <DialogRoot v-model:open="open">
        <DialogPortal>
            <DialogOverlay class="fixed inset-0 z-50 bg-black/50" />
            <DialogContent
                :class="['fixed left-1/2 top-1/2 z-50 max-h-[90vh] w-[calc(100vw-2rem)] -translate-x-1/2 -translate-y-1/2 overflow-y-auto rounded-md border border-border bg-surface-raised text-text shadow-lg', SIZES[size]]"
                v-bind="description ? {} : { 'aria-describedby': undefined }"
            >
                <header class="flex items-start justify-between gap-3 border-b border-border px-4 py-3">
                    <div>
                        <DialogTitle class="text-lg font-semibold">{{ title }}</DialogTitle>
                        <DialogDescription v-if="description" class="text-sm text-muted">{{ description }}</DialogDescription>
                    </div>
                    <DialogClose class="focus-ring shrink-0 rounded p-1 text-muted touch:p-3" aria-label="Close">
                        <X :size="18" aria-hidden="true" />
                    </DialogClose>
                </header>
                <div class="p-4 text-sm"><slot /></div>
                <footer v-if="$slots.footer" class="flex flex-wrap justify-end gap-2 border-t border-border px-4 py-3"><slot name="footer" /></footer>
            </DialogContent>
        </DialogPortal>
    </DialogRoot>
</template>
