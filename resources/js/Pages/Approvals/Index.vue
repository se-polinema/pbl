<script setup>
import { computed, reactive, ref } from 'vue';
import { Head, Link, router, usePage } from '@inertiajs/vue3';
import { ChevronDown, ChevronRight } from '@lucide/vue';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Alert, Button, EmptyState, Field, PageHeader, Pagination, Panel, Select, Tabs, Textarea } from '@/Components/ui';
import { useConfirm } from '@/composables/useConfirm';
import { APPROVAL_TYPES } from '@/lib/approvals';

const props = defineProps({
    filters: { type: Object, required: true }, // { type, class }
    counts: { type: Object, required: true },
    classes: { type: Array, default: () => [] },
    items: { type: Array, default: () => [] },
    links: { type: Array, default: () => [] },
});

const page = usePage();
const ask = useConfirm();

const url = (type, classId) => route('approvals.index', {
    ...(type ? { type } : {}),
    ...(classId ? { class: classId } : {}),
});

const tabs = computed(() => [
    { key: 'all', label: 'All', count: props.counts.total, href: url(null, props.filters.class) },
    ...APPROVAL_TYPES.map((t) => ({ key: t.key, label: t.label, count: props.counts[t.key], href: url(t.key, props.filters.class) })),
]);

const classOptions = computed(() => [{ value: 'all', label: 'All classes' }, ...props.classes.map((c) => ({ value: c.id, label: c.name }))]);
const chosenClass = computed({
    get: () => props.filters.class ?? 'all',
    set: (value) => router.get(url(props.filters.type, value === 'all' ? null : value), {}, { preserveScroll: true }),
});

const groups = computed(() => APPROVAL_TYPES
    .map((t) => ({ ...t, items: props.items.filter((item) => item.type === t.key) }))
    .filter((group) => group.items.length));

const EXTRA = {
    proposals: (item) => [`Proposed by ${item.proposer}`, item.date].filter(Boolean).join(', '),
    students: (item) => item.nim && `NIM ${item.nim}`,
    milestones: (item) => `Due ${item.date}`,
    defenses: (item) => item.milestone,
    verdicts: (item) => `Held ${item.date}`,
};
// The line under a title: where the item is, then what tells it apart.
const meta = (item) => {
    const where = [item.type === 'classes' ? null : item.class?.name, item.block.name].filter(Boolean).join(', ');

    return [where, EXTRA[item.type]?.(item)].filter(Boolean).join('. ');
};

const busy = ref(null);
const send = (key, address, data = {}) => {
    busy.value = key;
    router.post(address, data, { preserveScroll: true, preserveState: true, onFinish: () => { busy.value = null; } });
};

const open = ref(new Set());
const toggle = (key) => (open.value.has(key) ? open.value.delete(key) : open.value.add(key));

const notes = reactive({});
const decide = async (item, decision) => {
    if (decision === 'reject' && !await ask({ title: 'Reject proposal', message: `Reject "${item.title}"?`, confirmLabel: 'Reject', tone: 'danger' })) {
        return;
    }
    send(item.key, route(`proposals.${decision}`, item.proposalId), { reviewer_notes: notes[item.key] ?? '' });
};

const team = reactive({});
const reason = reactive({});
// An active team takes a member only with a reason.
const needsReason = (item) => !!item.teams.find((t) => t.value === team[item.key])?.needsReason;
// Who of the chosen team the student worked with before.
const historyOf = (item) => item.teams.find((t) => t.value === team[item.key])?.history ?? [];
const ready = (item) => !!team[item.key] && (!needsReason(item) || !!reason[item.key]?.trim());
const assign = (item) => send(item.key, route('teams.members.assign', team[item.key]), {
    user_id: item.userId,
    ...(needsReason(item) ? { reason: reason[item.key] } : {}),
});

const linkClass = 'focus-ring inline-flex items-center rounded text-sm font-semibold text-accent underline-offset-2 hover:underline touch:min-h-11';
const errors = computed(() => Object.values(page.props.errors ?? {}));
</script>

<template>
    <Head title="Approvals" />

    <AuthenticatedLayout>
        <div class="space-y-4 px-4 py-4 lg:px-6 lg:py-6">
            <PageHeader title="Approvals" description="What is waiting in the blocks you coordinate, in the term selected in the header." />

            <Alert v-if="page.props.flash?.success" :key="page.props.flash.success" tone="success">{{ page.props.flash.success }}</Alert>
            <Alert v-if="errors.length" tone="danger">
                <p v-for="error in errors" :key="error">{{ error }}</p>
            </Alert>

            <Tabs label="Type of work" :tabs="tabs" :model-value="filters.type ?? 'all'" />

            <Field label="Class" class="max-w-xs">
                <Select v-model="chosenClass" :options="classOptions" />
            </Field>

            <EmptyState v-if="!items.length" title="Nothing is waiting for you" />

            <Panel v-for="group in groups" :key="group.key" :title="group.label" :description="group.description" padding="none">
                <ul class="divide-y divide-border">
                    <li v-for="item in group.items" :key="item.key" class="px-4 py-2">
                        <div class="flex flex-wrap items-center justify-between gap-x-4 gap-y-2">
                            <div class="min-w-0 flex-1 basis-56 break-words">
                                <p class="text-sm font-semibold text-text">{{ item.title }}</p>
                                <p class="text-xs text-muted">{{ meta(item) }}</p>
                            </div>

                            <template v-if="item.type === 'proposals'">
                                <button type="button" :class="[linkClass, 'gap-1']" :aria-expanded="open.has(item.key)" :aria-label="`Decide on ${item.title}`" @click="toggle(item.key)">
                                    <component :is="open.has(item.key) ? ChevronDown : ChevronRight" :size="16" aria-hidden="true" />
                                    Decide
                                </button>
                            </template>

                            <template v-else-if="item.type === 'students'">
                                <form v-if="item.teams.length" class="flex flex-wrap items-center gap-2" @submit.prevent="assign(item)">
                                    <Select v-model="team[item.key]" :options="item.teams" :aria-label="`Team for ${item.title}`" placeholder="Choose a team" class="w-56 max-w-full" />
                                    <Button type="submit" variant="primary" :disabled="!ready(item)" :loading="busy === item.key" :aria-label="`Assign ${item.title} to the team`">Assign</Button>
                                    <ul v-if="historyOf(item).length" class="w-full text-sm text-muted">
                                        <li v-for="line in historyOf(item)" :key="line" class="break-words">Worked before with {{ line }}.</li>
                                    </ul>
                                    <Field v-if="needsReason(item)" :label="`Why ${item.title} joins an active team`" required class="w-full">
                                        <Textarea v-model="reason[item.key]" :rows="2" maxlength="500" />
                                    </Field>
                                </form>
                                <p v-else class="text-sm text-muted">
                                    No team of this class has room.
                                    <Link :href="route('teams.create', { block_id: item.block.id })" :class="linkClass">Create a team</Link>
                                </p>
                            </template>

                            <template v-else-if="item.type === 'milestones'">
                                <p v-if="item.unapproved" class="text-sm text-muted">
                                    {{ item.unapproved }} {{ item.unapproved === 1 ? 'team is' : 'teams are' }} not approved yet.
                                    <Link :href="item.href" :class="linkClass" :aria-label="`Open milestone: ${item.title}, ${item.block.name}`">Open milestone</Link>
                                </p>
                                <Button v-else variant="primary" :loading="busy === item.key" :aria-label="`${item.action === 'open' ? 'Open' : 'Close'} milestone: ${item.title}, ${item.block.name}`" @click="send(item.key, route(`milestones.${item.action}`, item.milestoneId))">
                                    {{ item.action === 'open' ? 'Open milestone' : 'Close milestone' }}
                                </Button>
                            </template>

                            <Link v-else :href="item.href" :class="linkClass" :aria-label="`${group.action}: ${item.title}, ${item.block.name}`">{{ group.action }}</Link>
                        </div>

                        <div v-if="item.type === 'proposals' && open.has(item.key)" class="mt-2 space-y-3 border-t border-border pt-3">
                            <p v-if="item.problem" class="max-w-prose whitespace-pre-line break-words text-sm text-text">{{ item.problem }}</p>
                            <p v-if="item.description" class="max-w-prose whitespace-pre-line break-words text-sm text-muted">{{ item.description }}</p>
                            <div v-if="item.asked.length" class="max-w-prose text-sm">
                                <p class="font-semibold text-text">Revision asked for before</p>
                                <p v-for="(note, i) in item.asked" :key="i" class="whitespace-pre-line break-words text-muted">{{ note }}</p>
                            </div>
                            <Link :href="item.href" :class="linkClass">Open project</Link>
                            <Field label="Note to the proposer" hint="Required to request a revision." class="max-w-xl">
                                <Textarea v-model="notes[item.key]" autosize />
                            </Field>
                            <div class="flex flex-wrap gap-2">
                                <Button variant="primary" :loading="busy === item.key" @click="decide(item, 'approve')">Approve</Button>
                                <Button :disabled="!notes[item.key]?.trim() || busy === item.key" @click="decide(item, 'revision')">Request revision</Button>
                                <Button variant="danger" :disabled="busy === item.key" @click="decide(item, 'reject')">Reject</Button>
                            </div>
                        </div>
                    </li>
                </ul>
            </Panel>

            <Pagination :links="links" />
        </div>
    </AuthenticatedLayout>
</template>
