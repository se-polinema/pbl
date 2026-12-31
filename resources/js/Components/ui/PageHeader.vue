<script setup>
import Breadcrumbs from './Breadcrumbs.vue';

defineProps({
    title: { type: String, required: true },
    description: { type: String, default: '' },
    breadcrumbs: { type: Array, default: () => [] },
});
</script>

<template>
    <div>
        <Breadcrumbs v-if="breadcrumbs.length" :items="breadcrumbs" class="mb-1" />
        <div class="flex flex-wrap items-end justify-between gap-3">
            <div class="min-w-0">
                <h1 class="text-xl font-bold text-text">{{ title }}</h1>
                <p v-if="description" class="max-w-prose text-sm text-muted">{{ description }}</p>
            </div>
            <div v-if="$slots.actions" class="flex flex-wrap gap-2"><slot name="actions" /></div>
        </div>
    </div>
</template>
