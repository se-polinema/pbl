<script setup>
defineProps({
    label:    { type: String,  required: true },
    value:    { type: [String, Number], required: true },
    icon:     { type: [Object, Function], required: true },
    color:    { type: String, default: 'indigo' }, // indigo | green | amber | red | blue
    sub:      { type: String, default: null },
    href:     { type: String, default: null },
});

const colorMap = {
    indigo: 'bg-indigo-50 text-indigo-600 dark:bg-indigo-500/10 dark:text-indigo-400',
    green:  'bg-green-50  text-green-600  dark:bg-green-500/10  dark:text-green-400',
    amber:  'bg-amber-50  text-amber-600  dark:bg-amber-500/10  dark:text-amber-400',
    red:    'bg-red-50    text-red-600    dark:bg-red-500/10    dark:text-red-400',
    blue:   'bg-blue-50   text-blue-600   dark:bg-blue-500/10   dark:text-blue-400',
};
</script>

<template>
    <component
        :is="href ? 'a' : 'div'"
        :href="href ?? undefined"
        :class="[
            'rounded-xl bg-white p-5 shadow-sm ring-1 ring-gray-900/5 dark:bg-gray-800 dark:ring-gray-700/50',
            href ? 'cursor-pointer transition hover:shadow-md hover:ring-indigo-200 dark:hover:ring-indigo-500/30' : '',
        ]"
    >
        <div class="flex items-start justify-between gap-4">
            <div>
                <p class="text-sm font-medium text-gray-500 dark:text-gray-400">{{ label }}</p>
                <p class="mt-1 text-3xl font-bold tracking-tight text-gray-900 dark:text-white">
                    {{ value }}
                </p>
                <p v-if="sub" class="mt-0.5 text-xs text-gray-500 dark:text-gray-400">{{ sub }}</p>
            </div>
            <div :class="['flex h-12 w-12 shrink-0 items-center justify-center rounded-xl', colorMap[color] ?? colorMap.indigo]">
                <component :is="icon" :size="22" />
            </div>
        </div>
    </component>
</template>
