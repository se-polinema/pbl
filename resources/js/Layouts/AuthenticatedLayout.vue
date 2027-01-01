<script setup>
import { computed, ref, watch } from 'vue';
import { usePage } from '@inertiajs/vue3';
import Sidebar from '@/Components/Sidebar.vue';
import NotificationBell from '@/Components/NotificationBell.vue';
import SemesterSelector from '@/Components/SemesterSelector.vue';
import ThemeToggle from '@/Components/ThemeToggle.vue';
import BottomBar from '@/Components/BottomBar.vue';
import TextSizeControl from '@/Components/TextSizeControl.vue';
import { Alert, Avatar, Drawer, DropdownMenu } from '@/Components/ui';
import { ChevronDown, LogOut, User } from '@lucide/vue';

const page = usePage();
const showSidebar = ref(false);

const user = computed(() => page.props.auth.user);
const userItems = [
    { label: 'Profile', href: route('profile.edit'), icon: User },
    { label: 'Log Out', href: route('logout'), method: 'post', icon: LogOut },
];

// Close the mobile drawer on navigation
watch(() => page.url, () => { showSidebar.value = false; });
</script>

<template>
    <div class="min-h-screen bg-canvas lg:flex">
        <!-- Desktop sidebar (fixed) -->
        <aside class="hidden lg:fixed lg:inset-y-0 lg:z-40 lg:flex lg:w-60 lg:flex-col lg:border-r lg:border-border">
            <Sidebar variant="desktop" />
        </aside>

        <!-- Below 1024px: the whole menu as a bottom sheet, opened from the bottom bar (PRD-07 NAV-25) -->
        <Drawer v-model:open="showSidebar" title="Menu">
            <Sidebar variant="drawer" @close="showSidebar = false" />
        </Drawer>

        <div class="flex min-w-0 flex-1 flex-col lg:pl-60">
            <header class="sticky top-0 z-30 flex h-14 shrink-0 items-center gap-2 border-b border-border bg-surface px-4 lg:px-6">
                <!-- Page title (from #header slot). Pages not yet migrated set their own
                     colors, some without a dark variant, so the token color wins here. -->
                <div class="min-w-0 flex-1 truncate [&_h2]:!text-base [&_h2]:!text-text">
                    <slot name="header" />
                </div>

                <div class="flex items-center gap-1">
                    <SemesterSelector />
                    <NotificationBell />
                    <!-- On a phone these two are in the menu sheet. -->
                    <div class="hidden gap-1 lg:flex">
                        <TextSizeControl />
                        <ThemeToggle />
                    </div>

                    <DropdownMenu :items="userItems">
                        <template #trigger>
                            <button
                                type="button"
                                class="focus-ring inline-flex h-9 items-center gap-2 rounded px-1.5 text-sm font-semibold text-text hover:bg-surface-sunken touch:h-11"
                            >
                                <span aria-hidden="true" class="flex"><Avatar :name="user?.name ?? '?'" size="sm" /></span>
                                <span class="hidden max-w-[12rem] truncate md:block">{{ user?.name }}</span>
                                <span class="sr-only">Account menu</span>
                                <ChevronDown :size="14" class="shrink-0 text-muted" aria-hidden="true" />
                            </button>
                        </template>
                        <template #header>
                            <div class="mb-1 border-b border-border px-2 py-1.5">
                                <p class="max-w-56 truncate font-semibold">{{ user?.name }}</p>
                                <p class="max-w-56 truncate text-xs text-muted">{{ user?.email }}</p>
                            </div>
                        </template>
                    </DropdownMenu>
                </div>
            </header>

            <main class="flex-1 pb-[calc(4.5rem+env(safe-area-inset-bottom))] lg:pb-0">
                <div v-if="page.props.closedTerm" class="px-4 pt-4 lg:px-6">
                    <Alert tone="warning">{{ page.props.closedTerm }} is closed. You can read and export it, but nothing in it can be changed.</Alert>
                </div>
                <slot />
            </main>
        </div>

        <BottomBar :menu-open="showSidebar" @open-menu="showSidebar = true" />
    </div>
</template>
