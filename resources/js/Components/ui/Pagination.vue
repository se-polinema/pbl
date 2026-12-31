<script setup>
import { Link } from '@inertiajs/vue3';
import { paginationLabel } from '@/lib/paginationLabel';

defineProps({
    links: { type: Array, required: true }, // Laravel paginator links
    label: { type: String, default: 'Pagination' },
});

const base = 'focus-ring inline-flex h-8 min-w-8 items-center justify-center rounded border px-2.5 text-sm tabular-nums touch:h-11 touch:min-w-11';
</script>

<template>
    <nav v-if="links.length > 3" :aria-label="label">
        <ul class="flex flex-wrap gap-1">
            <li v-for="(link, index) in links" :key="index">
                <Link v-if="link.url" :href="link.url" preserve-scroll :aria-current="link.active ? 'page' : undefined" :class="[base, link.active ? 'border-accent bg-accent font-semibold text-accent-contrast' : 'border-border-strong bg-surface text-text hover:bg-surface-sunken']">
                    {{ paginationLabel(link.label) }}
                </Link>
                <span v-else aria-disabled="true" :class="[base, 'border-border text-subtle']">{{ paginationLabel(link.label) }}</span>
            </li>
        </ul>
    </nav>
</template>
