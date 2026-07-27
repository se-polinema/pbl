<script setup>
import { computed } from 'vue';
import { usePage, Link } from '@inertiajs/vue3';
import NavItem from '@/Components/NavItem.vue';
import ApplicationLogo from '@/Components/ApplicationLogo.vue';
import { visibleGroups } from '@/menu.js';

defineProps({
    variant: {
        type: String,
        default: 'desktop', // 'desktop' | 'drawer'
    },
});

defineEmits(['close']);

const page = usePage();
const roles = computed(() => page.props.auth?.roles ?? []);
const groups = computed(() => visibleGroups(roles.value));
</script>

<template>
    <div class="flex h-full flex-col bg-white dark:bg-gray-800">
        <!-- Brand header -->
        <div class="flex h-16 shrink-0 items-center justify-between border-b border-gray-100 px-4 dark:border-gray-700">
            <Link :href="route('dashboard')" class="flex items-center gap-2.5">
                <ApplicationLogo class="h-8 w-auto text-indigo-600" />
                <span class="text-base font-semibold tracking-tight text-gray-900 dark:text-white">
                    PBL Polinema
                </span>
            </Link>
            <!-- Close button (drawer only) -->
            <button
                v-if="variant === 'drawer'"
                @click="$emit('close')"
                class="rounded-md p-1.5 text-gray-400 hover:bg-gray-100 hover:text-gray-600 dark:hover:bg-gray-700 dark:hover:text-gray-200"
            >
                <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
                </svg>
            </button>
        </div>

        <!-- Navigation -->
        <nav class="flex-1 overflow-y-auto px-3 py-4 space-y-6">
            <div v-for="group in groups" :key="group.heading">
                <p class="mb-1.5 px-3 text-[11px] font-semibold uppercase tracking-widest text-gray-400 dark:text-gray-500">
                    {{ group.heading }}
                </p>
                <div class="space-y-0.5">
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
        <div
            v-if="variant === 'drawer'"
            class="border-t border-gray-100 px-4 py-4 dark:border-gray-700"
        >
            <p class="truncate text-sm font-medium text-gray-800 dark:text-gray-200">
                {{ page.props.auth?.user?.name }}
            </p>
            <p class="truncate text-xs text-gray-400">{{ page.props.auth?.user?.email }}</p>
        </div>
    </div>
</template>
