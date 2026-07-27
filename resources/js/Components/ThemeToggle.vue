<script setup>
import { Sun, Moon } from 'lucide-vue-next';
import { useTheme } from '@/composables/useTheme.js';

const { theme, toggleTheme } = useTheme();
</script>

<template>
    <button
        @click="toggleTheme"
        class="inline-flex items-center rounded-full p-2 text-gray-500 transition-colors hover:bg-gray-100 hover:text-gray-700 dark:text-gray-400 dark:hover:bg-gray-700 dark:hover:text-gray-200"
        :title="theme === 'dark' ? 'Switch to light mode' : 'Switch to dark mode'"
    >
        <Sun v-if="theme === 'dark'" :size="20" />
        <Moon v-else :size="20" />
    </button>
</template>
