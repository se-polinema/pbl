<script setup>
import TeamHubLayout from '@/Layouts/TeamHubLayout.vue';
import PrimaryButton from '@/Components/PrimaryButton.vue';
import { Head, useForm } from '@inertiajs/vue3';

const props = defineProps({
    hub: Object,
    team: Object,
    contributions: Array,
    logbook: Object,
    individualGrades: Array,
    can: Object,
});

const form = useForm({});

function recalculate() {
    form.post(route('contributions.recalculate', props.team.id), { preserveScroll: true });
}
</script>

<template>
    <Head :title="`Kontribusi — ${team.name}`" />
    <TeamHubLayout :hub="hub">

        <div class="max-w-5xl space-y-6 rounded-md bg-gray-100 p-4 text-gray-900 [color-scheme:light]">

            <div v-if="can.recalculate" class="flex justify-end">
                <PrimaryButton :disabled="form.processing" @click="recalculate">Hitung Ulang</PrimaryButton>
            </div>

            <div class="bg-white rounded-lg shadow overflow-x-auto">
                <div class="px-4 py-3 border-b font-semibold text-gray-700">Data Aktivitas Anggota</div>
                <table class="w-full text-sm">
                    <thead class="bg-gray-50 text-gray-600 text-left">
                        <tr>
                            <th class="px-4 py-3">Anggota</th>
                            <th class="px-4 py-3 text-center">Jam Logbook</th>
                            <th class="px-4 py-3 text-center">Tepat Waktu</th>
                            <th class="px-4 py-3 text-center">Terlambat</th>
                            <th class="px-4 py-3 text-center">Minggu Tidak Dikirim</th>
                            <th class="px-4 py-3 text-center">Commit Terverifikasi</th>
                            <th class="px-4 py-3 text-center">Tugas Selesai</th>
                            <th class="px-4 py-3 text-center">Skor Peer</th>
                            <th class="px-4 py-3 text-center">Skor Self</th>
                            <th class="px-4 py-3 text-center">Faktor</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100">
                        <tr v-for="c in contributions" :key="c.id" class="hover:bg-gray-50">
                            <td class="px-4 py-3 font-medium">{{ c.user?.name ?? '—' }}</td>
                            <td class="px-4 py-3 text-center">{{ c.logbook_hours }}</td>
                            <td class="px-4 py-3 text-center">{{ logbook[c.user_id]?.onTimeHours ?? 0 }}</td>
                            <td class="px-4 py-3 text-center">{{ logbook[c.user_id]?.lateHours ?? 0 }}</td>
                            <td class="px-4 py-3 text-center">{{ logbook[c.user_id]?.weeksMissing ?? 0 }}</td>
                            <td class="px-4 py-3 text-center">{{ c.verified_commits }}</td>
                            <td class="px-4 py-3 text-center">{{ c.tasks_completed }}</td>
                            <td class="px-4 py-3 text-center">{{ c.peer_score ?? '—' }}</td>
                            <td class="px-4 py-3 text-center">{{ c.self_score ?? '—' }}</td>
                            <td class="px-4 py-3 text-center">
                                <span :class="{
                                    'text-green-600': c.contribution_factor >= 1.0,
                                    'text-yellow-600': c.contribution_factor >= 0.8 && c.contribution_factor < 1.0,
                                    'text-red-600': c.contribution_factor < 0.8,
                                }" class="font-semibold">
                                    {{ parseFloat(c.contribution_factor).toFixed(2) }}
                                </span>
                            </td>
                        </tr>
                        <tr v-if="!contributions.length">
                            <td colspan="10" class="px-4 py-6 text-center text-gray-400">Belum ada data kontribusi.</td>
                        </tr>
                    </tbody>
                </table>
            </div>

            <div class="bg-white rounded-lg shadow overflow-x-auto">
                <div class="px-4 py-3 border-b font-semibold text-gray-700">Nilai Individual</div>
                <table class="w-full text-sm">
                    <thead class="bg-gray-50 text-gray-600 text-left">
                        <tr>
                            <th class="px-4 py-3">Anggota</th>
                            <th class="px-4 py-3 text-center">Nilai Proyek</th>
                            <th class="px-4 py-3 text-center">Faktor Kontribusi</th>
                            <th class="px-4 py-3 text-center">Nilai Individual</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100">
                        <tr v-for="g in individualGrades" :key="g.user_id" class="hover:bg-gray-50">
                            <td class="px-4 py-3 font-medium">{{ g.name }}</td>
                            <td class="px-4 py-3 text-center">{{ g.project_grade }}</td>
                            <td class="px-4 py-3 text-center">{{ g.contribution_factor }}</td>
                            <td class="px-4 py-3 text-center font-bold text-indigo-700">{{ g.individual_grade }}</td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>
    </TeamHubLayout>
</template>
