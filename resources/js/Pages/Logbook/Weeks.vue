<script setup>
/* The coordinator's side of the logbook: statuses, calendar and closing. No entry text. */
import { computed, ref } from 'vue';
import { Head, Link, router, useForm, usePage } from '@inertiajs/vue3';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import WeekStrip from '@/Components/Logbook/WeekStrip.vue';
import { Alert, Button, DateInput, Dialog, EmptyState, Field, Input, PageHeader, Panel, Select } from '@/Components/ui';
import { coverageText, stripName } from '@/lib/logbook';

const props = defineProps({
    block: { type: Object, required: true },
    teams: { type: Array, default: () => [] },
    team: { type: String, default: null },
    members: { type: Array, default: () => [] },
    stale: { type: Array, default: () => [] },
    exceptions: { type: Array, default: () => [] },
    settings: { type: Object, required: true },
    calendar: { type: Object, required: true },
    can: { type: Object, required: true },
});

const page = usePage();
const refused = computed(() => page.props.errors?.logbook);
const keep = { preserveScroll: true, preserveState: true };

const teamOptions = computed(() => props.teams.map((t) => ({ value: t.id, label: t.class ? `${t.class}, ${t.name}` : t.name })));
const chosen = computed({
    get: () => props.team,
    set: (id) => router.get(route('logbook-weeks.show', { pblBlock: props.block.id, team: id }), {}, keep),
});

const FIELDS = [
    { key: 'late_after_days', label: 'Late after (days)', min: 0, max: 14 },
    { key: 'daily_cap', label: 'Most hours per day', min: 1, max: 24 },
    { key: 'due_days', label: 'Week due (days after Sunday)', min: 1, max: 7 },
    { key: 'stale_revision_days', label: 'Request stale after (days)', min: 1, max: 30 },
];
const settingsForm = useForm({ ...props.settings });
const saveSettings = () => settingsForm.put(route('logbook-weeks.settings', props.block.id), keep);

const exception = useForm({ date_from: '', date_to: '', label: '' });
const addException = () => exception.post(route('logbook-weeks.exceptions.store', props.block.id), { ...keep, onSuccess: () => exception.reset() });
const removeException = (id) => router.delete(route('logbook-weeks.exceptions.destroy', [props.block.id, id]), keep);

// One dialog for both actions that need a reason.
const asking = ref(null); // { title, url, data }
const reason = useForm({ reason: '' });
const open = computed({ get: () => asking.value !== null, set: (value) => { if (!value) asking.value = null; } });
function ask(title, url, data = {}) {
    reason.reset();
    reason.clearErrors();
    asking.value = { title, url, data };
}
const confirm = () => reason
    .transform((data) => ({ ...asking.value.data, ...data }))
    .post(asking.value.url, { ...keep, onSuccess: () => { asking.value = null; } });

const picked = ref({}); // member id => week start
const weekOf = (member) => member.weeks.find((w) => w.start === picked.value[member.id]);
const options = (member) => member.weeks.map((w) => ({ value: w.start, label: `${stripName(w)}${w.coverage ? `, ${coverageText(w.coverage)}` : ''}` }));
</script>

<template>
    <Head :title="`Logbook weeks of ${block.name}`" />

    <AuthenticatedLayout>
        <div class="space-y-4 px-4 py-4 lg:px-6 lg:py-6">
            <PageHeader title="Logbook weeks" :description="`${block.name}, ${calendar.from} to ${calendar.to}. Statuses only; the text stays with the students and their lecturers.`">
                <template #actions><Button as="link" :href="route('blocks.show', block.id)">Back to the block</Button></template>
            </PageHeader>

            <Alert v-if="refused" tone="danger" title="Not saved">{{ refused }}</Alert>

            <Panel v-if="stale.length" title="Unanswered revision requests" description="Resubmitted, and the lecturer has not responded." padding="none">
                <ul class="divide-y divide-border">
                    <li v-for="item in stale" :key="item.id" class="flex flex-wrap items-center justify-between gap-2 px-4 py-2 text-sm">
                        <span class="min-w-0 text-text">{{ item.student }}, {{ item.team }}, week {{ item.week }}. Asked by {{ item.reviewer }} on {{ item.at }}.</span>
                        <Button v-if="can.manage" :aria-label="`Close the request of ${item.reviewer} for ${item.student}`" @click="ask('Close the revision request', route('logbooks.reviews.resolve', [item.logbookId, item.id]))">Close request</Button>
                    </li>
                </ul>
            </Panel>

            <Panel title="Weeks by team">
                <EmptyState v-if="!teams.length" title="No teams yet" />
                <div v-else class="space-y-4">
                    <Field label="Team" class="max-w-sm"><Select v-model="chosen" :options="teamOptions" /></Field>
                    <div v-for="member in members" :key="member.id" class="space-y-2">
                        <h3 class="text-sm font-semibold text-text">{{ member.name }}</h3>
                        <WeekStrip :weeks="member.weeks" :label="`Weeks of ${member.name}`" />
                        <div v-if="can.manage" class="flex flex-wrap items-end gap-2">
                            <Field :label="`Week of ${member.name}`" class="min-w-0 max-w-sm flex-1">
                                <Select v-model="picked[member.id]" :options="options(member)" placeholder="Choose a week to see or reopen" />
                            </Field>
                            <Button
                                :disabled="!picked[member.id]"
                                @click="ask(`Reopen week ${weekOf(member).number} of ${member.name}`, route('logbooks.reopen', team), { user_id: member.id, week_start: picked[member.id] })"
                            >
                                Reopen week
                            </Button>
                        </div>
                    </div>
                </div>
            </Panel>

            <Panel title="Days without scheduled activity" description="Holidays and examination weeks: nothing has to be recorded on them." padding="none">
                <ul v-if="exceptions.length" class="divide-y divide-border">
                    <li v-for="item in exceptions" :key="item.id" class="flex flex-wrap items-center justify-between gap-2 px-4 py-2 text-sm">
                        <span class="min-w-0 text-text">{{ item.label }} <span class="tabular-nums text-muted">{{ item.from }} to {{ item.to }}</span></span>
                        <Button v-if="can.manage" variant="ghost" :aria-label="`Remove ${item.label}`" @click="removeException(item.id)">Remove</Button>
                    </li>
                </ul>
                <p v-else class="px-4 py-2 text-sm text-muted">None.</p>
                <form v-if="can.manage" class="grid grid-cols-1 gap-2 border-t border-border p-4 sm:grid-cols-4" @submit.prevent="addException">
                    <Field label="First day" :error="exception.errors.date_from" required><DateInput v-model="exception.date_from" :min="calendar.from" :max="calendar.to" /></Field>
                    <Field label="Last day" :error="exception.errors.date_to" required><DateInput v-model="exception.date_to" :min="calendar.from" :max="calendar.to" /></Field>
                    <Field label="What it is" :error="exception.errors.label" class="sm:col-span-2" required><Input v-model="exception.label" required maxlength="100" /></Field>
                    <div><Button type="submit" variant="primary" :loading="exception.processing">Add</Button></div>
                </form>
            </Panel>

            <Panel v-if="can.manage" title="Thresholds">
                <form class="grid grid-cols-1 gap-2 sm:grid-cols-4" @submit.prevent="saveSettings">
                    <Field v-for="field in FIELDS" :key="field.key" :label="field.label" :error="settingsForm.errors[field.key]">
                        <Input v-model="settingsForm[field.key]" type="number" :min="field.min" :max="field.max" required />
                    </Field>
                    <div><Button type="submit" :loading="settingsForm.processing">Save thresholds</Button></div>
                </form>
            </Panel>
        </div>

        <Dialog v-model:open="open" :title="asking?.title ?? ''" size="sm">
            <form class="space-y-3" @submit.prevent="confirm">
                <Alert v-if="refused" tone="danger">{{ refused }}</Alert>
                <Field label="Reason" :error="reason.errors.reason" required><Input v-model="reason.reason" required maxlength="500" /></Field>
                <Button type="submit" variant="primary" :loading="reason.processing">Confirm</Button>
            </form>
        </Dialog>
    </AuthenticatedLayout>
</template>
