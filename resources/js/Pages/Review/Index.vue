<script setup>
import { computed, ref } from 'vue';
import { Head, Link, router } from '@inertiajs/vue3';
import { ChevronDown, ChevronRight } from '@lucide/vue';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import EvidenceList from '@/Components/Logbook/EvidenceList.vue';
import ReviewActions from '@/Components/Logbook/ReviewActions.vue';
import { EmptyState, Field, PageHeader, Pagination, Panel, Select, StatusBadge, Tabs } from '@/Components/ui';

const props = defineProps({
    filters: { type: Object, required: true }, // { type, class }
    counts: { type: Object, required: true },
    classes: { type: Array, default: () => [] },
    groups: { type: Array, default: () => [] },
    links: { type: Array, default: () => [] },
});

const TYPES = [
    { key: null, label: 'All', count: 'total' },
    { key: 'logbooks', label: 'Logbooks', count: 'logbooks' },
    { key: 'deliverables', label: 'Deliverables', count: 'deliverables' },
    { key: 'gates', label: 'Gates', count: 'gates' },
];

const url = (type, classId) => route('review.index', {
    ...(type ? { type } : {}),
    ...(classId ? { class: classId } : {}),
});

const tabs = computed(() => TYPES.map((t) => ({ key: t.key ?? 'all', label: t.label, count: props.counts[t.count], href: url(t.key, props.filters.class) })));

const classOptions = computed(() => [{ value: 'all', label: 'All classes' }, ...props.classes.map((c) => ({ value: c.id, label: c.name }))]);
const chosenClass = computed({
    get: () => props.filters.class ?? 'all',
    set: (value) => router.get(url(props.filters.type, value === 'all' ? null : value), {}, { preserveScroll: true }),
});

const open = ref(new Set());
function toggle(id) {
    open.value.has(id) ? open.value.delete(id) : open.value.add(id);
}

const linkClass = 'focus-ring inline-flex items-center rounded font-semibold text-accent underline-offset-2 hover:underline touch:min-h-11';
</script>

<template>
    <Head title="Review queue" />

    <AuthenticatedLayout>
        <div class="space-y-4 px-4 py-4 lg:px-6 lg:py-6">
            <PageHeader title="Review queue" description="Logbooks, deliverables and gates waiting in the classes you teach, oldest first." />

            <Tabs label="Type of work" :tabs="tabs" :model-value="filters.type ?? 'all'" />

            <Field label="Class" class="max-w-xs">
                <Select v-model="chosenClass" :options="classOptions" />
            </Field>

            <EmptyState v-if="!groups.length" title="Nothing is waiting for you" />

            <section v-for="group in groups" :key="group.class ?? 'none'" class="space-y-2" :aria-label="group.class ?? 'No class'">
                <h2 class="text-lg font-semibold text-text">{{ group.class ?? 'No class' }}</h2>

                <Panel v-for="team in group.teams" :key="team.id" :title="team.name" :level="3" padding="none">
                    <template #actions>
                        <Link :href="route('teams.show', team.id)" :class="[linkClass, 'text-sm']" :aria-label="`Open team ${team.name}`">Open team</Link>
                    </template>

                    <ul class="divide-y divide-border">
                        <li v-for="item in team.items" :key="item.id">
                            <template v-if="item.type === 'logbooks'">
                                <button
                                    type="button"
                                    class="focus-ring flex min-h-11 w-full items-center gap-2 px-4 py-1 text-left text-sm text-text hover:bg-accent-subtle focus-visible:-outline-offset-2"
                                    :aria-expanded="open.has(item.id)"
                                    @click="toggle(item.id)"
                                >
                                    <component :is="open.has(item.id) ? ChevronDown : ChevronRight" :size="16" class="shrink-0 text-muted" aria-hidden="true" />
                                    <span class="min-w-0 flex-1">Logbook week {{ item.week }}, {{ item.student }}</span>
                                    <span class="shrink-0 tabular-nums text-muted">{{ item.date }}</span>
                                </button>
                                <div v-if="open.has(item.id)" class="space-y-3 border-t border-border bg-surface-sunken px-4 py-3">
                                    <p class="max-w-prose whitespace-pre-line break-words text-sm text-text">{{ item.activity }}</p>
                                    <p class="text-xs text-muted">{{ item.hours }} hours<template v-if="item.milestone">, {{ item.milestone }}</template></p>
                                    <EvidenceList :evidences="item.evidences" />
                                    <ReviewActions :logbook-id="item.id" :subject="`week ${item.week} of ${item.student}`" />
                                </div>
                            </template>

                            <Link v-else :href="item.href" class="focus-ring flex min-h-11 flex-wrap items-center gap-2 px-4 py-1 text-sm text-text hover:bg-accent-subtle focus-visible:-outline-offset-2">
                                <span class="w-4 shrink-0" aria-hidden="true" />
                                <span class="min-w-0 flex-1 break-words">
                                    {{ item.type === 'deliverables' ? `Deliverable: ${item.title}` : `Gate: ${item.milestone}` }}
                                </span>
                                <StatusBadge v-if="item.type === 'deliverables'" domain="deliverable" :value="item.status" />
                                <span v-else class="text-xs text-muted">waiting since</span>
                                <span class="shrink-0 tabular-nums text-muted">{{ item.date }}</span>
                            </Link>
                        </li>
                    </ul>
                </Panel>
            </section>

            <Pagination :links="links" />
        </div>
    </AuthenticatedLayout>
</template>
