<template>
    <Head :title="`Laporan — ${block.name}`" />
    <AuthenticatedLayout>
        <template #header>
            <h2 class="text-xl font-semibold text-text">Laporan — {{ block.name }}</h2>
        </template>

        <div class="py-8 max-w-4xl mx-auto px-4 sm:px-6 lg:px-8 space-y-6">

            <!-- Block grade report -->
            <div class="bg-surface rounded-xl shadow p-6">
                <h3 class="text-base font-semibold text-text mb-1">Rekap Nilai CPMK & CPL</h3>
                <p class="text-sm text-muted mb-4">
                    Ekspor seluruh capaian CPMK dan CPL semua tim dalam satu file Excel (2 sheet).
                </p>
                <p v-if="!can.grades" class="text-sm text-muted">Tersedia setelah blok selesai.</p>
                <a v-else :href="route('reports.grades', block.id)"
                    class="inline-flex items-center gap-2 bg-success text-accent-contrast px-4 py-2 rounded-lg text-sm font-medium hover:bg-success/90 transition">
                    ⬇ Unduh grades.xlsx
                </a>
            </div>

            <!-- OBE PDF -->
            <div class="bg-surface rounded-xl shadow p-6">
                <h3 class="text-base font-semibold text-text mb-1">Laporan OBE (PDF)</h3>
                <p class="text-sm text-muted mb-4">
                    Laporan resmi OBE: ringkasan CPMK, CPL, evaluasi pengajaran, dan rekomendasi.
                    <span v-if="!obeReport" class="text-danger-text"> (Laporan OBE belum dibuat)</span>
                    <span v-else-if="obeReport.status === 'finalized'" class="text-success-text"> — Difinalisasi</span>
                    <span v-else class="text-warning-text"> — Draft</span>
                </p>
                <a v-if="obeReport" :href="route('reports.obe-pdf', block.id)"
                    class="inline-flex items-center gap-2 bg-danger text-danger-contrast px-4 py-2 rounded-lg text-sm font-medium hover:bg-danger/90 transition">
                    ⬇ Unduh obe-report.pdf
                </a>
                <Link v-else :href="route('obe-reports.show', block.id)"
                    class="inline-flex items-center gap-2 bg-muted text-surface px-4 py-2 rounded-lg text-sm font-medium hover:bg-muted/90 transition">
                    Buat Laporan OBE
                </Link>
            </div>

            <!-- Per-team logbook -->
            <div v-if="can.logbook" class="bg-surface rounded-xl shadow p-6">
                <h3 class="text-base font-semibold text-text mb-4">Logbook Per Tim</h3>
                <div v-if="teams.length === 0" class="text-sm text-muted">Belum ada tim.</div>
                <ul class="divide-y divide-border">
                    <li v-for="team in teams" :key="team.id"
                        class="py-3 flex items-center justify-between">
                        <span class="text-sm font-medium text-text">{{ team.name }}</span>
                        <a :href="route('reports.logbook', team.id)"
                            class="text-sm text-accent hover:underline">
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
