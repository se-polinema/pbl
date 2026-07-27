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
            <h2 class="text-xl font-semibold text-gray-800">Analitik Blok — {{ block.name }}</h2>
        </template>

        <div class="py-8 max-w-5xl mx-auto px-4 space-y-6">

            <div class="grid grid-cols-2 md:grid-cols-4 gap-4">
                <div class="bg-white rounded-lg shadow p-4 text-center">
                    <div class="text-2xl font-bold text-indigo-600">{{ summary.total_teams }}</div>
                    <div class="text-sm text-gray-500">Tim</div>
                </div>
                <div class="bg-white rounded-lg shadow p-4 text-center">
                    <div class="text-2xl font-bold text-indigo-600">{{ summary.total_students }}</div>
                    <div class="text-sm text-gray-500">Mahasiswa</div>
                </div>
                <div class="bg-white rounded-lg shadow p-4 text-center">
                    <div class="text-2xl font-bold text-teal-600">{{ summary.avg_cpmk_score?.toFixed(1) ?? '—' }}</div>
                    <div class="text-sm text-gray-500">Rata-rata CPMK</div>
                </div>
                <div class="bg-white rounded-lg shadow p-4 text-center">
                    <div class="text-2xl font-bold text-teal-600">{{ summary.avg_cpl_score?.toFixed(1) ?? '—' }}</div>
                    <div class="text-sm text-gray-500">Rata-rata CPL</div>
                </div>
            </div>

            <div class="bg-white rounded-lg shadow p-6">
                <h3 class="font-semibold text-gray-700 mb-4">Capaian CPMK</h3>
                <div v-if="summary.cpmk_attainments?.length" class="space-y-3">
                    <div v-for="c in summary.cpmk_attainments" :key="c.code">
                        <div class="flex justify-between text-sm mb-1">
                            <span>{{ c.code }} — {{ c.name }}</span>
                            <span class="font-medium">{{ c.avg_score?.toFixed(1) ?? '—' }}</span>
                        </div>
                        <div class="w-full bg-gray-100 rounded-full h-2">
                            <div class="bg-indigo-500 h-2 rounded-full"
                                :style="{ width: `${Math.min(100, c.avg_score ?? 0)}%` }"></div>
                        </div>
                    </div>
                </div>
                <p v-else class="text-sm text-gray-400">Belum ada data capaian.</p>
            </div>

            <div class="bg-white rounded-lg shadow overflow-x-auto">
                <div class="px-4 py-3 border-b font-semibold text-gray-700">Status Milestone</div>
                <table class="w-full text-sm">
                    <thead class="bg-gray-50 text-gray-600 text-left">
                        <tr>
                            <th class="px-4 py-3">Milestone</th>
                            <th class="px-4 py-3">Status</th>
                            <th class="px-4 py-3 text-center">Submitted</th>
                            <th class="px-4 py-3 text-center">Accepted</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100">
                        <tr v-for="m in summary.milestones" :key="m.label">
                            <td class="px-4 py-3">{{ m.label }}</td>
                            <td class="px-4 py-3">
                                <span :class="{
                                    'bg-green-100 text-green-700': m.status === 'closed',
                                    'bg-yellow-100 text-yellow-700': m.status === 'open',
                                    'bg-gray-100 text-gray-600': m.status === 'upcoming',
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
