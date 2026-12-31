<template>
    <Head :title="`Laporan — ${block.name}`" />
    <AuthenticatedLayout>
        <template #header>
            <h2 class="text-xl font-semibold text-gray-800">Laporan — {{ block.name }}</h2>
        </template>

        <div class="py-8 max-w-4xl mx-auto px-4 sm:px-6 lg:px-8 space-y-6">

            <!-- Block grade report -->
            <div class="bg-white rounded-xl shadow p-6">
                <h3 class="text-base font-semibold text-gray-900 mb-1">Rekap Nilai CPMK & CPL</h3>
                <p class="text-sm text-gray-500 mb-4">
                    Ekspor seluruh capaian CPMK dan CPL semua tim dalam satu file Excel (2 sheet).
                </p>
                <p v-if="!can.grades" class="text-sm text-gray-400">Tersedia setelah blok selesai.</p>
                <a v-else :href="route('reports.grades', block.id)"
                    class="inline-flex items-center gap-2 bg-green-600 text-white px-4 py-2 rounded-lg text-sm font-medium hover:bg-green-700 transition">
                    ⬇ Unduh grades.xlsx
                </a>
            </div>

            <!-- OBE PDF -->
            <div class="bg-white rounded-xl shadow p-6">
                <h3 class="text-base font-semibold text-gray-900 mb-1">Laporan OBE (PDF)</h3>
                <p class="text-sm text-gray-500 mb-4">
                    Laporan resmi OBE: ringkasan CPMK, CPL, evaluasi pengajaran, dan rekomendasi.
                    <span v-if="!obeReport" class="text-red-500"> (Laporan OBE belum dibuat)</span>
                    <span v-else-if="obeReport.status === 'finalized'" class="text-green-600"> — Difinalisasi</span>
                    <span v-else class="text-yellow-600"> — Draft</span>
                </p>
                <a v-if="obeReport" :href="route('reports.obe-pdf', block.id)"
                    class="inline-flex items-center gap-2 bg-red-600 text-white px-4 py-2 rounded-lg text-sm font-medium hover:bg-red-700 transition">
                    ⬇ Unduh obe-report.pdf
                </a>
                <Link v-else :href="route('obe-reports.show', block.id)"
                    class="inline-flex items-center gap-2 bg-gray-600 text-white px-4 py-2 rounded-lg text-sm font-medium hover:bg-gray-700 transition">
                    Buat Laporan OBE
                </Link>
            </div>

            <!-- Per-team logbook -->
            <div v-if="can.logbook" class="bg-white rounded-xl shadow p-6">
                <h3 class="text-base font-semibold text-gray-900 mb-4">Logbook Per Tim</h3>
                <div v-if="teams.length === 0" class="text-sm text-gray-400">Belum ada tim.</div>
                <ul class="divide-y divide-gray-100">
                    <li v-for="team in teams" :key="team.id"
                        class="py-3 flex items-center justify-between">
                        <span class="text-sm font-medium text-gray-800">{{ team.name }}</span>
                        <a :href="route('reports.logbook', team.id)"
                            class="text-sm text-blue-600 hover:underline">
                            ⬇ logbook.xlsx
                        </a>
                    </li>
                </ul>
            </div>

        </div>
    </AuthenticatedLayout>
</template>

<script setup>
import { Head, Link } from '@inertiajs/vue3'
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue'

defineProps({
    block:     Object,
    obeReport: Object,
    teams:     Array,
    can:       Object,
})
</script>
