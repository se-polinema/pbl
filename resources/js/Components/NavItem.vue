<script setup>
import { Link } from '@inertiajs/vue3';
import { computed } from 'vue';

const props = defineProps({
    label:     { type: String, required: true },
    routeName: { type: String, required: true },
    icon:      { type: [Object, Function], required: true },
});

const isActive = computed(() => route().current(props.routeName));
</script>

<template>
    <Link
        :href="route(routeName)"
        :class="[
            'group flex items-center gap-3 rounded-lg px-3 py-2.5 text-sm font-medium transition-colors duration-150',
            isActive
                ? 'bg-indigo-50 text-indigo-700 dark:bg-indigo-500/10 dark:text-indigo-300'
                : 'text-gray-600 hover:bg-gray-100 hover:text-gray-900 dark:text-gray-400 dark:hover:bg-gray-700/50 dark:hover:text-gray-100',
        ]"
    >
        <component
            :is="icon"
            :size="18"
            :class="[
                'shrink-0 transition-colors',
                isActive
                    ? 'text-indigo-600 dark:text-indigo-400'
                    : 'text-gray-400 group-hover:text-gray-600 dark:group-hover:text-gray-300',
            ]"
        />
        <span>{{ label }}</span>
    </Link>
</template>
