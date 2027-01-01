<script setup>
import { computed, ref } from 'vue';
import { Head, Link, router, useForm, usePage } from '@inertiajs/vue3';
import TeamHubLayout from '@/Layouts/TeamHubLayout.vue';
import { Alert, Button, Combobox, DataTable, Dialog, Field, Panel, Select, Textarea } from '@/Components/ui';
import { useConfirm } from '@/composables/useConfirm';

const props = defineProps({
    hub: { type: Object, required: true },
    team: { type: Object, required: true },
    members: { type: Array, required: true },
    can: { type: Object, required: true },
    candidates: { type: Array, default: () => [] },
    projects: { type: Array, default: () => [] },
    together: { type: Array, default: () => [] },
});

const ask = useConfirm();
const page = usePage();
const isMember = computed(() => props.members.some((m) => m.user.id === page.props.auth?.user?.id));
const forming = computed(() => props.team.status === 'forming');
const full = computed(() => props.members.length >= props.team.max_members);

const addForm = useForm({ user_id: undefined, reason: '' });
const projectForm = useForm({ project_id: undefined });
const leaderForm = useForm({ user_id: undefined });
const keep = { preserveScroll: true };

// Refusals of join, leave and remove have no form of their own.
const refused = computed(() => page.props.errors?.team);

const join = () => router.post(route('teams.join', props.team.id), {}, keep);
async function leave() {
    if (await ask({ title: 'Leave this team?', message: 'You can join a team again while it is forming.', confirmLabel: 'Leave team', tone: 'danger' })) {
        router.delete(route('teams.leave', props.team.id));
    }
}

// Past forming, staff say why membership changes, and the reason is logged.
const removing = ref(null);
const removeForm = useForm({ reason: '' });
const removeUrl = (member) => route('teams.members.remove', { team: props.team.id, user: member.user.id });
async function remove(member) {
    if (!forming.value) {
        removeForm.reset();
        removing.value = member;
    } else if (await ask({ title: 'Remove this member?', message: `${member.user.name} leaves the team.`, confirmLabel: 'Remove', tone: 'danger' })) {
        router.delete(removeUrl(member), keep);
    }
}
const confirmRemove = () => removeForm.delete(removeUrl(removing.value), { ...keep, onSuccess: () => { removing.value = null; } });

// Who of this team the chosen student worked with before.
const chosenHistory = computed(() => props.candidates.find((c) => c.value === addForm.user_id)?.history ?? []);

const add = () => addForm.post(route('teams.members.assign', props.team.id), { ...keep, onSuccess: () => addForm.reset() });
const assignProject = () => projectForm.post(route('teams.project.assign', props.team.id), { ...keep, onSuccess: () => projectForm.reset() });
async function transfer() {
    const next = leaderOptions.value.find((o) => o.value === leaderForm.user_id);
    if (await ask({ title: 'Transfer leadership?', message: `${next.label} becomes the team leader.`, confirmLabel: 'Transfer' })) {
        leaderForm.post(route('teams.leadership.transfer', props.team.id), { ...keep, onSuccess: () => leaderForm.reset() });
    }
}

const leaderOptions = computed(() => props.members.filter((m) => m.role !== 'leader').map((m) => ({ value: m.user.id, label: m.user.name })));

const columns = computed(() => [
    { key: 'name', label: 'Name' },
    ...(props.members.some((m) => m.user.nim) ? [{ key: 'nim', label: 'NIM' }] : []),
    { key: 'role', label: 'Role' },
]);
const rows = computed(() => props.members.map((m) => ({ ...m, name: m.user.name, nim: m.user.nim ?? '', role: m.role === 'leader' ? 'Leader' : 'Member' })));

const details = computed(() => [
    ['Block', props.team.block?.name],
    ['Project', props.hub.team.project ?? 'None yet'],
    ['Class', props.hub.team.class ?? 'None yet'],
    ['Code', props.team.code ?? 'None'],
    ['Joining', props.team.join_mode === 'open' ? 'Students join themselves' : 'Lecturers assign members'],
]);

const link = 'focus-ring inline-flex items-center rounded text-accent underline-offset-2 hover:underline touch:min-h-11';
</script>

<template>
    <Head :title="team.name" />

    <TeamHubLayout :hub="hub">
        <Alert v-if="refused" tone="danger" title="Not changed">{{ refused }}</Alert>

        <div class="grid grid-cols-1 items-start gap-4 lg:grid-cols-2">
            <Panel title="About this team">
                <dl class="space-y-1 text-sm">
                    <div v-for="[term, value] in details" :key="term" class="flex gap-2">
                        <dt class="w-20 shrink-0 text-muted">{{ term }}</dt>
                        <dd class="min-w-0 break-words text-text">
                            <Link v-if="term === 'Block' && team.block" :href="route('blocks.show', team.block.id)" :class="link">{{ value }}</Link>
                            <Link v-else-if="term === 'Project' && team.project" :href="route('projects.show', team.project.id)" :class="link">{{ value }}</Link>
                            <template v-else>{{ value }}</template>
                        </dd>
                    </div>
                </dl>
                <div v-if="(can.join && !isMember) || can.leave" class="mt-3 flex gap-2">
                    <Button v-if="can.join && !isMember" variant="primary" @click="join">Join team</Button>
                    <Button v-if="can.leave" @click="leave">Leave team</Button>
                </div>
            </Panel>

            <Panel :title="`Members (${members.length} of ${team.max_members})`" padding="none">
                <DataTable label="Members" :columns="columns" :rows="rows">
                    <template v-if="members.some((m) => m.can.remove)" #actions="{ row }">
                        <Button v-if="row.can.remove" variant="ghost" :aria-label="`Remove ${row.name}`" @click="remove(row)">Remove</Button>
                    </template>
                </DataTable>
            </Panel>

            <Panel v-if="can.assignMember && team.status !== 'completed'" title="Add a member">
                <p v-if="full" class="text-sm text-muted">This team is full.</p>
                <p v-else-if="!candidates.length" class="text-sm text-muted">Every enrolled student of this class is in a team.</p>
                <form v-else class="flex flex-wrap items-end gap-2" @submit.prevent="add">
                    <Field label="Student" class="min-w-56 flex-1" :error="addForm.errors.user_id ?? addForm.errors.team">
                        <Combobox v-model="addForm.user_id" :options="candidates" placeholder="Search name or NIM" />
                    </Field>
                    <ul v-if="chosenHistory.length" class="w-full text-sm text-muted">
                        <li v-for="line in chosenHistory" :key="line" class="break-words">Worked before with {{ line }}.</li>
                    </ul>
                    <Field v-if="!forming" label="Why this student joins" class="w-full" :error="addForm.errors.reason" required>
                        <Textarea v-model="addForm.reason" :rows="2" maxlength="500" required />
                    </Field>
                    <Button type="submit" variant="primary" :loading="addForm.processing" :disabled="!addForm.user_id || (!forming && !addForm.reason.trim())">Add member</Button>
                </form>
            </Panel>

            <Panel v-if="together.length" title="Worked together before">
                <ul class="space-y-1 text-sm">
                    <li v-for="earlier in together" :key="`${earlier.team} ${earlier.term}`" class="break-words text-text">
                        {{ earlier.members.join(', ') }}
                        <span class="text-muted">in {{ earlier.team }}, {{ earlier.term }}</span>
                    </li>
                </ul>
            </Panel>

            <Panel v-if="can.assignProject && forming" title="Assign a project">
                <p v-if="!projects.length" class="text-sm text-muted">No approved project of this block is open.</p>
                <form v-else class="flex flex-wrap items-end gap-2" @submit.prevent="assignProject">
                    <Field label="Project" class="min-w-56 flex-1" :error="projectForm.errors.project_id ?? projectForm.errors.team">
                        <Combobox v-model="projectForm.project_id" :options="projects" placeholder="Search project title" />
                    </Field>
                    <Button type="submit" variant="primary" :loading="projectForm.processing" :disabled="!projectForm.project_id">Assign project</Button>
                </form>
            </Panel>

            <Panel v-if="can.transferLeadership && leaderOptions.length" title="Transfer leadership">
                <form class="flex flex-wrap items-end gap-2" @submit.prevent="transfer">
                    <Field label="New leader" class="min-w-56 flex-1" :error="leaderForm.errors.user_id ?? leaderForm.errors.team">
                        <Select v-model="leaderForm.user_id" :options="leaderOptions" placeholder="Choose a member" />
                    </Field>
                    <Button type="submit" :loading="leaderForm.processing" :disabled="!leaderForm.user_id">Transfer</Button>
                </form>
            </Panel>
        </div>

        <Dialog :open="!!removing" title="Remove this member?" size="sm" @update:open="(value) => value || (removing = null)">
            <form id="remove-member" @submit.prevent="confirmRemove">
                <Field :label="`Why ${removing?.user.name} leaves`" :error="removeForm.errors.reason ?? removeForm.errors.team" required>
                    <Textarea v-model="removeForm.reason" :rows="2" required />
                </Field>
            </form>
            <template #footer>
                <Button @click="removing = null">Cancel</Button>
                <Button type="submit" form="remove-member" variant="danger" :loading="removeForm.processing" :disabled="!removeForm.reason.trim()">Remove</Button>
            </template>
        </Dialog>
    </TeamHubLayout>
</template>
