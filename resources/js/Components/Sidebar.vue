<script setup>
import { computed } from 'vue';
import { usePage, Link } from '@inertiajs/vue3';
import NavItem from '@/Components/NavItem.vue';
import ApplicationLogo from '@/Components/ApplicationLogo.vue';
import { visibleGroups } from '@/menu.js';
import { X } from '@lucide/vue';

defineProps({
    variant: {
        type: String,
        default: 'desktop', // 'desktop' | 'drawer'
    },
});

defineEmits(['close']);

const page = usePage();
const groups = computed(() => visibleGroups(page.props.auth?.can ?? {}));
</script>

<template>
    <div class="flex h-full flex-col bg-surface">
        <!-- Brand header -->
        <div class="flex h-14 shrink-0 items-center justify-between border-b border-border px-4">
            <Link :href="route('dashboard')" class="focus-ring flex items-center gap-2.5 rounded">
                <ApplicationLogo class="h-6 w-6 text-accent" />
                <span class="text-base font-semibold text-text">PBL Polinema</span>
            </Link>
            <button
                v-if="variant === 'drawer'"
                type="button"
                aria-label="Close menu"
                class="focus-ring inline-flex h-11 w-11 items-center justify-center rounded text-muted hover:bg-surface-sunken hover:text-text"
                @click="$emit('close')"
            >
                <X :size="20" aria-hidden="true" />
            </button>
        </div>

        <nav aria-label="Main" class="flex-1 space-y-4 overflow-y-auto px-2 py-3">
            <div v-for="group in groups" :key="group.heading">
                <p class="mb-1 px-2.5 text-xs font-semibold uppercase tracking-wide text-muted">
                    {{ group.heading }}
                </p>
                <div class="space-y-px">
                    <NavItem
                        v-for="item in group.items"
                        :key="item.routeName"
                        :label="item.label"
                        :routeName="item.routeName"
                        :icon="item.icon"
                        @click="variant === 'drawer' && $emit('close')"
                    />
                </div>
            </div>
        </nav>

        <!-- Footer: user info (drawer only) -->
        <div v-if="variant === 'drawer'" class="border-t border-border px-4 py-3">
            <p class="truncate text-sm font-semibold text-text">{{ page.props.auth?.user?.name }}</p>
            <p class="truncate text-xs text-muted">{{ page.props.auth?.user?.email }}</p>
        </div>
    </div>
</template>
