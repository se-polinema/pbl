<script setup>
import { computed, reactive, ref, watch } from 'vue';
import { Head, Link, router, useForm, usePage } from '@inertiajs/vue3';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Alert, Button, Checkbox, EmptyState, Field, Input, PageHeader, Panel, Select } from '@/Components/ui';

const props = defineProps({
    term: { type: Object, default: null },
    sources: { type: Array, required: true },
    from: { type: String, default: null },
    classes: { type: Array, required: true },
    preview: { type: Array, required: true },
});

const page = usePage();
const errors = computed(() => [...new Set(Object.values(page.props.errors ?? {}))]);
const link = 'focus-ring inline-flex items-center rounded text-sm font-semibold text-accent underline-offset-2 hover:underline touch:min-h-11';

const source = computed({
    get: () => props.from ?? undefined,
    set: (value) => router.get(route('classes.rollup', { from: value }), {}, { preserveScroll: true }),
});

const chosen = reactive(new Set(props.preview.map((p) => p.id)));
const choose = (id, on) => (on ? chosen.add(id) : chosen.delete(id));
const show = () => router.get(route('classes.rollup', { from: props.from, classes: [...chosen] }), {}, { preserveScroll: true, preserveState: true });

// The names of the new classes, which the coordinator may change before saving.
const names = ref({});
watch(() => props.preview, (preview) => {
    names.value = Object.fromEntries(preview.map((p) => [p.id, names.value[p.id] ?? p.name ?? '']));
}, { immediate: true });

const form = useForm({});
const save = () => form
    .transform(() => ({
        academic_term_id: props.term.id,
        from: props.from,
        classes: props.preview.map((p) => ({ id: p.id, name: p.graduates ? null : names.value[p.id] })),
    }))
    .post(route('classes.rollup.store'), { preserveScroll: true });

const ready = computed(() => props.preview.every((p) => p.graduates || names.value[p.id]?.trim()));
const person = (s) => [s.name ?? '(no name yet)', s.nim].filter(Boolean).join(', ');
</script>

<template>
    <Head title="Roll up classes" />
    <AuthenticatedLayout>
        <div class="space-y-4 px-4 py-4 lg:px-6 lg:py-6">
            <PageHeader title="Roll up classes" :description="term ? `Make the classes of ${term.label} from those of an earlier term. Nothing changes until you save.` : 'Select a term in the header first.'" />
            <Link :href="route('classes.index')" :class="link">All classes</Link>

            <Alert v-if="errors.length" tone="danger"><p v-for="error in errors" :key="error">{{ error }}</p></Alert>

            <EmptyState v-if="!sources.length" title="No earlier term has classes" />

            <Panel v-else title="Choose the classes">
                <div class="space-y-3">
                    <Field label="From term" class="max-w-xs">
                        <Select v-model="source" :options="sources" />
                    </Field>
                    <ul class="grid grid-cols-1 gap-x-4 sm:grid-cols-3 lg:grid-cols-4">
                        <li v-for="c in classes" :key="c.id">
                            <Checkbox :model-value="chosen.has(c.id)" @update:model-value="(on) => choose(c.id, on)">{{ c.name }} ({{ c.students }})</Checkbox>
                        </li>
                    </ul>
                    <Button :disabled="!chosen.size" @click="show">Review</Button>
                </div>
            </Panel>

            <Panel v-for="p in preview" :key="p.id" :title="p.graduates ? `${p.from}: graduated` : `${p.from} becomes ${names[p.id] || '(name it)'}`">
                <div class="space-y-3 text-sm">
                    <p v-if="p.graduates" class="text-muted">This is the highest level. Its {{ p.carried.length }} active student(s) are marked graduated; no new class is made.</p>
                    <Field v-else :label="`Name of the class after ${p.from}`" class="max-w-xs" :hint="p.exists && names[p.id] === p.name ? 'This class exists already; the students are added to it.' : undefined" required>
                        <Input v-model="names[p.id]" maxlength="20" />
                    </Field>
                    <details>
                        <summary class="focus-ring cursor-pointer rounded font-semibold text-text touch:min-h-11">{{ p.carried.length }} student(s) carried</summary>
                        <ul class="mt-1 text-muted"><li v-for="s in p.carried" :key="s.id" class="break-words">{{ person(s) }}</li></ul>
                    </details>
                    <div v-if="p.left.length">
                        <p class="font-semibold text-text">Left out</p>
                        <ul class="text-muted"><li v-for="s in p.left" :key="s.id" class="break-words">{{ person(s) }}: {{ s.reason }}</li></ul>
                    </div>
                </div>
            </Panel>

            <Button v-if="preview.length" variant="primary" size="md" :loading="form.processing" :disabled="!ready || !!$page.props.closedTerm" @click="save">Save to {{ term.label }}</Button>
        </div>
    </AuthenticatedLayout>
</template>
