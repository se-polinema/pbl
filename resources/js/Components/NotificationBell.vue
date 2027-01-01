<script setup>
import { Link } from '@inertiajs/vue3';
import { usePage } from '@inertiajs/vue3';
import { computed } from 'vue';
import { Bell } from '@lucide/vue';

const page = usePage();
const unreadCount = computed(() => page.props.auth?.unreadCount ?? 0);
</script>

<template>
    <Link
        :href="route('notifications.index')"
        class="focus-ring relative inline-flex h-9 w-9 items-center justify-center rounded text-muted hover:bg-surface-sunken hover:text-text touch:h-11 touch:w-11"
        :aria-label="`${unreadCount} unread notification${unreadCount !== 1 ? 's' : ''}`"
    >
        <Bell :size="20" aria-hidden="true" />
        <span
            v-if="unreadCount > 0"
            aria-hidden="true"
            class="absolute right-0 top-0 flex h-4 min-w-4 items-center justify-center rounded-full bg-danger px-1 text-xs font-semibold leading-none text-danger-contrast"
        >
            {{ unreadCount > 99 ? '99+' : unreadCount }}
        </span>
    </Link>
</template>
