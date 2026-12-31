<script setup>
import { computed } from 'vue';
import { usePage, Link } from '@inertiajs/vue3';
import NavItem from '@/Components/NavItem.vue';
import ApplicationLogo from '@/Components/ApplicationLogo.vue';
import { visibleGroups } from '@/menu.js';
import { Moon, Sun, X } from '@lucide/vue';
import { useTheme } from '@/composables/useTheme.js';
import { useTextSize } from '@/composables/useTextSize.js';
import { TEXT_SIZES } from '@/lib/textSize.js';

defineProps({
    variant: {
        type: String,
        default: 'desktop', // 'desktop' | 'drawer'
    },
});

defineEmits(['close']);

const page = usePage();
const { theme, toggleTheme } = useTheme();
const { textSize, setTextSize } = useTextSize();
const groups = computed(() => visibleGroups(page.props.auth?.can ?? {}));
</script>

<template>
    <div :class="['flex flex-col bg-surface', variant === 'drawer' ? 'min-h-0 rounded-t-md' : 'h-full']">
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

        <div class="min-h-0 flex-1 overflow-y-auto">
            <nav aria-label="Main" class="space-y-4 px-2 py-3">
                <div v-for="group in groups" :key="group.heading">
                    <p class="mb-1 px-2.5 text-xs font-semibold uppercase tracking-wide text-muted">
                        {{ group.heading }}
                    </p>
                    <div :class="variant === 'drawer' ? 'grid grid-cols-2 gap-1' : 'space-y-px'">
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

            <!-- Sheet only: the settings the top bar has no room for on a phone. -->
            <div v-if="variant === 'drawer'" class="space-y-3 border-t border-border px-4 py-3">
                <div role="group" aria-label="Text size">
                    <p class="mb-1 text-xs font-semibold uppercase tracking-wide text-muted">Text size</p>
                    <div class="flex flex-wrap gap-1">
                        <button
                            v-for="size in TEXT_SIZES"
                            :key="size.key"
                            type="button"
                            :aria-pressed="size.key === textSize"
                            :class="['focus-ring min-h-11 flex-1 rounded border px-2 text-sm', size.key === textSize ? 'border-accent bg-accent-subtle font-semibold text-accent' : 'border-border-strong text-text']"
                            @click="setTextSize(size.key)"
                        >
                            {{ size.label }}
                        </button>
                    </div>
                </div>
                <button type="button" class="focus-ring flex min-h-11 w-full items-center gap-2.5 rounded px-2.5 text-sm text-text hover:bg-surface-sunken" @click="toggleTheme">
                    <component :is="theme === 'dark' ? Sun : Moon" :size="18" aria-hidden="true" />
                    {{ theme === 'dark' ? 'Switch to light mode' : 'Switch to dark mode' }}
                </button>
                <div class="border-t border-border pt-3">
                    <p class="truncate text-sm font-semibold text-text">{{ page.props.auth?.user?.name }}</p>
                    <p class="truncate text-xs text-muted">{{ page.props.auth?.user?.email }}</p>
                </div>
            </div>
        </div>
    </div>
</template>
