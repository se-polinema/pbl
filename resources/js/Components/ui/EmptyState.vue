<script setup>
defineProps({
    icon: { type: [Object, Function], default: null },
    title: { type: String, required: true },
    description: { type: String, default: '' },
    level: { type: Number, default: 3 },
});
</script>

<template>
    <div class="px-4 py-6 text-center">
        <component :is="icon" v-if="icon" :size="20" class="mx-auto mb-2 text-subtle" aria-hidden="true" />
        <component :is="`h${level}`" class="text-sm font-semibold text-text">{{ title }}</component>
        <p v-if="description" class="mx-auto max-w-prose text-sm text-muted">{{ description }}</p>
        <div v-if="$slots.default" class="mt-3 flex justify-center gap-2"><slot /></div>
    </div>
</template>
