<script setup>
import { paginationLabel } from '@/lib/paginationLabel';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head, Link } from '@inertiajs/vue3';
import { Button } from '@/Components/ui';

defineProps({
    projects: Object,
    can: Object,
});

const statusColor = {
    draft: 'bg-gray-100 text-gray-700',
    proposed: 'bg-blue-100 text-blue-700',
    reviewing: 'bg-yellow-100 text-yellow-700',
    approved: 'bg-green-100 text-green-700',
    rejected: 'bg-red-100 text-red-700',
    active: 'bg-indigo-100 text-indigo-700',
    completed: 'bg-gray-200 text-gray-800',
};
</script>

<template>
    <Head title="Projects" />

    <AuthenticatedLayout>
        <template #header>
            <div class="flex items-center justify-between">
                <h2 class="text-xl font-semibold leading-tight text-gray-800">Projects</h2>
                <Link v-if="can.create" :href="route('projects.create')" class="rounded-md bg-indigo-600 px-4 py-2 text-sm font-medium text-white hover:bg-indigo-700">
                    Propose Project
                </Link>
            </div>
        </template>

        <div class="py-12">
            <div class="mx-auto max-w-7xl sm:px-6 lg:px-8">
                <div class="overflow-hidden bg-white shadow-sm sm:rounded-lg">
                    <div class="p-6">
                        <div v-if="!projects.data.length" class="py-8 text-center text-gray-500">No projects yet.</div>
                        <ul v-else class="divide-y">
                            <li v-for="project in projects.data" :key="project.id" class="flex items-start justify-between py-4">
                                <div class="space-y-1">
                                    <div class="flex items-center gap-2">
                                        <p class="font-medium text-gray-900">{{ project.title }}</p>
                                        <span class="rounded-full px-2 text-xs font-semibold" :class="statusColor[project.status] ?? 'bg-gray-100 text-gray-700'">
                                            {{ project.status }}
                                        </span>
                                    </div>
                                    <p class="text-sm text-gray-500">
                                        {{ project.pbl_block?.name }}
                                        · {{ project.type }}
                                        · {{ project.sharing_mode }}
                                    </p>
                                    <p v-if="project.can.revise" class="text-sm text-warning-text">A revision was requested.</p>
                                    <p class="text-xs text-gray-400">Proposed by {{ project.proposed_by?.name }}</p>
                                </div>
                                <div class="flex shrink-0 items-center gap-3">
                                    <Button v-if="project.can.revise" :as="Link" :href="route('projects.revise', project.id)" variant="primary">Edit and resubmit</Button>
                                    <Link :href="route('projects.show', project.id)" class="text-sm text-indigo-600 hover:text-indigo-900">View</Link>
                                </div>
                            </li>
                        </ul>

                        <!-- Pagination -->
                        <div v-if="projects.last_page > 1" class="mt-6 flex justify-center gap-2">
                            <Link
                                v-for="link in projects.links"
                                :key="link.label"
                                :href="link.url ?? '#'"
                                :class="[
                                    'rounded px-3 py-1 text-sm',
                                    link.active ? 'bg-indigo-600 text-white' : 'bg-white text-gray-700 hover:bg-gray-50',
                                    !link.url ? 'cursor-default opacity-50' : '',
                                ]">{{ paginationLabel(link.label) }}</Link>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </AuthenticatedLayout>
</template>
