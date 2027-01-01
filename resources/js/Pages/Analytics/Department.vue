<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head } from '@inertiajs/vue3';

defineProps({
    department: Object,
    summary: Object,
});
</script>

<template>
    <Head :title="`Analitik — ${department.name}`" />
    <AuthenticatedLayout>
        <template #header>
            <h2 class="text-xl font-semibold text-text">Analitik Jurusan — {{ department.name }}</h2>
        </template>

        <div class="py-8 max-w-4xl mx-auto px-4">
            <div class="bg-surface rounded-lg shadow overflow-x-auto">
                <div class="px-4 py-3 border-b font-semibold text-text">Perbandingan Program Studi</div>
                <table class="w-full text-sm">
                    <thead class="bg-surface-sunken text-muted text-left">
                        <tr>
                            <th class="px-4 py-3">Program Studi</th>
                            <th class="px-4 py-3 text-center">Rata-rata CPL</th>
                            <th class="px-4 py-3 text-center">Blok PBL</th>
                            <th class="px-4 py-3 text-center">Mahasiswa</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-border">
                        <tr v-for="p in summary.programs" :key="p.name" class="hover:bg-surface-sunken">
                            <td class="px-4 py-3 font-medium">{{ p.name }}</td>
                            <td class="px-4 py-3 text-center">
                                <span class="font-bold text-accent">{{ p.avg_cpl?.toFixed(1) ?? '—' }}</span>
                            </td>
                            <td class="px-4 py-3 text-center">{{ p.total_blocks }}</td>
                            <td class="px-4 py-3 text-center">{{ p.total_students }}</td>
                        </tr>
                        <tr v-if="!summary.programs?.length">
                            <td colspan="4" class="px-4 py-6 text-center text-muted">Belum ada data.</td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>
    </AuthenticatedLayout>
</template>
