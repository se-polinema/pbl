<script setup>
import { useId } from 'vue';

defineProps({
    title: { type: String, default: '' },
    description: { type: String, default: '' },
    level: { type: Number, default: 2 },
    padding: { type: String, default: 'default' }, // default, or none for tables
});
const id = useId();
</script>

<template>
    <section class="min-w-0 rounded-md border border-border bg-surface" :aria-labelledby="title ? id : undefined">
        <header v-if="title || $slots.actions" class="flex flex-wrap items-start justify-between gap-2 border-b border-border px-4 py-3">
            <div class="min-w-0">
                <component :is="`h${level}`" v-if="title" :id="id" class="text-lg font-semibold text-text">{{ title }}</component>
                <p v-if="description" class="max-w-prose text-xs text-muted">{{ description }}</p>
            </div>
            <div v-if="$slots.actions" class="flex flex-wrap gap-2"><slot name="actions" /></div>
        </header>
        <div :class="padding === 'none' ? '' : 'p-4'"><slot /></div>
    </section>
</template>
