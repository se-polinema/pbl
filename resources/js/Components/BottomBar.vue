<script setup>
/* The navigation below 1024px: four pages of the viewer's role and the menu. */
import { computed } from 'vue';
import { Link, usePage } from '@inertiajs/vue3';
import { Menu } from '@lucide/vue';
import { isCurrent, primaryItems } from '@/menu.js';

defineProps({
    menuOpen: { type: Boolean, default: false },
});

defineEmits(['open-menu']);

const page = usePage();
const items = computed(() => primaryItems(page.props.auth?.roles ?? [], page.props.auth?.can ?? {}));

const cell = 'focus-ring flex min-h-14 min-w-0 flex-1 flex-col items-center justify-center gap-0.5 px-1 text-xs font-semibold focus-visible:-outline-offset-2';
const state = (active) => (active ? 'bg-accent-subtle text-accent' : 'text-muted hover:text-text');
</script>

<template>
    <nav
        aria-label="Primary"
        class="fixed inset-x-0 bottom-0 z-30 flex border-t border-border bg-surface pb-[env(safe-area-inset-bottom)] lg:hidden"
    >
        <Link
            v-for="item in items"
            :key="item.routeName"
            :href="route(item.routeName)"
            :aria-current="page.url && isCurrent(item) ? 'page' : undefined"
            :class="[cell, state(page.url && isCurrent(item))]"
        >
            <span class="relative">
                <component :is="item.icon" :size="20" aria-hidden="true" />
                <span v-if="item.badge && page.props.auth?.[item.badge]" class="absolute -top-1 left-3 rounded-sm bg-warning-subtle px-1 text-xs font-bold leading-4 tabular-nums text-warning-text">
                    {{ page.props.auth[item.badge] }}<span class="sr-only"> waiting</span>
                </span>
            </span>
            <span class="max-w-full truncate">{{ item.short ?? item.label }}</span>
        </Link>
        <button type="button" aria-haspopup="dialog" :aria-expanded="menuOpen" :class="[cell, state(menuOpen)]" @click="$emit('open-menu')">
            <Menu :size="20" aria-hidden="true" />
            <span>Menu</span>
        </button>
    </nav>
</template>
