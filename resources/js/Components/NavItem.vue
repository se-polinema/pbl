<script setup>
import { Link, usePage } from '@inertiajs/vue3';
import { computed } from 'vue';
import { isCurrent } from '@/menu.js';

const props = defineProps({
    item: { type: Object, required: true }, // from menu.js
});

const page = usePage();
// page.url is read so that the state follows Inertia visits.
const isActive = computed(() => page.url && isCurrent(props.item));
const count = computed(() => (props.item.badge ? page.props.auth?.[props.item.badge] : 0));
</script>

<template>
    <Link
        :href="route(item.routeName)"
        :aria-current="isActive ? 'page' : undefined"
        :class="[
            'focus-ring flex h-9 items-center gap-2.5 rounded px-2.5 text-sm touch:h-11',
            isActive
                ? 'bg-accent-subtle font-semibold text-accent'
                : 'text-muted hover:bg-surface-sunken hover:text-text',
        ]"
    >
        <component :is="item.icon" :size="18" class="shrink-0" aria-hidden="true" />
        <span class="min-w-0 truncate">{{ item.label }}</span>
        <span v-if="count" class="ml-auto rounded-sm bg-warning-subtle px-1.5 text-xs font-bold tabular-nums text-warning-text">
            {{ count }}<span class="sr-only"> waiting</span>
        </span>
    </Link>
</template>
