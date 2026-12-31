<script setup>
import { Sun, Moon } from '@lucide/vue';
import { useTheme } from '@/composables/useTheme.js';

const { theme, toggleTheme } = useTheme();
</script>

<template>
    <button
        type="button"
        class="focus-ring inline-flex h-9 w-9 items-center justify-center rounded text-muted hover:bg-surface-sunken hover:text-text touch:h-11 touch:w-11"
        :aria-label="theme === 'dark' ? 'Switch to light mode' : 'Switch to dark mode'"
        @click="toggleTheme"
    >
        <Sun v-if="theme === 'dark'" :size="20" aria-hidden="true" />
        <Moon v-else :size="20" aria-hidden="true" />
    </button>
</template>
