<script setup>
import { computed, ref } from 'vue';
import { Head, router, useForm, usePage } from '@inertiajs/vue3';
import TeamHubLayout from '@/Layouts/TeamHubLayout.vue';
import EvidenceList from '@/Components/Logbook/EvidenceList.vue';
import ReviewActions from '@/Components/Logbook/ReviewActions.vue';
import { Alert, Button, EmptyState, Field, Input, Pagination, Panel, Select, StatusBadge, Textarea } from '@/Components/ui';

const props = defineProps({
    hub: { type: Object, required: true },
    team: { type: Object, required: true },
    logbooks: { type: Object, required: true },
    milestones: { type: Array, required: true },
    teammateStatuses: { type: Array, default: () => [] },
    can: { type: Object, required: true },
});

const page = usePage();
const refused = computed(() => page.props.errors?.logbook);

const form = useForm({ milestone_id: undefined, week: '', hours: '', activity: '' });
const milestoneOptions = computed(() => props.milestones.map((m) => ({ value: m.id, label: m.label })));
const milestoneName = (id) => props.milestones.find((m) => m.id === id)?.label;
const add = () => form.post(route('logbooks.store', props.team.id), { preserveScroll: true, onSuccess: () => form.reset() });

const EVIDENCE = [
    { value: 'url', label: 'Link' },
    { value: 'git_commit', label: 'Git commit' },
    { value: 'task_ref', label: 'Task' },
];
const attaching = ref(null); // the entry whose evidence form is open
const evidence = useForm({ type: 'url', ref: '' });
function attach(id) {
    evidence.reset();
    evidence.clearErrors();
    attaching.value = attaching.value === id ? null : id;
}
const addEvidence = (id) => evidence
    .transform((data) => ({ ...data, commit_hash: data.type === 'git_commit' ? data.ref : null }))
    .post(route('logbooks.evidence', id), { preserveScroll: true, onSuccess: () => evidence.reset('ref') });

const submit = (id) => router.post(route('logbooks.submit', id), {}, { preserveScroll: true });

const draft = (logbook) => logbook.can.update && logbook.status === 'draft';
const evidencesOf = (logbook) => logbook.evidences.map((e) => ({ id: e.id, type: e.type, ref: e.ref ?? e.commit_hash, status: e.verification_status }));
const title = (logbook) => [`Week ${logbook.week}`, props.can.create ? null : logbook.user?.name].filter(Boolean).join(', ');
</script>

<template>
    <Head :title="`Logbook of ${hub.team.name}`" />

    <TeamHubLayout :hub="hub">
        <Alert v-if="refused" tone="danger" title="Not saved">{{ refused }}</Alert>

        <Panel v-if="can.create" title="New entry">
            <form class="grid grid-cols-2 gap-3 md:grid-cols-4" @submit.prevent="add">
                <Field label="Milestone" class="col-span-2" :error="form.errors.milestone_id" required>
                    <Select v-model="form.milestone_id" :options="milestoneOptions" placeholder="Choose a milestone" />
                </Field>
                <Field label="Week" :error="form.errors.week" required>
                    <Input v-model="form.week" type="number" min="1" max="16" required />
                </Field>
                <Field label="Hours" :error="form.errors.hours" required>
                    <Input v-model="form.hours" type="number" min="0.5" max="24" step="0.5" required />
                </Field>
                <Field label="What you did" class="col-span-2 md:col-span-4" :error="form.errors.activity" required>
                    <Textarea v-model="form.activity" :rows="3" required />
                </Field>
                <div class="col-span-2 md:col-span-4">
                    <Button type="submit" variant="primary" :loading="form.processing" :disabled="!form.milestone_id">Add entry</Button>
                </div>
            </form>
        </Panel>

        <Panel title="Entries" padding="none">
            <EmptyState v-if="!logbooks.data.length" title="No entries yet" />
            <ul v-else class="divide-y divide-border">
                <li v-for="logbook in logbooks.data" :key="logbook.id" class="space-y-2 px-4 py-3">
                    <div class="flex flex-wrap items-center gap-2 text-sm">
                        <h3 class="font-semibold text-text">{{ title(logbook) }}</h3>
                        <StatusBadge domain="logbook" :value="logbook.status" />
                        <span class="tabular-nums text-muted">{{ Number(logbook.hours) }} hours<template v-if="milestoneName(logbook.milestone_id)">, {{ milestoneName(logbook.milestone_id) }}</template></span>
                    </div>
                    <p class="max-w-prose whitespace-pre-line break-words text-sm text-text">{{ logbook.activity }}</p>
                    <Alert v-if="logbook.status === 'rejected'" tone="warning" title="Rejected">{{ logbook.rejection_reason }}</Alert>
                    <EvidenceList :evidences="evidencesOf(logbook)" />

                    <template v-if="draft(logbook)">
                        <div class="flex flex-wrap items-center gap-2">
                            <Button variant="primary" :disabled="!logbook.evidences.length" :aria-label="`Submit week ${logbook.week}`" @click="submit(logbook.id)">Submit</Button>
                            <Button :aria-expanded="attaching === logbook.id" :aria-label="`Add evidence to week ${logbook.week}`" @click="attach(logbook.id)">Add evidence</Button>
                            <p v-if="!logbook.evidences.length" class="text-xs text-muted">Add evidence before you submit.</p>
                        </div>
                        <form v-if="attaching === logbook.id" class="flex flex-wrap items-end gap-2" @submit.prevent="addEvidence(logbook.id)">
                            <Field label="Kind" class="w-36">
                                <Select v-model="evidence.type" :options="EVIDENCE" />
                            </Field>
                            <Field label="Link, commit hash or task" class="min-w-56 flex-1" :error="evidence.errors.ref ?? evidence.errors.commit_hash">
                                <Input v-model="evidence.ref" required />
                            </Field>
                            <Button type="submit" :loading="evidence.processing">Attach</Button>
                        </form>
                    </template>

                    <ReviewActions v-if="logbook.can.review && logbook.status === 'submitted'" :logbook-id="logbook.id" :subject="`week ${logbook.week} of ${logbook.user?.name}`" />
                </li>
            </ul>
        </Panel>

        <Pagination :links="logbooks.links" />

        <Panel v-if="teammateStatuses.length" title="Teammates" description="Their weeks and status; the text is theirs and their lecturers'." padding="none">
            <ul class="divide-y divide-border">
                <li v-for="(entry, index) in teammateStatuses" :key="index" class="flex min-h-9 items-center gap-3 px-4 py-1 text-sm">
                    <span class="min-w-0 flex-1 text-text">{{ entry.name }}</span>
                    <span class="tabular-nums text-muted">Week {{ entry.week }}</span>
                    <StatusBadge domain="logbook" :value="entry.status" />
                </li>
            </ul>
        </Panel>
    </TeamHubLayout>
</template>
