<script setup>
import { ToastProvider, ToastViewport } from 'reka-ui';
import Toast from './Toast.vue';
import { useToastState } from '@/composables/useToast';

const { toasts, dismiss } = useToastState();
</script>

<template>
    <ToastProvider label="Notification">
        <Toast v-for="toast in toasts" :key="toast.id" :tone="toast.tone" :title="toast.title" :message="toast.message" :duration="toast.duration" @close="dismiss(toast.id)" />
        <ToastViewport class="fixed bottom-20 right-4 z-[60] flex w-[calc(100vw-2rem)] max-w-sm flex-col gap-2 lg:bottom-4" />
    </ToastProvider>
</template>
