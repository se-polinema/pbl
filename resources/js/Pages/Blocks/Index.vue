<script setup>
import { paginationLabel } from '@/lib/paginationLabel';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head, Link } from '@inertiajs/vue3';

defineProps({
    blocks: Object,
    can: Object,
});
</script>

<template>
    <Head title="PBL Blocks" />

    <AuthenticatedLayout>
        <template #header>
            <div class="flex items-center justify-between">
                <h2 class="text-xl font-semibold leading-tight text-text">PBL Blocks</h2>
                <Link
                    v-if="can.create"
                    :href="route('blocks.create')"
                    class="rounded-md bg-accent px-4 py-2 text-sm font-medium text-accent-contrast hover:bg-accent-hover"
                >
                    New Block
                </Link>
            </div>
        </template>

        <div class="py-12">
            <div class="mx-auto max-w-7xl sm:px-6 lg:px-8">
                <div class="overflow-hidden bg-surface shadow-sm sm:rounded-lg">
                    <div class="p-6">
                        <div v-if="blocks.data.length === 0" class="py-8 text-center text-muted">
                            No PBL blocks yet.
                        </div>
                        <table v-else class="min-w-full divide-y divide-border">
                            <thead>
                                <tr>
                                    <th class="px-4 py-3 text-left text-xs font-medium uppercase tracking-wider text-muted">Name</th>
                                    <th class="px-4 py-3 text-left text-xs font-medium uppercase tracking-wider text-muted">Program</th>
                                    <th class="px-4 py-3 text-left text-xs font-medium uppercase tracking-wider text-muted">Term</th>
                                    <th class="px-4 py-3 text-left text-xs font-medium uppercase tracking-wider text-muted">Status</th>
                                    <th class="px-4 py-3"></th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-border">
                                <tr v-for="block in blocks.data" :key="block.id">
                                    <td class="px-4 py-3 font-medium text-text">{{ block.name }}</td>
                                    <td class="px-4 py-3 text-muted">{{ block.study_program?.name }}</td>
                                    <td class="px-4 py-3 text-muted">{{ block.academic_term?.name }}</td>
                                    <td class="px-4 py-3">
                                        <span class="inline-flex rounded-full px-2 text-xs font-semibold leading-5"
                                            :class="{
                                                'bg-warning-subtle text-warning-text': block.status === 'setup',
                                                'bg-info-subtle text-info-text': block.status === 'proposal',
                                                'bg-success-subtle text-success-text': block.status === 'active',
                                                'bg-warning-subtle text-warning-text': block.status === 'grading',
                                                'bg-surface-sunken text-text': block.status === 'completed',
                                            }"
                                        >
                                            {{ block.status }}
                                        </span>
                                    </td>
                                    <td class="px-4 py-3 text-right">
                                        <Link :href="route('blocks.show', block.id)" class="text-sm text-accent hover:text-accent-hover">
                                            View
                                        </Link>
                                    </td>
                                </tr>
                            </tbody>
                        </table>

                        <!-- Pagination -->
                        <div v-if="blocks.last_page > 1" class="mt-6 flex justify-center gap-2">
                            <Link
                                v-for="link in blocks.links"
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
