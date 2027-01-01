<script setup>
import { computed, ref, watch } from 'vue';
import { Head, Link, useForm, usePage } from '@inertiajs/vue3';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import RejectedRows from '@/Components/RejectedRows.vue';
import { Alert, Button, DataTable, Field, FileInput, PageHeader, Panel, StatusBadge } from '@/Components/ui';

const props = defineProps({
    term: { type: Object, default: null },
    rows: { type: Array, default: () => [] },
    preview: { type: Object, default: null },
    rejected: { type: Array, default: () => [] },
    fileError: { type: String, default: null },
});

const page = usePage();
const errors = computed(() => [...new Set(Object.values(page.props.errors ?? {}))]);
const link = 'focus-ring inline-flex items-center rounded text-sm font-semibold text-accent underline-offset-2 hover:underline touch:min-h-11';

const files = ref([]);
const fileForm = useForm({ file: null });
watch(files, (chosen) => { fileForm.file = chosen[0] ?? null; });
const check = () => fileForm.post(route('classes.upload.preview'), { forceFormData: true, preserveState: true });

const confirm = useForm({});
const apply = () => confirm
    .transform(() => ({ academic_term_id: props.term.id, rows: props.rows }))
    .post(route('classes.upload.store'));

const who = [{ key: 'name', label: 'Name', class: 'min-w-40' }, { key: 'nim', label: 'NIM' }];
const sections = computed(() => !props.preview ? [] : [
    { key: 'new', title: 'New students', note: 'An account is made for each.', columns: [...who, { key: 'to', label: 'Class' }] },
    { key: 'moves', title: 'Class changes', note: 'From their class of this term, or of the term before.', columns: [...who, { key: 'from', label: 'From' }, { key: 'to', label: 'To' }] },
    { key: 'statuses', title: 'Status changes', columns: [...who, { key: 'from', label: 'From' }, { key: 'to', label: 'To' }] },
    { key: 'refused', title: 'Not applied', columns: [...who, { key: 'reason', label: 'Why' }] },
    { key: 'missing', title: 'Not in the file', note: 'Listed so that you can follow up. Nothing happens to them.', columns: [...who, { key: 'class', label: 'Class' }] },
].filter((s) => props.preview[s.key].length));

const changes = computed(() => props.preview && props.preview.new.length + props.preview.moves.length + props.preview.statuses.length);
</script>

<template>
    <Head title="Upload a class list" />
    <AuthenticatedLayout>
        <div class="space-y-4 px-4 py-4 lg:px-6 lg:py-6">
            <PageHeader title="Upload a class list" :description="term ? `For ${term.label}. You see what changes before anything is saved.` : 'Select a term in the header first.'" />
            <Link :href="route('classes.index')" :class="link">All classes</Link>

            <Alert v-if="errors.length || fileError" tone="danger">
                <p v-if="fileError">{{ fileError }}</p>
                <p v-for="error in errors" :key="error">{{ error }}</p>
            </Alert>

            <Panel v-if="term" title="The file" description="CSV or Excel with the columns nim, name, class and status. Status is active, on_leave, left or graduated; empty keeps what is recorded.">
                <form class="max-w-xl space-y-3" @submit.prevent="check">
                    <Field label="File" :error="fileForm.errors.file">
                        <FileInput v-model="files" accept=".csv,.xlsx,.xls" :max-size="5242880" />
                    </Field>
                    <Button type="submit" :loading="fileForm.processing" :disabled="!fileForm.file || !!$page.props.closedTerm">Show changes</Button>
                </form>
            </Panel>

            <RejectedRows :rows="rejected" />

            <template v-if="preview">
                <p class="text-sm text-muted" role="status">{{ changes }} change(s), {{ preview.unchanged }} row(s) already as listed.</p>

                <Panel v-for="section in sections" :key="section.key" :title="`${section.title} (${preview[section.key].length})`" :description="section.note" padding="none">
                    <DataTable :label="section.title" :columns="section.columns" :rows="preview[section.key]" row-key="nim">
                        <template v-if="section.key === 'statuses'" #cell-from="{ row }"><StatusBadge domain="student" :value="row.from" /></template>
                        <template v-if="section.key === 'statuses'" #cell-to="{ row }"><StatusBadge domain="student" :value="row.to" /></template>
                    </DataTable>
                </Panel>

                <Button variant="primary" size="md" :loading="confirm.processing" :disabled="!changes || !!$page.props.closedTerm" @click="apply">Save these changes</Button>
            </template>
        </div>
    </AuthenticatedLayout>
</template>
