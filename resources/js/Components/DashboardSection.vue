<script setup>
defineProps({
    title: { type: String, required: true },
});
</script>

<template>
    <div class="rounded-xl bg-white shadow-sm ring-1 ring-gray-900/5 dark:bg-gray-800 dark:ring-gray-700/50">
        <div class="border-b border-gray-100 px-5 py-4 dark:border-gray-700">
            <h3 class="text-sm font-semibold text-gray-800 dark:text-gray-100">{{ title }}</h3>
        </div>
        <div class="p-5">
            <slot />
        </div>
    </div>
</template>
