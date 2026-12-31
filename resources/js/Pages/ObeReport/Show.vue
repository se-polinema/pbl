<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { useForm } from '@inertiajs/vue3';
import { Head } from '@inertiajs/vue3';

const props = defineProps({
    block: Object,
    report: Object,
    can: Object,
});

const generateForm = useForm({ improvement_actions: props.report?.improvement_actions ?? '' });
const finalizeForm = useForm({ improvement_actions: props.report?.improvement_actions ?? '' });

const generate = () => {
    generateForm.post(route('obe-reports.generate', { pblBlock: props.block.id }), { preserveScroll: true });
};

const finalize = () => {
    if (!props.report) return;
    finalizeForm.post(route('obe-reports.finalize', { obeReport: props.report.id }), { preserveScroll: true });
};

const scoreColor = (score) => {
    if (!score) return 'text-gray-400';
    if (score >= 75) return 'text-green-600';
    if (score >= 60) return 'text-yellow-600';
    return 'text-red-600';
};
</script>

<template>
    <Head :title="`Laporan OBE — ${block.name}`" />
    <AuthenticatedLayout>
        <template #header>
            <div class="flex items-center justify-between">
                <h2 class="text-xl font-semibold text-gray-800">Laporan OBE — {{ block.name }}</h2>
                <span v-if="report?.status === 'finalized'"
                    class="bg-green-100 text-green-700 px-3 py-1 rounded-full text-sm font-medium">
                    ✅ Finalized
                </span>
            </div>
        </template>

        <div class="py-8 max-w-5xl mx-auto px-4 space-y-6">

            <div v-if="can.generate" class="bg-white rounded-lg shadow p-6">
                <h3 class="font-semibold text-gray-700 mb-3">{{ report ? 'Regenerasi Laporan' : 'Buat Laporan OBE' }}</h3>
                <textarea v-model="generateForm.improvement_actions"
                    placeholder="Rencana tindak lanjut (opsional)"
                    class="w-full border rounded p-2 text-sm mb-3" rows="4" />
                <button @click="generate" :disabled="generateForm.processing"
                    class="bg-indigo-600 text-white px-4 py-2 rounded text-sm hover:bg-indigo-700 disabled:opacity-50">
                    {{ report ? 'Regenerasi' : 'Generate Laporan' }}
                </button>
            </div>

            <template v-if="report">
                <div class="bg-white rounded-lg shadow p-6">
                    <h3 class="font-semibold text-gray-700 mb-3">Capaian CPMK</h3>
                    <div v-if="report.cpmk_summary?.length" class="space-y-3">
                        <div v-for="c in report.cpmk_summary" :key="c.cpmk_id">
                            <div class="flex justify-between text-sm mb-1">
                                <span>{{ c.code }} — {{ c.description }}</span>
                                <span :class="scoreColor(c.avg_score)" class="font-semibold">{{ c.avg_score?.toFixed(1) ?? '—' }}</span>
                            </div>
                            <div class="w-full bg-gray-100 rounded-full h-2">
                                <div class="bg-indigo-500 h-2 rounded-full"
                                    :style="{ width: `${Math.min(100, c.avg_score ?? 0)}%` }"></div>
                            </div>
                        </div>
                    </div>
                    <p v-else class="text-sm text-gray-400">Belum ada data capaian CPMK.</p>
                </div>

                <div class="bg-white rounded-lg shadow p-6">
                    <h3 class="font-semibold text-gray-700 mb-3">Capaian CPL</h3>
                    <table v-if="report.cpl_summary?.length" class="w-full text-sm">
                        <thead class="text-left text-gray-500 border-b">
                            <tr><th class="pb-2">CPL</th><th class="pb-2 text-center">Rata-rata</th></tr>
                        </thead>
                        <tbody>
                            <tr v-for="c in report.cpl_summary" :key="c.cpl_id" class="border-b last:border-0">
                                <td class="py-2">{{ c.code }} — {{ c.description }}</td>
                                <td class="py-2 text-center font-bold" :class="scoreColor(c.avg_score)">
                                    {{ c.avg_score?.toFixed(1) ?? '—' }}
                                </td>
                            </tr>
                        </tbody>
                    </table>
                    <p v-else class="text-sm text-gray-400">Belum ada data capaian CPL.</p>
                </div>

                <div class="bg-white rounded-lg shadow p-6">
                    <h3 class="font-semibold text-gray-700 mb-3">Evaluasi Pengajaran</h3>
                    <div class="mb-2 text-sm">
                        Rata-rata evaluasi blok:
                        <span class="font-bold text-indigo-600">{{ report.eval_summary?.block_avg?.toFixed(1) ?? '—' }}</span>
                        ({{ report.eval_summary?.block_count ?? 0 }} responden)
                    </div>
                    <table v-if="report.eval_summary?.lecturer_evals?.length" class="w-full text-sm mt-3">
                        <thead class="text-left text-gray-500 border-b">
                            <tr><th class="pb-2">Dosen</th><th class="pb-2 text-center">Rata-rata</th><th class="pb-2 text-center">Responden</th></tr>
                        </thead>
                        <tbody>
                            <tr v-for="e in report.eval_summary.lecturer_evals" :key="e.lecturer_id" class="border-b last:border-0">
                                <td class="py-2">{{ e.name }}</td>
                                <td class="py-2 text-center font-bold text-teal-700">{{ e.avg_score?.toFixed(1) }}</td>
                                <td class="py-2 text-center text-gray-500">{{ e.count }}</td>
                            </tr>
                        </tbody>
                    </table>
                </div>

                <div class="bg-white rounded-lg shadow p-6">
                    <h3 class="font-semibold text-gray-700 mb-3">Rencana Tindak Lanjut</h3>
                    <p v-if="report.status === 'finalized' || !can.finalize" class="text-sm text-gray-700 whitespace-pre-wrap">
                        {{ report.improvement_actions || 'Tidak ada catatan.' }}
                    </p>
                    <template v-else>
                        <textarea v-model="finalizeForm.improvement_actions"
                            placeholder="Rencana perbaikan untuk siklus berikutnya..."
                            class="w-full border rounded p-2 text-sm mb-3" rows="5" />
                        <button @click="finalize" :disabled="finalizeForm.processing"
                            class="bg-green-700 text-white px-4 py-2 rounded text-sm hover:bg-green-800 disabled:opacity-50">
                            Finalisasi Laporan
                        </button>
                    </template>
                </div>
            </template>
        </div>
    </AuthenticatedLayout>
</template>
