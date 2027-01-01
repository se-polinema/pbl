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
                <h2 class="text-xl font-semibold leading-tight text-text">Tim PBL</h2>
                <Link
                    v-if="can.create"
                    :href="route('teams.create', { block_id: createBlockId })"
                    class="rounded-md bg-accent px-4 py-2 text-sm font-medium text-accent-contrast hover:bg-accent-hover"
                >
                    Buat Tim
                </Link>
            </div>
        </template>

        <div class="py-12">
            <div class="mx-auto max-w-7xl sm:px-6 lg:px-8">
                <div v-if="teams.data.length === 0" class="rounded-lg bg-surface p-6 text-center text-muted shadow">
                    Belum ada tim.
                </div>

                <div v-else class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
                    <div
                        v-for="team in teams.data"
                        :key="team.id"
                        class="rounded-lg bg-surface p-5 shadow transition hover:shadow-md"
                    >
                        <div class="flex items-start justify-between">
                            <div>
                                <h3 class="font-semibold text-text">{{ team.name }}</h3>
                                <p v-if="team.code" class="text-xs text-muted">{{ team.code }}</p>
                            </div>
                            <span
                                :class="{
                                    'bg-warning-subtle text-warning-text': team.status === 'forming',
                                    'bg-success-subtle text-success-text': team.status === 'active',
                                    'bg-surface-sunken text-text': team.status === 'completed',
                                }"
                                class="rounded-full px-2 py-0.5 text-xs font-medium capitalize"
                            >
                                {{ team.status }}
                            </span>
                        </div>

                        <p v-if="team.project" class="mt-2 text-sm text-accent">{{ team.project.title }}</p>
                        <p v-else class="mt-2 text-sm text-muted italic">Belum ada proyek</p>

                        <div class="mt-3 flex items-center justify-between text-xs text-muted">
                            <span>{{ team.join_mode === 'open' ? 'Terbuka' : 'Ditugaskan dosen' }}</span>
                        </div>

                        <button
                            v-if="team.can.join"
                            :disabled="joinForm.processing"
                            @click="joinForm.post(route('teams.join', team.id))"
                            class="mt-3 block w-full text-center text-sm font-medium text-accent hover:underline disabled:opacity-50"
                        >
                            Gabung Tim
                        </button>
                        <Link
                            v-if="team.can.view"
                            :href="route('teams.show', team.id)"
                            class="mt-3 block text-center text-sm font-medium text-accent hover:underline"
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
                            link.active ? 'bg-accent text-accent-contrast' : 'bg-surface text-text hover:bg-surface-sunken',
                            !link.url ? 'cursor-default !text-subtle' : '',
                        ]">{{ paginationLabel(link.label) }}</Link>
                </div>
            </div>
        </div>
    </AuthenticatedLayout>
</template>
