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
    draft: 'bg-surface-sunken text-text',
    proposed: 'bg-info-subtle text-info-text',
    reviewing: 'bg-warning-subtle text-warning-text',
    approved: 'bg-success-subtle text-success-text',
    rejected: 'bg-danger-subtle text-danger-text',
    active: 'bg-accent-subtle text-accent',
    completed: 'bg-surface-sunken text-text',
};
</script>

<template>
    <Head title="Projects" />

    <AuthenticatedLayout>
        <template #header>
            <div class="flex items-center justify-between">
                <h2 class="text-xl font-semibold leading-tight text-text">Projects</h2>
                <Link v-if="can.create" :href="route('projects.create')" class="rounded-md bg-accent px-4 py-2 text-sm font-medium text-accent-contrast hover:bg-accent-hover">
                    Propose Project
                </Link>
            </div>
        </template>

        <div class="py-12">
            <div class="mx-auto max-w-7xl sm:px-6 lg:px-8">
                <div class="overflow-hidden bg-surface shadow-sm sm:rounded-lg">
                    <div class="p-6">
                        <div v-if="!projects.data.length" class="py-8 text-center text-muted">No projects yet.</div>
                        <ul v-else class="divide-y">
                            <li v-for="project in projects.data" :key="project.id" class="flex items-start justify-between py-4">
                                <div class="space-y-1">
                                    <div class="flex items-center gap-2">
                                        <p class="font-medium text-text">{{ project.title }}</p>
                                        <span class="rounded-full px-2 text-xs font-semibold" :class="statusColor[project.status] ?? 'bg-surface-sunken text-text'">
                                            {{ project.status }}
                                        </span>
                                    </div>
                                    <p class="text-sm text-muted">
                                        {{ project.pbl_block?.name }}
                                        · {{ project.type }}
                                        · {{ project.sharing_mode }}
                                    </p>
                                    <p v-if="project.can.revise" class="text-sm text-warning-text">A revision was requested.</p>
                                    <p class="text-xs text-muted">Proposed by {{ project.proposed_by?.name }}</p>
                                </div>
                                <div class="flex shrink-0 items-center gap-3">
                                    <Button v-if="project.can.revise" :as="Link" :href="route('projects.revise', project.id)" variant="primary">Edit and resubmit</Button>
                                    <Link :href="route('projects.show', project.id)" class="text-sm text-accent hover:text-accent-hover">View</Link>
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
                                    link.active ? 'bg-accent text-accent-contrast' : 'bg-surface text-text hover:bg-surface-sunken',
                                    !link.url ? 'cursor-default !text-subtle' : '',
                                ]">{{ paginationLabel(link.label) }}</Link>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </AuthenticatedLayout>
</template>
