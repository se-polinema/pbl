<script setup>
import { Link } from '@inertiajs/vue3';
import { Menu } from 'lucide-vue-next';
import { bottomNavItems } from '@/menu.js';

defineEmits(['open-menu']);
</script>

<template>
    <!--
        Mobile-only bottom navigation bar (lg:hidden).
        Four primary route links + a "More" button that opens the full sidebar drawer.
        padding-bottom: env(safe-area-inset-bottom) = notch/home-indicator safe area on iOS.
    -->
    <nav
        class="fixed inset-x-0 bottom-0 z-40 grid grid-cols-5 border-t border-gray-200 bg-white/95 backdrop-blur-sm dark:border-gray-700/60 dark:bg-gray-800/95 lg:hidden"
        style="padding-bottom: env(safe-area-inset-bottom)"
    >
        <Link
            v-for="item in bottomNavItems"
            :key="item.routeName"
            :href="route(item.routeName)"
            class="flex flex-col items-center justify-center gap-0.5 py-2.5 text-[10px] font-medium transition"
            :class="route().current(item.routeName)
                ? 'text-indigo-600 dark:text-indigo-400'
                : 'text-gray-500 hover:text-gray-700 dark:text-gray-400 dark:hover:text-gray-200'"
        >
            <component :is="item.icon" :size="20" />
            {{ item.label }}
        </Link>

        <!-- "More" opens the full sidebar drawer -->
        <button
            class="flex flex-col items-center justify-center gap-0.5 py-2.5 text-[10px] font-medium text-gray-500 transition hover:text-gray-700 dark:text-gray-400 dark:hover:text-gray-200"
            @click="$emit('open-menu')"
        >
            <Menu :size="20" />
            More
        </button>
    </nav>
</template>
