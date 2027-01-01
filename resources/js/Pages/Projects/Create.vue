<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head, useForm } from '@inertiajs/vue3';
import { computed } from 'vue';

const props = defineProps({
    block: Object,
    blocks: Array,
});

const form = useForm({
    pbl_block_id: props.block ? String(props.block.id) : '',
    title: '',
    description: '',
    type: 'internal',
    sharing_mode: 'exclusive',
    max_team_size: 5,
    max_teams: 1,
    problem_statement: '',
    expected_outcome: '',
    industry_partner: '',
    mentor_name: '',
    mentor_contact: '',
});

const isIndustry = computed(() => form.type === 'industry');

function submit() {
    form.post(route('projects.store'));
}
</script>

<template>
    <Head title="Propose Project" />

    <AuthenticatedLayout>
        <template #header>
            <h2 class="text-xl font-semibold leading-tight text-text">Propose a Project</h2>
        </template>

        <div class="py-12">
            <div class="mx-auto max-w-2xl sm:px-6 lg:px-8">
                <div class="overflow-hidden bg-surface shadow-sm sm:rounded-lg">
                    <div class="p-6 space-y-4">

                        <div v-if="!block">
                            <label class="block text-sm font-medium text-text">PBL Block</label>
                            <select v-model="form.pbl_block_id" class="mt-1 block w-full rounded-md border-border-strong shadow-sm">
                                <option value="">-- Select Block --</option>
                                <option v-for="b in blocks" :key="b.id" :value="String(b.id)">{{ b.name }}</option>
                            </select>
                            <p v-if="form.errors.pbl_block_id" class="mt-1 text-sm text-danger-text">{{ form.errors.pbl_block_id }}</p>
                        </div>
                        <div v-else class="rounded bg-accent-subtle p-3 text-sm">
                            Block: <strong>{{ block.name }}</strong>
                        </div>

                        <div>
                            <label class="block text-sm font-medium text-text">Project Title</label>
                            <input v-model="form.title" type="text" class="mt-1 block w-full rounded-md border-border-strong shadow-sm focus:border-accent focus:ring-focus" />
                            <p v-if="form.errors.title" class="mt-1 text-sm text-danger-text">{{ form.errors.title }}</p>
                        </div>

                        <div class="grid grid-cols-2 gap-4">
                            <div>
                                <label class="block text-sm font-medium text-text">Type</label>
                                <select v-model="form.type" class="mt-1 block w-full rounded-md border-border-strong shadow-sm">
                                    <option value="internal">Internal</option>
                                    <option value="industry">Industry</option>
                                </select>
                            </div>
                            <div>
                                <label class="block text-sm font-medium text-text">Sharing Mode</label>
                                <select v-model="form.sharing_mode" class="mt-1 block w-full rounded-md border-border-strong shadow-sm">
                                    <option value="exclusive">Exclusive (1 team)</option>
                                    <option value="shared">Shared (multiple teams)</option>
                                </select>
                            </div>
                        </div>

                        <div class="grid grid-cols-2 gap-4">
                            <div>
                                <label class="block text-sm font-medium text-text">Max Team Size</label>
                                <input v-model.number="form.max_team_size" type="number" min="1" max="20" class="mt-1 block w-full rounded-md border-border-strong shadow-sm" />
                            </div>
                            <div v-if="form.sharing_mode === 'shared'">
                                <label class="block text-sm font-medium text-text">Max Teams</label>
                                <input v-model.number="form.max_teams" type="number" min="1" max="10" class="mt-1 block w-full rounded-md border-border-strong shadow-sm" />
                            </div>
                        </div>

                        <div>
                            <label class="block text-sm font-medium text-text">Description</label>
                            <textarea v-model="form.description" rows="3" class="mt-1 block w-full rounded-md border-border-strong shadow-sm"></textarea>
                        </div>

                        <div>
                            <label class="block text-sm font-medium text-text">Problem Statement</label>
                            <textarea v-model="form.problem_statement" rows="3" class="mt-1 block w-full rounded-md border-border-strong shadow-sm"></textarea>
                        </div>

                        <div>
                            <label class="block text-sm font-medium text-text">Expected Outcome</label>
                            <textarea v-model="form.expected_outcome" rows="3" class="mt-1 block w-full rounded-md border-border-strong shadow-sm"></textarea>
                        </div>

                        <template v-if="isIndustry">
                            <div>
                                <label class="block text-sm font-medium text-text">Industry Partner</label>
                                <input v-model="form.industry_partner" type="text" class="mt-1 block w-full rounded-md border-border-strong shadow-sm" />
                            </div>
                            <div class="grid grid-cols-2 gap-4">
                                <div>
                                    <label class="block text-sm font-medium text-text">Mentor Name</label>
                                    <input v-model="form.mentor_name" type="text" class="mt-1 block w-full rounded-md border-border-strong shadow-sm" />
                                </div>
                                <div>
                                    <label class="block text-sm font-medium text-text">Mentor Contact</label>
                                    <input v-model="form.mentor_contact" type="text" class="mt-1 block w-full rounded-md border-border-strong shadow-sm" />
                                </div>
                            </div>
                        </template>

                        <div class="flex justify-end pt-2">
                            <button @click="submit" type="button" :disabled="form.processing"
                                class="rounded-md bg-accent px-6 py-2 text-sm font-medium text-accent-contrast hover:bg-accent-hover disabled:opacity-50">
                                {{ form.processing ? 'Submitting...' : 'Submit Proposal' }}
                            </button>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </AuthenticatedLayout>
</template>
