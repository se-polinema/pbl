<script setup>
import { computed, ref } from 'vue';
import { Head, router, useForm, usePage } from '@inertiajs/vue3';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Alert, Button, DataTable, DateInput, Dialog, EmptyState, Field, Input, PageHeader, Panel, Select, Textarea } from '@/Components/ui';
import { useConfirm } from '@/composables/useConfirm';
import { formatDate } from '@/lib/formatDate';

const props = defineProps({
    terms: { type: Array, required: true },
    unfinished: { type: Array, default: () => [] },
});

const page = usePage();
const ask = useConfirm();

const SEMESTERS = [{ value: 'odd', label: 'Ganjil' }, { value: 'even', label: 'Genap' }];
const blank = { semester_type: 'odd', academic_year: '', start_date: '', end_date: '' };
const form = useForm({ ...blank });
const editing = ref(null);

// One column, so that the row actions stay on the screen of a phone.
const columns = [{ key: 'label', label: 'Term' }];

const edit = (term) => {
    editing.value = term;
    form.clearErrors();
    Object.assign(form, {
        semester_type: term.semester_type,
        academic_year: term.academic_year,
        start_date: term.start_date,
        end_date: term.end_date,
    });
};

const cancel = () => {
    editing.value = null;
    form.clearErrors();
    Object.assign(form, blank);
};

const save = () => {
    const options = { preserveScroll: true, onSuccess: cancel };

    if (editing.value) {
        form.patch(route('admin.terms.update', editing.value.id), options);
    } else {
        form.post(route('admin.terms.store'), options);
    }
};

const activeTerm = computed(() => props.terms.find((term) => term.is_active));
const activating = ref(null);
const showUnfinished = computed({
    get: () => activating.value !== null,
    set: (open) => { if (!open) activating.value = null; },
});

const activate = (term, acknowledged = false) => router.post(
    route('admin.terms.activate', term.id),
    { acknowledged },
    { preserveScroll: true, onFinish: () => { activating.value = null; } },
);

const askToActivate = async (term) => {
    if (props.unfinished.length) {
        activating.value = term;

        return;
    }

    if (await ask({ title: 'Activate term', message: `Make ${term.label} the active term?`, confirmLabel: 'Activate' })) {
        activate(term);
    }
};

const close = async (term) => {
    if (await ask({ title: 'Close term', message: `Close ${term.label}? Nothing of its blocks can change until it is reopened.`, confirmLabel: 'Close term' })) {
        router.post(route('admin.terms.close', term.id), {}, { preserveScroll: true });
    }
};

const reopening = ref(null);
const reopenForm = useForm({ reason: '' });
const showReopen = computed({
    get: () => reopening.value !== null,
    set: (open) => { if (!open) reopening.value = null; },
});
const askToReopen = (term) => {
    reopenForm.reset();
    reopenForm.clearErrors();
    reopening.value = term;
};
const reopen = () => reopenForm.post(route('admin.terms.reopen', reopening.value.id), {
    preserveScroll: true,
    onSuccess: () => { reopening.value = null; },
});

const remove = async (term) => {
    if (await ask({ title: 'Delete term', message: `Delete ${term.label}?`, confirmLabel: 'Delete', tone: 'danger' })) {
        router.delete(route('admin.terms.destroy', term.id), { preserveScroll: true });
    }
};
</script>

<template>
    <Head title="Academic terms" />
    <AuthenticatedLayout>
        <div class="space-y-4 px-4 py-4 lg:px-6 lg:py-6">
            <PageHeader title="Academic terms" description="Shared by all study programs." />

            <Alert v-if="page.props.flash?.success" :key="page.props.flash.success" tone="success">{{ page.props.flash.success }}</Alert>
            <Alert v-if="page.props.errors.term" tone="danger">{{ page.props.errors.term }}</Alert>

            <Panel :title="editing ? `Edit ${editing.label}` : 'Add a term'" description="The name comes from the semester and the academic year. Dates of two terms may not overlap.">
                <form class="flex flex-wrap items-start gap-3" @submit.prevent="save">
                    <Field label="Semester" class="w-36" :error="form.errors.semester_type">
                        <Select v-model="form.semester_type" :options="SEMESTERS" />
                    </Field>
                    <Field label="Academic year starts in" class="w-44" :error="form.errors.academic_year">
                        <Input v-model="form.academic_year" type="number" min="2000" max="2100" required placeholder="2026" />
                    </Field>
                    <Field label="Start date" class="w-44" :error="form.errors.start_date" :hint="editing?.start_fixed ? 'Fixed: the term has logbooks.' : ''">
                        <DateInput v-model="form.start_date" required :readonly="editing?.start_fixed" />
                    </Field>
                    <Field label="End date" class="w-44" :error="form.errors.end_date">
                        <DateInput v-model="form.end_date" required />
                    </Field>
                    <div class="mt-6 flex gap-2">
                        <Button type="submit" variant="primary" size="md" :loading="form.processing">{{ editing ? 'Save' : 'Add term' }}</Button>
                        <Button v-if="editing" size="md" @click="cancel">Cancel</Button>
                    </div>
                </form>
            </Panel>

            <EmptyState v-if="!terms.length" title="No terms yet" />

            <Panel v-else title="Terms" padding="none">
                <DataTable label="Academic terms" :columns="columns" :rows="terms">
                    <template #cell-label="{ row }">
                        <span class="font-semibold">{{ row.label }}</span>
                        <span v-if="row.is_active || row.is_closed" class="ml-2 text-xs font-semibold text-muted">{{ row.is_active ? 'Active' : 'Closed' }}</span>
                        <p class="text-xs text-muted">{{ formatDate(row.start_date) }} to {{ formatDate(row.end_date) }}</p>
                    </template>
                    <template #actions="{ row }">
                        <div class="flex flex-wrap justify-end gap-1">
                            <Button v-if="row.can.activate" variant="ghost" :aria-label="`Activate ${row.label}`" @click="askToActivate(row)">Activate</Button>
                            <Button v-if="row.can.close" variant="ghost" :aria-label="`Close ${row.label}`" @click="close(row)">Close</Button>
                            <Button v-if="row.can.reopen" variant="ghost" :aria-label="`Reopen ${row.label}`" @click="askToReopen(row)">Reopen</Button>
                            <Button v-if="row.can.update" variant="ghost" :aria-label="`Edit ${row.label}`" @click="edit(row)">Edit</Button>
                            <Button v-if="row.can.delete" variant="ghost" :aria-label="`Delete ${row.label}`" @click="remove(row)">Delete</Button>
                        </div>
                    </template>
                </DataTable>
            </Panel>

            <Dialog
                v-model:open="showUnfinished"
                :title="`Activate ${activating?.label ?? ''}`"
                :description="`${activeTerm?.label ?? 'The active term'} still has unfinished work.`"
            >
                <dl class="space-y-3">
                    <div v-for="kind in unfinished" :key="kind.label">
                        <dt class="font-semibold">{{ kind.label }} ({{ kind.count }})</dt>
                        <dd v-for="item in kind.items" :key="item" class="text-muted">{{ item }}</dd>
                    </div>
                </dl>
                <template #footer>
                    <Button @click="activating = null">Cancel</Button>
                    <Button variant="primary" @click="activate(activating, true)">Activate anyway</Button>
                </template>
            </Dialog>

            <Dialog v-model:open="showReopen" :title="`Reopen ${reopening?.label ?? ''}`" size="sm">
                <form id="reopen-term" @submit.prevent="reopen">
                    <Field label="Reason" required :error="reopenForm.errors.reason">
                        <Textarea v-model="reopenForm.reason" :rows="3" maxlength="500" />
                    </Field>
                </form>
                <template #footer>
                    <Button @click="reopening = null">Cancel</Button>
                    <Button type="submit" form="reopen-term" variant="primary" :loading="reopenForm.processing">Reopen</Button>
                </template>
            </Dialog>
        </div>
    </AuthenticatedLayout>
</template>
