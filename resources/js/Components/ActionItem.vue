<script setup>
import { Link } from '@inertiajs/vue3';

defineProps({
    label:   { type: String, required: true },
    icon:    { type: [Object, Function], required: true },
    count:   { type: Number, default: 0 },
    href:    { type: String, required: true },
    color:   { type: String, default: 'indigo' },
    urgent:  { type: Boolean, default: false },
});

const colorMap = {
    indigo: 'bg-indigo-100 text-indigo-700 dark:bg-indigo-500/20 dark:text-indigo-300',
    amber:  'bg-amber-100  text-amber-700  dark:bg-amber-500/20  dark:text-amber-300',
    red:    'bg-red-100    text-red-700    dark:bg-red-500/20    dark:text-red-300',
    green:  'bg-green-100  text-green-700  dark:bg-green-500/20  dark:text-green-300',
};
</script>

<template>
    <Link
        :href="href"
        class="group flex items-center justify-between rounded-lg px-3 py-2.5 transition hover:bg-gray-50 dark:hover:bg-gray-700/40"
    >
        <div class="flex items-center gap-3">
            <div :class="['flex h-8 w-8 shrink-0 items-center justify-center rounded-lg', colorMap[color] ?? colorMap.indigo]">
                <component :is="icon" :size="15" />
            </div>
            <span class="text-sm font-medium text-gray-700 group-hover:text-gray-900 dark:text-gray-300 dark:group-hover:text-gray-100">
                {{ label }}
            </span>
        </div>
        <span
            v-if="count > 0"
            :class="[
                'ml-2 inline-flex h-5 min-w-[1.25rem] items-center justify-center rounded-full px-1.5 text-[11px] font-bold',
                urgent ? 'bg-red-100 text-red-700 dark:bg-red-500/20 dark:text-red-300' : 'bg-gray-100 text-gray-600 dark:bg-gray-700 dark:text-gray-300',
            ]"
        >
            {{ count }}
        </span>
    </Link>
</template>
