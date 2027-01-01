<script setup>
import { computed } from 'vue';
import { Head, Link, useForm } from '@inertiajs/vue3';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Alert, Button, Field, Input, PageHeader, Panel, Select, Textarea } from '@/Components/ui';

const props = defineProps({
    project: { type: Object, required: true },
    block: { type: Object, required: true },
    note: { type: String, default: '' },
    values: { type: Object, required: true },
});

const form = useForm(Object.fromEntries(Object.entries(props.values).map(([key, value]) => [key, value ?? ''])));
const errors = computed(() => form.errors);

const TYPES = [{ value: 'internal', label: 'Internal' }, { value: 'industry', label: 'Industry' }];
const SHARING = [{ value: 'exclusive', label: 'Exclusive (1 team)' }, { value: 'shared', label: 'Shared (multiple teams)' }];

const submit = () => form.put(route('projects.resubmit', props.project.id));
</script>

<template>
    <Head title="Revise proposal" />

    <AuthenticatedLayout>
        <div class="max-w-2xl space-y-4 px-4 py-4 lg:px-6 lg:py-6">
            <PageHeader title="Revise proposal" :description="`${project.title}, ${block.name}`" />

            <Alert v-if="note" tone="warning" title="What was asked for">
                <p class="whitespace-pre-line break-words">{{ note }}</p>
            </Alert>

            <Panel title="Proposal">
                <form class="space-y-3" @submit.prevent="submit">
                    <Field label="Project title" :error="errors.title" required>
                        <Input v-model="form.title" required />
                    </Field>
                    <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                        <Field label="Type" :error="errors.type">
                            <Select v-model="form.type" :options="TYPES" />
                        </Field>
                        <Field label="Sharing mode" :error="errors.sharing_mode">
                            <Select v-model="form.sharing_mode" :options="SHARING" />
                        </Field>
                        <Field label="Max team size" :error="errors.max_team_size" required>
                            <Input v-model="form.max_team_size" type="number" min="1" max="20" required />
                        </Field>
                        <Field v-if="form.sharing_mode === 'shared'" label="Max teams" :error="errors.max_teams">
                            <Input v-model="form.max_teams" type="number" min="1" max="10" />
                        </Field>
                    </div>
                    <Field label="Description" :error="errors.description">
                        <Textarea v-model="form.description" :rows="3" />
                    </Field>
                    <Field label="Problem statement" :error="errors.problem_statement">
                        <Textarea v-model="form.problem_statement" :rows="3" />
                    </Field>
                    <Field label="Expected outcome" :error="errors.expected_outcome">
                        <Textarea v-model="form.expected_outcome" :rows="3" />
                    </Field>
                    <template v-if="form.type === 'industry'">
                        <Field label="Industry partner" :error="errors.industry_partner">
                            <Input v-model="form.industry_partner" />
                        </Field>
                        <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                            <Field label="Mentor name" :error="errors.mentor_name">
                                <Input v-model="form.mentor_name" />
                            </Field>
                            <Field label="Mentor contact" :error="errors.mentor_contact">
                                <Input v-model="form.mentor_contact" />
                            </Field>
                        </div>
                    </template>
                    <div class="flex flex-wrap justify-end gap-2">
                        <Button :as="Link" :href="route('projects.show', project.id)">Cancel</Button>
                        <Button type="submit" variant="primary" :loading="form.processing">Resubmit proposal</Button>
                    </div>
                </form>
            </Panel>
        </div>
    </AuthenticatedLayout>
</template>
