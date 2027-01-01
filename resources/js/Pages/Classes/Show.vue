<script setup>
import { computed, ref } from 'vue';
import { Head, Link, router, useForm, usePage } from '@inertiajs/vue3';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Alert, Button, Combobox, DataTable, Dialog, DropdownMenu, Field, PageHeader, Panel, Select, StatusBadge, Textarea } from '@/Components/ui';
import { useConfirm } from '@/composables/useConfirm';

const props = defineProps({
    classGroup: { type: Object, required: true },
    students: { type: Array, required: true },
    candidates: { type: Array, default: () => [] },
    classes: { type: Array, default: () => [] },
    statuses: { type: Array, required: true },
    can: { type: Object, required: true },
});

const page = usePage();
const ask = useConfirm();
const keep = { preserveScroll: true };
const link = 'focus-ring inline-flex items-center rounded text-accent underline-offset-2 hover:underline touch:min-h-11';

const columns = [
    { key: 'name', label: 'Name', class: 'min-w-40' },
    // Before the NIM, so that it is seen on a narrow screen.
    { key: 'status', label: 'Status' },
    { key: 'nim', label: 'NIM' },
];

const addForm = useForm({ user_id: undefined });
const add = () => addForm.post(route('classes.students.store', props.classGroup.id), { ...keep, onSuccess: () => addForm.reset() });

const moving = ref(null);
const moveForm = useForm({ user_id: undefined, class_group_id: undefined });
const move = (student) => {
    moveForm.reset();
    moveForm.clearErrors();
    moving.value = student;
};
const confirmMove = () => moveForm
    .transform((data) => ({ user_id: moving.value.id }))
    .post(route('classes.students.store', moveForm.class_group_id), { ...keep, onSuccess: () => { moving.value = null; } });

const changing = ref(null);
const statusForm = useForm({ status: 'active', note: '', leaders: {} });
const change = (student) => {
    statusForm.clearErrors();
    statusForm.status = student.status;
    statusForm.note = student.note ?? '';
    statusForm.leaders = {};
    changing.value = student;
};
const saveStatus = () => statusForm.put(route('classes.students.status', [props.classGroup.id, changing.value.id]), {
    ...keep,
    onSuccess: () => { changing.value = null; },
});

const remove = async (student) => {
    if (await ask({ title: 'Remove from this class?', message: `${student.name || student.nim} is taken off the list of ${props.classGroup.name}.`, confirmLabel: 'Remove', tone: 'danger' })) {
        router.delete(route('classes.students.destroy', [props.classGroup.id, student.id]), keep);
    }
};

// Leave takes the student out of their team and block.
const withdraws = computed(() => ['on_leave', 'left'].includes(statusForm.status));

// One button a row keeps the rows short on a narrow screen.
const actions = (student) => [
    { label: 'Change status', onSelect: () => change(student) },
    ...(props.classes.length ? [{ label: 'Move to another class', onSelect: () => move(student) }] : []),
    { label: 'Remove from class', onSelect: () => remove(student), tone: 'danger' },
];

const classOptions = computed(() => props.classes.map((c) => ({ value: c.id, label: c.name })));
const label = (student) => student.name || student.nim || 'this student';
</script>

<template>
    <Head :title="`Class ${classGroup.name}`" />
    <AuthenticatedLayout>
        <div class="space-y-4 px-4 py-4 lg:px-6 lg:py-6">
            <PageHeader :title="`Class ${classGroup.name}`" :description="`${classGroup.program}, ${classGroup.term}.`" />
            <Link :href="route('classes.index')" :class="[link, 'text-sm font-semibold']">All classes</Link>

            <Alert v-if="page.props.flash?.success" :key="page.props.flash.success" tone="success">{{ page.props.flash.success }}</Alert>
            <Alert v-if="page.props.errors.user_id && !moving" tone="danger">{{ page.props.errors.user_id }}</Alert>

            <Panel v-if="can.manage" title="Add or move a student" description="A student is in one class a term. Choosing one from another class moves them here.">
                <form class="flex flex-wrap items-end gap-2" @submit.prevent="add">
                    <Field label="Student" class="min-w-56 max-w-xl flex-1">
                        <Combobox v-model="addForm.user_id" :options="candidates" placeholder="Search name or NIM" />
                    </Field>
                    <Button type="submit" variant="primary" :loading="addForm.processing" :disabled="!addForm.user_id">Add to class</Button>
                </form>
            </Panel>

            <Panel :title="`Students (${students.length})`" padding="none">
                <DataTable :label="`Students of ${classGroup.name}`" :columns="columns" :rows="students">
                    <template #cell-name="{ row }">
                        <span class="font-semibold">{{ row.name || '(no name yet)' }}</span>
                        <p v-if="row.note" class="max-w-prose break-words text-xs text-muted">{{ row.note }}</p>
                    </template>
                    <template #cell-status="{ row }"><StatusBadge domain="student" :value="row.status" /></template>
                    <template v-if="can.manage" #actions="{ row }">
                        <DropdownMenu :items="actions(row)">
                            <template #trigger><Button variant="ghost" :aria-label="`Actions for ${label(row)}`">Actions</Button></template>
                        </DropdownMenu>
                    </template>
                    <template #empty>No student is on this list yet.</template>
                </DataTable>
            </Panel>
        </div>

        <Dialog :open="!!moving" :title="moving ? `Move ${label(moving)}` : ''" size="sm" @update:open="(value) => value || (moving = null)">
            <form id="move-student" @submit.prevent="confirmMove">
                <Field label="New class" :error="moveForm.errors.user_id" required>
                    <Select v-model="moveForm.class_group_id" :options="classOptions" />
                </Field>
            </form>
            <template #footer>
                <Button @click="moving = null">Cancel</Button>
                <Button type="submit" form="move-student" variant="primary" :loading="moveForm.processing" :disabled="!moveForm.class_group_id">Move</Button>
            </template>
        </Dialog>

        <Dialog :open="!!changing" :title="changing ? `Status of ${label(changing)}` : ''" size="sm" @update:open="(value) => value || (changing = null)">
            <form id="student-status" class="space-y-3" @submit.prevent="saveStatus">
                <Field :label="`Status in ${classGroup.term}`" required>
                    <Select v-model="statusForm.status" :options="statuses" />
                </Field>
                <Field label="Note" :error="statusForm.errors.note">
                    <Textarea v-model="statusForm.note" :rows="2" maxlength="500" />
                </Field>
                <template v-if="withdraws && changing">
                    <Alert tone="warning">
                        Saving takes {{ label(changing) }} out of {{ changing.teams.length ? changing.teams.map((t) => t.name).join(', ') + ' and ' : '' }}the unfinished blocks of this term. Logbooks, tasks and grades already given are kept.
                    </Alert>
                    <template v-for="team in changing.teams" :key="team.id">
                        <Field v-if="team.leads && team.others.length" :label="`New leader of ${team.name}`" hint="Left empty, the member who joined first leads.">
                            <Select v-model="statusForm.leaders[team.id]" :options="team.others" />
                        </Field>
                    </template>
                </template>
                <Alert v-if="statusForm.errors.status" tone="danger">{{ statusForm.errors.status }}</Alert>
            </form>
            <template #footer>
                <Button @click="changing = null">Cancel</Button>
                <Button type="submit" form="student-status" variant="primary" :loading="statusForm.processing">Save status</Button>
            </template>
        </Dialog>
    </AuthenticatedLayout>
</template>
