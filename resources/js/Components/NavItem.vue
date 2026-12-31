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
        :aria-current="isActive ? 'page' : undefined"
        :class="[
            'focus-ring flex h-9 items-center gap-2.5 rounded px-2.5 text-sm touch:h-11',
            isActive
                ? 'bg-accent-subtle font-semibold text-accent'
                : 'text-muted hover:bg-surface-sunken hover:text-text',
        ]"
    >
        <component :is="icon" :size="18" class="shrink-0" aria-hidden="true" />
        <span>{{ label }}</span>
    </Link>
</template>
