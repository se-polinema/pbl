<script setup>
import { paginationLabel } from '@/lib/paginationLabel';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head, Link } from '@inertiajs/vue3';

import { useForm } from '@inertiajs/vue3';

const joinForm = useForm({});

defineProps({
    teams: Object,
    createBlockId: [Number, null],
    can: Object,
    blockId: [String, Number, null],
});
</script>

<template>
    <Head title="Tim PBL" />
    <AuthenticatedLayout>
        <template #header>
            <div class="flex items-center justify-between">
                <h2 class="text-xl font-semibold leading-tight text-gray-800">Tim PBL</h2>
                <Link
                    v-if="can.create"
                    :href="route('teams.create', { block_id: createBlockId })"
                    class="rounded-md bg-indigo-600 px-4 py-2 text-sm font-medium text-white hover:bg-indigo-700"
                >
                    Buat Tim
                </Link>
            </div>
        </template>

        <div class="py-12">
            <div class="mx-auto max-w-7xl sm:px-6 lg:px-8">
                <div v-if="teams.data.length === 0" class="rounded-lg bg-white p-6 text-center text-gray-500 shadow">
                    Belum ada tim.
                </div>

                <div v-else class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
                    <div
                        v-for="team in teams.data"
                        :key="team.id"
                        class="rounded-lg bg-white p-5 shadow transition hover:shadow-md"
                    >
                        <div class="flex items-start justify-between">
                            <div>
                                <h3 class="font-semibold text-gray-900">{{ team.name }}</h3>
                                <p v-if="team.code" class="text-xs text-gray-500">{{ team.code }}</p>
                            </div>
                            <span
                                :class="{
                                    'bg-yellow-100 text-yellow-800': team.status === 'forming',
                                    'bg-green-100 text-green-800': team.status === 'active',
                                    'bg-gray-100 text-gray-700': team.status === 'completed',
                                }"
                                class="rounded-full px-2 py-0.5 text-xs font-medium capitalize"
                            >
                                {{ team.status }}
                            </span>
                        </div>

                        <p v-if="team.project" class="mt-2 text-sm text-indigo-600">{{ team.project.title }}</p>
                        <p v-else class="mt-2 text-sm text-gray-400 italic">Belum ada proyek</p>

                        <div class="mt-3 flex items-center justify-between text-xs text-gray-500">
                            <span>{{ team.join_mode === 'open' ? 'Terbuka' : 'Ditugaskan dosen' }}</span>
                        </div>

                        <button
                            v-if="team.can.join"
                            :disabled="joinForm.processing"
                            @click="joinForm.post(route('teams.join', team.id))"
                            class="mt-3 block w-full text-center text-sm font-medium text-indigo-600 hover:underline disabled:opacity-50"
                        >
                            Gabung Tim
                        </button>
                        <Link
                            v-if="team.can.view"
                            :href="route('teams.show', team.id)"
                            class="mt-3 block text-center text-sm font-medium text-indigo-600 hover:underline"
                        >
                            Lihat Detail →
                        </Link>
                    </div>
                </div>

                <!-- Pagination -->
                <div v-if="teams.last_page > 1" class="mt-6 flex justify-center gap-2">
                    <Link
                        v-for="link in teams.links"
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
    </AuthenticatedLayout>
</template>
