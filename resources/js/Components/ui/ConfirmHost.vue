<script setup>
import ConfirmDialog from './ConfirmDialog.vue';
import { useConfirmState } from '@/composables/useConfirm';

const { state, accept, cancel } = useConfirmState();
</script>

<template>
    <ConfirmDialog
        :open="state.open"
        :pending="state.pending"
        :title="state.options.title ?? ''"
        :message="state.options.message ?? ''"
        :confirm-label="state.options.confirmLabel"
        :tone="state.options.tone"
        @confirm="accept"
        @cancel="cancel"
    />
</template>
