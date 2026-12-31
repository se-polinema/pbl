<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { useForm, Head } from '@inertiajs/vue3';

const props = defineProps({
    team: Object,
    milestone: Object,
    defense: Object,
    criteria: Object,
    members: Array,
    averageScore: Number,
    can: Object,
});

const scheduleForm = useForm({
    scheduled_at: props.defense?.scheduled_at?.substring(0, 16) ?? '',
    location: props.defense?.location ?? '',
    duration_minutes: props.defense?.duration_minutes ?? 60,
    panel_user_ids: props.defense?.panel_user_ids ?? [],
});

const scoreForm = useForm({
    scores: { presentation: 3, q_and_a: 3, innovation: 3, impact: 3 },
    notes: '',
});

const verdictForm = useForm({
    verdict: '',
    verdict_notes: '',
});

const criteriaLabels = {
    presentation: 'Presentasi (30%)',
    q_and_a: 'Tanya Jawab (25%)',
    innovation: 'Inovasi (25%)',
    impact: 'Dampak (20%)',
};

const submitSchedule = () => {
    scheduleForm.post(route('defense.schedule', {
        team: props.team.id,
        milestone: props.milestone.id,
    }), { preserveScroll: true });
};

const submitScore = () => {
    if (!props.defense) return;
    scoreForm.post(route('defense.score', { defense: props.defense.id }), { preserveScroll: true });
};

const submitVerdict = () => {
    if (!props.defense) return;
    verdictForm.post(route('defense.verdict', { defense: props.defense.id }), { preserveScroll: true });
};

const verdictColors = {
    pass: 'bg-green-100 text-green-700',
    revise: 'bg-yellow-100 text-yellow-700',
    fail: 'bg-red-100 text-red-700',
};
</script>

<template>
    <Head :title="`Sidang — ${team.name}`" />
    <AuthenticatedLayout>
        <template #header>
            <h2 class="text-xl font-semibold text-gray-800">Sidang Akhir — {{ team.name }}</h2>
        </template>

        <div class="py-8 max-w-4xl mx-auto px-4 space-y-6">

            <div v-if="defense?.verdict" class="flex items-center gap-3">
                <span :class="verdictColors[defense.verdict]" class="px-4 py-2 rounded-full font-bold text-lg">
                    {{ defense.verdict.toUpperCase() }}
                </span>
                <span v-if="averageScore !== null" class="text-gray-500 text-sm">Rata-rata panel: {{ averageScore.toFixed(1) }}</span>
            </div>

            <div v-if="defense && !can.schedule" class="bg-white rounded-lg shadow p-6 text-sm text-gray-700">
                <h3 class="font-semibold text-gray-700 mb-2">Jadwal Sidang</h3>
                <p>{{ new Date(defense.scheduled_at).toLocaleString('id-ID') }} · {{ defense.location }} · {{ defense.duration_minutes }} menit</p>
            </div>

            <div v-if="can.schedule" class="bg-white rounded-lg shadow p-6">
                <h3 class="font-semibold text-gray-700 mb-4">Jadwal Sidang</h3>
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-sm text-gray-600 mb-1">Waktu</label>
                        <input type="datetime-local" v-model="scheduleForm.scheduled_at"
                            class="w-full border rounded p-2 text-sm" />
                    </div>
                    <div>
                        <label class="block text-sm text-gray-600 mb-1">Lokasi</label>
                        <input type="text" v-model="scheduleForm.location" placeholder="Ruang sidang / link online"
                            class="w-full border rounded p-2 text-sm" />
                    </div>
                    <div>
                        <label class="block text-sm text-gray-600 mb-1">Durasi (menit)</label>
                        <input type="number" v-model="scheduleForm.duration_minutes" min="15" max="300"
                            class="w-full border rounded p-2 text-sm" />
                    </div>
                </div>
                <button @click="submitSchedule" :disabled="scheduleForm.processing"
                    class="mt-4 bg-indigo-600 text-white px-4 py-2 rounded text-sm hover:bg-indigo-700 disabled:opacity-50">
                    Simpan Jadwal
                </button>
            </div>

            <div v-if="can.score" class="bg-white rounded-lg shadow p-6">
                <h3 class="font-semibold text-gray-700 mb-4">Nilai Panel (Saya)</h3>
                <div v-for="(label, key) in criteriaLabels" :key="key" class="mb-3">
                    <label class="block text-sm text-gray-600 mb-1">{{ label }}</label>
                    <div class="flex gap-2">
                        <button v-for="n in [1,2,3,4]" :key="n"
                            @click="scoreForm.scores[key] = n"
                            :class="scoreForm.scores[key] === n ? 'bg-indigo-600 text-white' : 'bg-gray-100 text-gray-700'"
                            class="w-10 h-10 rounded font-medium text-sm">{{ n }}</button>
                    </div>
                </div>
                <textarea v-model="scoreForm.notes" placeholder="Catatan (opsional)"
                    class="mt-2 w-full border rounded p-2 text-sm" rows="2" />
                <button @click="submitScore" :disabled="scoreForm.processing"
                    class="mt-3 bg-indigo-600 text-white px-4 py-2 rounded text-sm hover:bg-indigo-700 disabled:opacity-50">
                    Kirim Nilai
                </button>
            </div>

            <div v-if="defense?.scores?.length" class="bg-white rounded-lg shadow p-6">
                <h3 class="font-semibold text-gray-700 mb-3">Rekapitulasi Nilai Panel</h3>
                <table class="w-full text-sm">
                    <thead class="text-left text-gray-500 border-b">
                        <tr>
                            <th class="pb-2">Penguji</th>
                            <th class="pb-2 text-center">Total</th>
                            <th class="pb-2">Catatan</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr v-for="s in defense.scores" :key="s.id" class="border-b last:border-0">
                            <td class="py-2">{{ s.panelist?.name ?? '—' }}</td>
                            <td class="py-2 text-center font-bold">{{ parseFloat(s.total_score).toFixed(1) }}</td>
                            <td class="py-2 text-gray-500">{{ s.notes ?? '—' }}</td>
                        </tr>
                    </tbody>
                </table>
                <div class="mt-2 text-right font-semibold text-indigo-700">Rata-rata: {{ averageScore?.toFixed(1) }}</div>
            </div>

            <div v-if="can.verdict && !defense.verdict" class="bg-white rounded-lg shadow p-6">
                <h3 class="font-semibold text-gray-700 mb-4">Tetapkan Verdict</h3>
                <div class="flex gap-3 mb-3">
                    <button v-for="v in ['pass','revise','fail']" :key="v"
                        @click="verdictForm.verdict = v"
                        :class="{
                            'bg-green-600 text-white': v === 'pass' && verdictForm.verdict === v,
                            'bg-yellow-500 text-white': v === 'revise' && verdictForm.verdict === v,
                            'bg-red-600 text-white': v === 'fail' && verdictForm.verdict === v,
                            'bg-gray-100 text-gray-700': verdictForm.verdict !== v,
                        }"
                        class="px-4 py-2 rounded font-medium text-sm capitalize">{{ v }}</button>
                </div>
                <textarea v-model="verdictForm.verdict_notes" placeholder="Catatan verdict"
                    class="w-full border rounded p-2 text-sm mb-3" rows="2" />
                <button @click="submitVerdict" :disabled="verdictForm.processing || !verdictForm.verdict"
                    class="bg-gray-800 text-white px-4 py-2 rounded text-sm hover:bg-gray-900 disabled:opacity-50">
                    Simpan Verdict
                </button>
            </div>
        </div>
    </AuthenticatedLayout>
</template>
