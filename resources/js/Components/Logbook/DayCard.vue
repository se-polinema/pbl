<script setup>
/* One day of a week: its activities or its "no PBL activity" mark, and with `editable` the forms. */
import { computed, ref } from 'vue';
import { router, useForm } from '@inertiajs/vue3';
import { ChevronDown, ChevronRight, X } from '@lucide/vue';
import EvidenceList from '@/Components/Logbook/EvidenceList.vue';
import { Button, ConfirmDialog, Field, Input, Select, Textarea } from '@/Components/ui';
import { reasonLabel, REASONS } from '@/lib/logbook';

const props = defineProps({
    day: { type: Object, required: true },
    editable: { type: Boolean, default: false },
    teamId: { type: String, default: '' },
    logbookId: { type: String, default: null },
    tasks: { type: Array, default: () => [] },
    remarks: { type: Object, default: () => ({}) }, // activity id => [{ reviewer, remark }]
    startOpen: { type: Boolean, default: false },
});

const canRecord = computed(() => props.editable && props.day.recordable);
const hours = computed(() => props.day.activities.reduce((sum, a) => sum + a.hours, 0));
const open = ref(props.startOpen);

const summary = computed(() => {
    if (props.day.mark) return `No PBL activity: ${reasonLabel(props.day.mark.reason)}`;
    if (props.day.activities.length) return `${hours.value} h`;
    if (props.day.exception) return props.day.exception;
    return props.day.working && props.day.recordable ? 'Not recorded' : '';
});
const missing = computed(() => summary.value === 'Not recorded');

const keep = { preserveScroll: true, preserveState: true };
const taskOptions = computed(() => [{ value: 'none', label: 'No task' }, ...props.tasks.map((t) => ({ value: t.id, label: t.title }))]);

const entry = useForm({ description: '', hours: '', task_id: 'none' });
const payload = (data) => ({ ...data, task_id: data.task_id === 'none' ? null : data.task_id });
const add = () => entry
    .transform((data) => ({ ...payload(data), activity_date: props.day.date }))
    .post(route('logbooks.activities.store', props.teamId), { ...keep, onSuccess: () => entry.reset() });

const editing = ref(null);
const change = useForm({ description: '', hours: '', task_id: 'none' });
function edit(activity) {
    change.clearErrors();
    Object.assign(change, { description: activity.description, hours: activity.hours, task_id: activity.task_id ?? 'none' });
    editing.value = editing.value === activity.id ? null : activity.id;
}
const save = (id) => change.transform(payload)
    .patch(route('logbooks.activities.update', [props.logbookId, id]), { ...keep, onSuccess: () => { editing.value = null; } });

const mark = useForm({ reason: 'full_class_day', note: '' });
const markDay = () => mark
    .transform((data) => ({ ...data, mark_date: props.day.date }))
    .post(route('logbooks.marks.store', props.teamId), { ...keep, onSuccess: () => mark.reset() });
const unmark = () => router.delete(route('logbooks.marks.destroy', [props.logbookId, props.day.mark.id]), keep);

const removing = ref(null);
function remove() {
    router.delete(route('logbooks.activities.destroy', [props.logbookId, removing.value]), keep);
    removing.value = null;
}

const KINDS = [
    { value: 'url', label: 'Link' },
    { value: 'git_commit', label: 'Git commit' },
    { value: 'task_ref', label: 'Task' },
];
const attaching = ref(null);
const evidence = useForm({ type: 'url', ref: '' });
function attach(id) {
    evidence.reset();
    evidence.clearErrors();
    attaching.value = attaching.value === id ? null : id;
}
const addEvidence = (id) => evidence
    .transform((data) => ({ ...data, commit_hash: data.type === 'git_commit' ? data.ref : null }))
    .post(route('logbooks.evidence.store', [props.logbookId, id]), { ...keep, onSuccess: () => evidence.reset('ref') });
const removeEvidence = (id) => router.delete(route('logbooks.evidence.destroy', [props.logbookId, id]), keep);
</script>

<template>
    <li>
        <button
            type="button"
            class="focus-ring flex min-h-11 w-full items-center gap-2 px-4 py-1 text-left text-sm hover:bg-accent-subtle focus-visible:-outline-offset-2"
            :aria-expanded="open"
            @click="open = !open"
        >
            <component :is="open ? ChevronDown : ChevronRight" :size="16" class="shrink-0 text-muted" aria-hidden="true" />
            <span :class="['shrink-0 tabular-nums', day.today ? 'font-bold text-text' : 'font-semibold text-text']">{{ day.label }}<span v-if="day.today"> (today)</span></span>
            <span :class="['min-w-0 flex-1 break-words text-right', missing ? 'font-semibold text-warning-text' : 'text-muted']">{{ summary }}</span>
        </button>

        <div v-if="open" class="space-y-3 border-t border-border px-4 py-3">
            <p v-if="day.mark" class="flex flex-wrap items-center gap-2 text-sm text-text">
                <span>No PBL activity: {{ reasonLabel(day.mark.reason) }}<template v-if="day.mark.note">, {{ day.mark.note }}</template></span>
                <span v-if="day.mark.lateDays" class="rounded-sm bg-warning-subtle px-1.5 text-xs font-semibold text-warning-text">Late {{ day.mark.lateDays }} d</span>
                <Button v-if="canRecord" variant="ghost" :aria-label="`Remove the mark of ${day.label}`" @click="unmark">Remove mark</Button>
            </p>

            <ul v-if="day.activities.length" class="space-y-3">
                <li v-for="activity in day.activities" :key="activity.id" class="space-y-1">
                    <p class="max-w-prose whitespace-pre-line break-words text-sm text-text">{{ activity.description }}</p>
                    <p class="flex flex-wrap items-center gap-2 text-xs text-muted">
                        <span class="tabular-nums">{{ activity.hours }} h</span>
                        <span v-if="activity.task" class="min-w-0 break-words">Task: {{ activity.task }}</span>
                        <span v-if="activity.lateDays" class="rounded-sm bg-warning-subtle px-1.5 font-semibold text-warning-text">Late {{ activity.lateDays }} d</span>
                    </p>
                    <EvidenceList v-if="activity.evidences.length" :evidences="activity.evidences" />
                    <p v-for="(note, index) in remarks[activity.id] ?? []" :key="index" class="border-l-2 border-warning pl-2 text-sm text-text">
                        <span class="font-semibold">{{ note.reviewer }}:</span> {{ note.remark }}
                    </p>

                    <template v-if="editable">
                        <div class="flex flex-wrap gap-1">
                            <Button variant="ghost" :aria-expanded="editing === activity.id" :aria-label="`Edit activity of ${day.label}`" @click="edit(activity)">Edit</Button>
                            <Button variant="ghost" :aria-expanded="attaching === activity.id" :aria-label="`Add evidence to activity of ${day.label}`" @click="attach(activity.id)">Add evidence</Button>
                            <Button variant="ghost" :aria-label="`Remove activity of ${day.label}`" @click="removing = activity.id">Remove</Button>
                            <Button v-for="item in activity.evidences" :key="item.id" variant="ghost" :aria-label="`Remove evidence ${item.ref}`" @click="removeEvidence(item.id)">
                                <template #icon><X :size="14" aria-hidden="true" /></template>
                                <span class="max-w-32 truncate">{{ item.ref }}</span>
                            </Button>
                        </div>
                        <form v-if="editing === activity.id" class="grid grid-cols-1 gap-2 sm:grid-cols-4" @submit.prevent="save(activity.id)">
                            <Field label="What you did" class="sm:col-span-4" :error="change.errors.description" required>
                                <Textarea v-model="change.description" :rows="2" required />
                            </Field>
                            <Field label="Hours" :error="change.errors.hours" required>
                                <Input v-model="change.hours" type="number" min="0.5" max="24" step="0.5" required />
                            </Field>
                            <Field label="Task" class="sm:col-span-3"><Select v-model="change.task_id" :options="taskOptions" /></Field>
                            <div class="sm:col-span-4"><Button type="submit" variant="primary" :loading="change.processing">Save</Button></div>
                        </form>
                        <form v-if="attaching === activity.id" class="flex flex-wrap items-end gap-2" @submit.prevent="addEvidence(activity.id)">
                            <Field label="Kind" class="w-36"><Select v-model="evidence.type" :options="KINDS" /></Field>
                            <Field label="Link, commit hash or task" class="min-w-48 flex-1" :error="evidence.errors.ref ?? evidence.errors.commit_hash">
                                <Input v-model="evidence.ref" required />
                            </Field>
                            <Button type="submit" :loading="evidence.processing">Attach</Button>
                        </form>
                    </template>
                </li>
            </ul>

            <template v-if="canRecord">
                <form class="grid grid-cols-[minmax(0,1fr)_5rem] items-end gap-2 sm:grid-cols-[minmax(0,1fr)_5rem_12rem_auto]" :aria-label="`Add an activity on ${day.label}`" @submit.prevent="add">
                    <Field label="What you did" :error="entry.errors.description">
                        <Input v-model="entry.description" required maxlength="2000" />
                    </Field>
                    <Field label="Hours" :error="entry.errors.hours">
                        <Input v-model="entry.hours" type="number" min="0.5" max="24" step="0.5" required />
                    </Field>
                    <Field label="Task" class="col-span-2 sm:col-span-1"><Select v-model="entry.task_id" :options="taskOptions" /></Field>
                    <Button type="submit" variant="primary" class="col-span-2 sm:col-span-1" :loading="entry.processing">Add activity</Button>
                </form>

                <form v-if="!day.activities.length && !day.mark" class="flex flex-wrap items-end gap-2" @submit.prevent="markDay">
                    <Button type="submit" :loading="mark.processing" :aria-label="`No PBL activity on ${day.label}`">No PBL activity</Button>
                    <Field label="Reason" class="w-52"><Select v-model="mark.reason" :options="REASONS" /></Field>
                    <Field v-if="mark.reason === 'other'" label="Note" class="min-w-48 flex-1" :error="mark.errors.note" required>
                        <Input v-model="mark.note" required maxlength="500" />
                    </Field>
                </form>
            </template>

            <p v-if="!editable && !day.activities.length && !day.mark" class="text-sm text-muted">Nothing recorded.</p>
        </div>

        <ConfirmDialog
            :open="removing !== null"
            title="Remove this activity?"
            message="Its hours and evidence are removed with it."
            confirm-label="Remove"
            tone="danger"
            @confirm="remove"
            @cancel="removing = null"
        />
    </li>
</template>
