<script setup>
import { Head, Link } from '@inertiajs/vue3';
import TeamHubLayout from '@/Layouts/TeamHubLayout.vue';
import { EmptyState, Panel, StatusBadge } from '@/Components/ui';

defineProps({
    hub: { type: Object, required: true },
    milestones: { type: Array, required: true },
});

const LINKS = { milestone: 'Gate and feedback', peer: '360 assessment', defense: 'Defense', expo: 'Expo feedback' };
const linksOf = (milestone) => Object.entries(LINKS)
    .filter(([key]) => milestone.links[key])
    .map(([key, label]) => ({ key, label, href: milestone.links[key] }));
</script>

<template>
    <Head :title="`Milestones of ${hub.team.name}`" />

    <TeamHubLayout :hub="hub">
        <Panel title="Milestones" padding="none">
            <EmptyState v-if="!milestones.length" title="This block has no milestones" />
            <ul v-else class="divide-y divide-border">
                <li v-for="milestone in milestones" :key="milestone.id" class="px-4 py-2 text-sm">
                    <div class="flex flex-wrap items-center gap-2">
                        <h3 class="font-semibold text-text">{{ milestone.label }}</h3>
                        <StatusBadge domain="milestone" :value="milestone.status" />
                        <span class="tabular-nums text-muted">Due {{ milestone.due }}</span>
                    </div>
                    <p v-if="milestone.gate || milestone.deliverable" class="mt-1 flex flex-wrap items-center gap-x-3 gap-y-1 text-muted">
                        <span v-if="milestone.gate" class="inline-flex items-center gap-1">Gate <StatusBadge domain="gate" :value="milestone.gate" /></span>
                        <span v-if="milestone.deliverable" class="inline-flex items-center gap-1">Deliverable <StatusBadge domain="deliverable" :value="milestone.deliverable" /></span>
                    </p>
                    <ul class="flex flex-wrap gap-x-4">
                        <li v-for="item in linksOf(milestone)" :key="item.key">
                            <Link :href="item.href" :aria-label="`${item.label}, ${milestone.label}`" class="focus-ring inline-flex min-h-8 items-center rounded font-semibold text-accent underline-offset-2 hover:underline touch:min-h-11">{{ item.label }}</Link>
                        </li>
                    </ul>
                </li>
            </ul>
        </Panel>
    </TeamHubLayout>
</template>
