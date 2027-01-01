<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head } from '@inertiajs/vue3';

defineProps({
    block: Object,
    summary: Object,
});
</script>

<template>
    <Head :title="`Analitik — ${block.name}`" />
    <AuthenticatedLayout>
        <template #header>
            <h2 class="text-xl font-semibold text-text">Analitik Blok — {{ block.name }}</h2>
        </template>

        <div class="py-8 max-w-5xl mx-auto px-4 space-y-6">

            <div class="grid grid-cols-2 md:grid-cols-4 gap-4">
                <div class="bg-surface rounded-lg shadow p-4 text-center">
                    <div class="text-2xl font-bold text-accent">{{ summary.total_teams }}</div>
                    <div class="text-sm text-muted">Tim</div>
                </div>
                <div class="bg-surface rounded-lg shadow p-4 text-center">
                    <div class="text-2xl font-bold text-accent">{{ summary.total_students }}</div>
                    <div class="text-sm text-muted">Mahasiswa</div>
                </div>
                <div class="bg-surface rounded-lg shadow p-4 text-center">
                    <div class="text-2xl font-bold text-info-text">{{ summary.avg_cpmk_score?.toFixed(1) ?? '—' }}</div>
                    <div class="text-sm text-muted">Rata-rata CPMK</div>
                </div>
                <div class="bg-surface rounded-lg shadow p-4 text-center">
                    <div class="text-2xl font-bold text-info-text">{{ summary.avg_cpl_score?.toFixed(1) ?? '—' }}</div>
                    <div class="text-sm text-muted">Rata-rata CPL</div>
                </div>
            </div>

            <div class="bg-surface rounded-lg shadow p-6">
                <h3 class="font-semibold text-text mb-4">Capaian CPMK</h3>
                <div v-if="summary.cpmk_attainments?.length" class="space-y-3">
                    <div v-for="c in summary.cpmk_attainments" :key="c.code">
                        <div class="flex justify-between text-sm mb-1">
                            <span>{{ c.code }} — {{ c.name }}</span>
                            <span class="font-medium">{{ c.avg_score?.toFixed(1) ?? '—' }}</span>
                        </div>
                        <div class="w-full bg-surface-sunken rounded-full h-2">
                            <div class="bg-accent h-2 rounded-full"
                                :style="{ width: `${Math.min(100, c.avg_score ?? 0)}%` }"></div>
                        </div>
                    </div>
                </div>
                <p v-else class="text-sm text-muted">Belum ada data capaian.</p>
            </div>

            <div class="bg-surface rounded-lg shadow overflow-x-auto">
                <div class="px-4 py-3 border-b font-semibold text-text">Status Milestone</div>
                <table class="w-full text-sm">
                    <thead class="bg-surface-sunken text-muted text-left">
                        <tr>
                            <th class="px-4 py-3">Milestone</th>
                            <th class="px-4 py-3">Status</th>
                            <th class="px-4 py-3 text-center">Submitted</th>
                            <th class="px-4 py-3 text-center">Accepted</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-border">
                        <tr v-for="m in summary.milestones" :key="m.label">
                            <td class="px-4 py-3">{{ m.label }}</td>
                            <td class="px-4 py-3">
                                <span :class="{
                                    'bg-success-subtle text-success-text': m.status === 'closed',
                                    'bg-warning-subtle text-warning-text': m.status === 'open',
                                    'bg-surface-sunken text-muted': m.status === 'upcoming',
                                }" class="px-2 py-1 rounded-full text-xs font-medium">
                                    {{ m.status }}
                                </span>
                            </td>
                            <td class="px-4 py-3 text-center">{{ m.teams_submitted }}</td>
                            <td class="px-4 py-3 text-center">{{ m.teams_accepted }}</td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>
    </AuthenticatedLayout>
</template>
