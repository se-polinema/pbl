<script setup>
import { computed, ref } from 'vue';
import { Head, Link, router, useForm, usePage } from '@inertiajs/vue3';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Alert, Button, DataTable, EmptyState, Field, Input, PageHeader, Panel, Select } from '@/Components/ui';
import { useConfirm } from '@/composables/useConfirm';

const props = defineProps({
    classGroups:   { type: Array, required: true },
    studyPrograms: { type: Array, required: true },
    can: { type: Object, default: () => ({}) },
});

const page = usePage();
const ask = useConfirm();
const term = computed(() => (page.props.terms ?? []).find((t) => t.id === page.props.activeTermId));

// 'none' stands for no level: a Select value may not be empty.
const LEVELS = [1, 2, 3, 4].map((level) => ({ value: level, label: `Tingkat ${level}` }));
const newLevels = [{ value: 'none', label: 'From the name' }, ...LEVELS];
const editLevels = [{ value: 'none', label: 'No level' }, ...LEVELS];
const link = 'focus-ring inline-flex items-center rounded text-sm font-semibold text-accent underline-offset-2 hover:underline touch:min-h-11';
const blank = (level) => (level === 'none' ? null : level);

const form = useForm({
    name: '',
    level: 'none',
    study_program_id: props.studyPrograms.length === 1 ? props.studyPrograms[0].id : undefined,
});
const editing = ref(null);
const change = useForm({ name: '', level: 'none' });

const groups = computed(() => [1, 2, 3, 4, null]
    .map((level) => ({ level, label: level ? `Tingkat ${level}` : 'No level', rows: props.classGroups.filter((c) => (c.level ?? null) === level) }))
    .filter((group) => group.rows.length));

const columns = [
    { key: 'name', label: 'Class', class: 'min-w-40' },
    { key: 'program', label: 'Study program' },
    { key: 'members_count', label: 'Students', numeric: true },
    { key: 'enrollments_count', label: 'Enrollments', numeric: true },
    { key: 'teams_count', label: 'Teams', numeric: true },
];

const create = () => form
    .transform((data) => ({ ...data, level: blank(data.level), academic_term_id: page.props.activeTermId }))
    .post(route('classes.store'), { preserveScroll: true, onSuccess: () => form.reset('name', 'level') });

const edit = (classGroup) => {
    editing.value = classGroup.id;
    change.clearErrors();
    change.name = classGroup.name;
    change.level = classGroup.level ?? 'none';
};

const save = () => change
    .transform((data) => ({ ...data, level: blank(data.level) }))
    .patch(route('classes.update', editing.value), { preserveScroll: true, onSuccess: () => { editing.value = null; } });

const remove = async (classGroup) => {
    if (await ask({ title: 'Delete class', message: `Delete class ${classGroup.name}?`, confirmLabel: 'Delete', tone: 'danger' })) {
        router.delete(route('classes.destroy', classGroup.id), { preserveScroll: true });
    }
};
</script>

<template>
    <Head title="Classes" />
    <AuthenticatedLayout>
        <div class="space-y-4 px-4 py-4 lg:px-6 lg:py-6">
            <PageHeader title="Classes" :description="term ? `Classes of ${term.label}, grouped by level.` : 'Classes grouped by level.'" />

            <Alert v-if="page.props.flash?.success" :key="page.props.flash.success" tone="success">{{ page.props.flash.success }}</Alert>
            <Alert v-if="page.props.errors.class" tone="danger">{{ page.props.errors.class }}</Alert>

            <div v-if="can.fillTerm" class="flex flex-wrap gap-x-6 gap-y-1">
                <Link :href="route('classes.rollup')" :class="link">Roll up classes of an earlier term</Link>
                <Link :href="route('classes.upload')" :class="link">Upload a class list</Link>
            </div>

            <Panel title="Add a class" description="The class belongs to the term selected in the header. Spaces and letter case are ignored.">
                <form class="flex flex-wrap items-start gap-3" @submit.prevent="create">
                    <Field label="Name" class="w-40" :error="form.errors.name">
                        <Input v-model="form.name" required maxlength="20" placeholder="TI-3B" />
                    </Field>
                    <Field label="Study program" class="w-64 max-w-full" :error="form.errors.study_program_id || form.errors.academic_term_id">
                        <Select v-model="form.study_program_id" :options="studyPrograms.map((p) => ({ value: p.id, label: p.name }))" />
                    </Field>
                    <Field label="Level" class="w-44" :error="form.errors.level">
                        <Select v-model="form.level" :options="newLevels" />
                    </Field>
                    <Button type="submit" variant="primary" size="md" class="mt-6" :loading="form.processing" :disabled="!page.props.activeTermId || !!page.props.closedTerm">Add class</Button>
                </form>
            </Panel>

            <EmptyState v-if="!classGroups.length" title="No classes in this term yet" />

            <Panel v-for="group in groups" :key="group.label" :title="group.label" padding="none">
                <DataTable :label="`Classes of ${group.label}`" :columns="columns" :rows="group.rows">
                    <template #cell-name="{ row }">
                        <form v-if="editing === row.id" class="flex flex-wrap items-start gap-2" @submit.prevent="save">
                            <Field :label="`Name of ${row.name}`" class="w-32" :error="change.errors.name">
                                <Input v-model="change.name" required maxlength="20" />
                            </Field>
                            <Field :label="`Level of ${row.name}`" class="w-36" :error="change.errors.level">
                                <Select v-model="change.level" :options="editLevels" />
                            </Field>
                            <Button type="submit" variant="primary" class="mt-6" :loading="change.processing">Save</Button>
                            <Button class="mt-6" @click="editing = null">Cancel</Button>
                        </form>
                        <Link v-else :href="route('classes.show', row.id)" class="focus-ring inline-flex items-center rounded font-semibold text-accent underline-offset-2 hover:underline touch:min-h-11">{{ row.name }}</Link>
                    </template>
                    <template #cell-program="{ row }">{{ row.study_program?.name }}</template>
                    <template v-if="!page.props.closedTerm" #actions="{ row }">
                        <div class="flex justify-end gap-1">
                            <Button variant="ghost" :aria-label="`Edit class ${row.name}`" @click="edit(row)">Edit</Button>
                            <Button variant="ghost" :aria-label="`Delete class ${row.name}`" @click="remove(row)">Delete</Button>
                        </div>
                    </template>
                </DataTable>
            </Panel>
        </div>
    </AuthenticatedLayout>
</template>
