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
                <h2 class="text-xl font-semibold leading-tight text-gray-800">PBL Blocks</h2>
                <Link
                    v-if="can.create"
                    :href="route('blocks.create')"
                    class="rounded-md bg-indigo-600 px-4 py-2 text-sm font-medium text-white hover:bg-indigo-700"
                >
                    New Block
                </Link>
            </div>
        </template>

        <div class="py-12">
            <div class="mx-auto max-w-7xl sm:px-6 lg:px-8">
                <div class="overflow-hidden bg-white shadow-sm sm:rounded-lg">
                    <div class="p-6">
                        <div v-if="blocks.data.length === 0" class="py-8 text-center text-gray-500">
                            No PBL blocks yet.
                        </div>
                        <table v-else class="min-w-full divide-y divide-gray-200">
                            <thead>
                                <tr>
                                    <th class="px-4 py-3 text-left text-xs font-medium uppercase tracking-wider text-gray-500">Name</th>
                                    <th class="px-4 py-3 text-left text-xs font-medium uppercase tracking-wider text-gray-500">Program</th>
                                    <th class="px-4 py-3 text-left text-xs font-medium uppercase tracking-wider text-gray-500">Term</th>
                                    <th class="px-4 py-3 text-left text-xs font-medium uppercase tracking-wider text-gray-500">Status</th>
                                    <th class="px-4 py-3"></th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-gray-200">
                                <tr v-for="block in blocks.data" :key="block.id">
                                    <td class="px-4 py-3 font-medium text-gray-900">{{ block.name }}</td>
                                    <td class="px-4 py-3 text-gray-600">{{ block.study_program?.name }}</td>
                                    <td class="px-4 py-3 text-gray-600">{{ block.academic_term?.name }}</td>
                                    <td class="px-4 py-3">
                                        <span class="inline-flex rounded-full px-2 text-xs font-semibold leading-5"
                                            :class="{
                                                'bg-yellow-100 text-yellow-800': block.status === 'setup',
                                                'bg-blue-100 text-blue-800': block.status === 'proposal',
                                                'bg-green-100 text-green-800': block.status === 'active',
                                                'bg-orange-100 text-orange-800': block.status === 'grading',
                                                'bg-gray-100 text-gray-800': block.status === 'completed',
                                            }"
                                        >
                                            {{ block.status }}
                                        </span>
                                    </td>
                                    <td class="px-4 py-3 text-right">
                                        <Link :href="route('blocks.show', block.id)" class="text-sm text-indigo-600 hover:text-indigo-900">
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
