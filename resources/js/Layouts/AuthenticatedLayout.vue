<script setup>
import { ref, watch } from 'vue';
import { usePage, Link } from '@inertiajs/vue3';
import Sidebar from '@/Components/Sidebar.vue';
import Dropdown from '@/Components/Dropdown.vue';
import DropdownLink from '@/Components/DropdownLink.vue';
import NotificationBell from '@/Components/NotificationBell.vue';
import SemesterSelector from '@/Components/SemesterSelector.vue';
import ThemeToggle from '@/Components/ThemeToggle.vue';
import BottomNav from '@/Components/BottomNav.vue';
import { Menu } from '@lucide/vue';

const page = usePage();
const showSidebar = ref(false);

// Close mobile drawer on navigation
watch(() => page.url, () => { showSidebar.value = false; });
</script>

<template>
    <div class="min-h-screen bg-gray-50 dark:bg-gray-900 lg:flex">

        <!-- ── Desktop sidebar (fixed) ──────────────────────────────────── -->
        <aside class="hidden lg:fixed lg:inset-y-0 lg:z-40 lg:flex lg:w-64 lg:flex-col lg:border-r lg:border-gray-200 lg:dark:border-gray-700">
            <Sidebar variant="desktop" />
        </aside>

        <!-- ── Mobile sidebar backdrop ──────────────────────────────────── -->
        <Transition
            enter-active-class="transition-opacity duration-200"
            enter-from-class="opacity-0"
            enter-to-class="opacity-100"
            leave-active-class="transition-opacity duration-200"
            leave-from-class="opacity-100"
            leave-to-class="opacity-0"
        >
            <div
                v-if="showSidebar"
                class="fixed inset-0 z-40 bg-gray-900/60 lg:hidden"
                @click="showSidebar = false"
            />
        </Transition>

        <!-- ── Mobile sidebar drawer ────────────────────────────────────── -->
        <Transition
            enter-active-class="transition-transform duration-200 ease-out"
            enter-from-class="-translate-x-full"
            enter-to-class="translate-x-0"
            leave-active-class="transition-transform duration-200 ease-in"
            leave-from-class="translate-x-0"
            leave-to-class="-translate-x-full"
        >
            <aside
                v-if="showSidebar"
                class="fixed inset-y-0 left-0 z-50 w-72 lg:hidden"
            >
                <Sidebar variant="drawer" @close="showSidebar = false" />
            </aside>
        </Transition>

        <!-- ── Main content area ────────────────────────────────────────── -->
        <div class="flex min-w-0 flex-1 flex-col lg:pl-64">

            <!-- Topbar -->
            <header class="sticky top-0 z-30 flex h-16 shrink-0 items-center gap-3 border-b border-gray-200 bg-white/80 px-4 shadow-sm backdrop-blur-sm sm:px-6 dark:border-gray-700/60 dark:bg-gray-800/80">
                <!-- Hamburger (mobile only) -->
                <button
                    @click="showSidebar = true"
                    class="inline-flex items-center justify-center rounded-lg p-2 text-gray-500 transition hover:bg-gray-100 hover:text-gray-700 lg:hidden dark:text-gray-400 dark:hover:bg-gray-700 dark:hover:text-gray-200"
                >
                    <Menu :size="20" />
                </button>

                <!-- Page title (from #header slot) -->
                <div class="flex-1 truncate">
                    <slot name="header" />
                </div>

                <!-- Right cluster -->
                <div class="flex items-center gap-1">
                    <SemesterSelector />
                    <NotificationBell />
                    <ThemeToggle />

                    <!-- User dropdown -->
                    <Dropdown align="right" width="48">
                        <template #trigger>
                            <button
                                class="ml-1 flex items-center gap-2 rounded-lg px-2 py-1.5 text-sm font-medium text-gray-700 transition hover:bg-gray-100 dark:text-gray-300 dark:hover:bg-gray-700"
                            >
                                <!-- Avatar / initials -->
                                <span class="flex h-7 w-7 shrink-0 items-center justify-center rounded-full bg-indigo-100 text-xs font-semibold text-indigo-700 dark:bg-indigo-500/20 dark:text-indigo-300">
                                    {{ $page.props.auth.user?.name?.charAt(0)?.toUpperCase() ?? '?' }}
                                </span>
                                <span class="hidden max-w-[120px] truncate sm:block">
                                    {{ $page.props.auth.user?.name }}
                                </span>
                                <svg class="h-4 w-4 shrink-0 text-gray-400" viewBox="0 0 20 20" fill="currentColor">
                                    <path fill-rule="evenodd" d="M5.293 7.293a1 1 0 011.414 0L10 10.586l3.293-3.293a1 1 0 111.414 1.414l-4 4a1 1 0 01-1.414 0l-4-4a1 1 0 010-1.414z" clip-rule="evenodd" />
                                </svg>
                            </button>
                        </template>
                        <template #content>
                            <div class="border-b border-gray-100 px-4 py-3 dark:border-gray-700">
                                <p class="truncate text-xs font-medium text-gray-800 dark:text-gray-200">
                                    {{ $page.props.auth.user?.name }}
                                </p>
                                <p class="truncate text-xs text-gray-400">
                                    {{ $page.props.auth.user?.email }}
                                </p>
                            </div>
                            <DropdownLink :href="route('profile.edit')">Profile</DropdownLink>
                            <DropdownLink :href="route('logout')" method="post" as="button">
                                Log Out
                            </DropdownLink>
                        </template>
                    </Dropdown>
                </div>
            </header>

            <!-- Page content — extra bottom padding on mobile to clear the bottom nav bar -->
            <main class="flex-1 pb-16 lg:pb-0">
                <slot />
            </main>
        </div>

        <!-- Mobile bottom navigation bar -->
        <BottomNav @open-menu="showSidebar = true" />
    </div>
</template>
