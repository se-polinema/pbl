<script setup>
import { Link } from '@inertiajs/vue3';
import { usePage } from '@inertiajs/vue3';
import { computed } from 'vue';
import { Bell } from 'lucide-vue-next';

const page = usePage();
const unreadCount = computed(() => page.props.auth?.unreadCount ?? 0);
</script>

<template>
    <Link
        :href="route('notifications.index')"
        class="relative inline-flex items-center rounded-full p-2 text-gray-500 transition-colors hover:bg-gray-100 hover:text-gray-700 dark:text-gray-400 dark:hover:bg-gray-700 dark:hover:text-gray-200"
        :title="`${unreadCount} unread notification${unreadCount !== 1 ? 's' : ''}`"
    >
        <Bell :size="20" />
        <span
            v-if="unreadCount > 0"
            class="absolute right-0.5 top-0.5 flex h-4 w-4 items-center justify-center rounded-full bg-red-500 text-[10px] font-bold leading-none text-white"
        >
            {{ unreadCount > 99 ? '99+' : unreadCount }}
        </span>
    </Link>
</template>
