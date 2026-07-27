<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head } from '@inertiajs/vue3';

defineProps({
    program: Object,
    summary: Object,
});
</script>

<template>
    <Head :title="`Analitik — ${program.name}`" />
    <AuthenticatedLayout>
        <template #header>
            <h2 class="text-xl font-semibold text-gray-800">Analitik Program — {{ program.name }}</h2>
        </template>

        <div class="py-8 max-w-5xl mx-auto px-4 space-y-6">

            <div class="grid grid-cols-2 gap-4">
                <div class="bg-white rounded-lg shadow p-4 text-center">
                    <div class="text-2xl font-bold text-indigo-600">{{ summary.total_blocks }}</div>
                    <div class="text-sm text-gray-500">Blok PBL</div>
                </div>
                <div class="bg-white rounded-lg shadow p-4 text-center">
                    <div class="text-2xl font-bold text-indigo-600">{{ summary.total_students }}</div>
                    <div class="text-sm text-gray-500">Mahasiswa</div>
                </div>
            </div>

            <div class="bg-white rounded-lg shadow p-6">
                <h3 class="font-semibold text-gray-700 mb-4">Capaian CPL</h3>
                <table class="w-full text-sm">
                    <thead class="bg-gray-50 text-gray-600 text-left">
                        <tr>
                            <th class="px-4 py-3">CPL</th>
                            <th class="px-4 py-3 text-center">Rata-rata</th>
                            <th class="px-4 py-3">Tren per Blok</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100">
                        <tr v-for="c in summary.cpl_attainments" :key="c.code">
                            <td class="px-4 py-3">{{ c.code }} — {{ c.name }}</td>
                            <td class="px-4 py-3 text-center font-medium">{{ c.avg_score?.toFixed(1) ?? '—' }}</td>
                            <td class="px-4 py-3 text-gray-500 text-xs">
                                {{ c.trend?.map(v => v?.toFixed(0) ?? '—').join(' → ') || '—' }}
                            </td>
                        </tr>
                        <tr v-if="!summary.cpl_attainments?.length">
                            <td colspan="3" class="px-4 py-6 text-center text-gray-400">Belum ada data CPL.</td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>
    </AuthenticatedLayout>
</template>
