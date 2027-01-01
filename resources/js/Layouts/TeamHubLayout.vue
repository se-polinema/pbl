<script setup>
/* The header and tabs shared by a team's pages; `hub` comes from App\Support\TeamHub. */
import { computed, onMounted, ref } from 'vue';
import { Link, usePage } from '@inertiajs/vue3';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { PageHeader, StatusBadge, Tabs } from '@/Components/ui';

const props = defineProps({
    hub: { type: Object, required: true },
});

const page = usePage();
const path = (href) => new URL(href, 'http://x').pathname;
const current = (href) => path(href) === page.url.split('?')[0];

const pages = computed(() => props.hub.tabs.find((tab) => tab.key === props.hub.tab)?.pages ?? []);
const description = computed(() => [
    props.hub.team.class ? `Class ${props.hub.team.class}` : 'No class',
    props.hub.team.project ?? 'No project yet',
].join(' · '));

// On a phone the tabs scroll sideways; bring the current one into view.
const tabs = ref(null);
onMounted(() => tabs.value?.querySelector('[aria-current="page"]')?.scrollIntoView({ block: 'nearest', inline: 'center' }));
</script>

<template>
    <AuthenticatedLayout>
        <template #header><p class="truncate text-base font-semibold text-text">Team</p></template>

        <div class="space-y-4 px-4 py-4 lg:px-6 lg:py-6">
            <PageHeader :title="hub.team.name" :description="description">
                <template #actions><StatusBadge domain="team" :value="hub.team.status" /></template>
            </PageHeader>

            <div ref="tabs"><Tabs label="Team" :tabs="hub.tabs" :model-value="hub.tab" /></div>

            <nav v-if="pages.length > 1" aria-label="Section" class="flex flex-wrap gap-1">
                <Link
                    v-for="entry in pages"
                    :key="entry.href"
                    :href="entry.href"
                    :aria-current="current(entry.href) ? 'page' : undefined"
                    :class="['focus-ring inline-flex h-8 items-center rounded border px-3 text-sm touch:h-11', current(entry.href) ? 'border-accent bg-accent-subtle font-semibold text-accent' : 'border-border-strong text-text hover:bg-surface-sunken']"
                >
                    {{ entry.label }}
                </Link>
            </nav>

            <slot />
        </div>
    </AuthenticatedLayout>
</template>
