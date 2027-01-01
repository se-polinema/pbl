<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { useForm } from '@inertiajs/vue3';
import { Head } from '@inertiajs/vue3';

const props = defineProps({
    block: Object,
    lecturers: Array,
    status: Object,
    blockQuestions: Array,
    lecturerQuestions: Array,
    can: Object,
});

const blockLabels = {
    overall:     'Pengalaman PBL secara keseluruhan',
    relevance:   'Relevansi proyek dengan bidang studi',
    methodology: 'Efektivitas metode PBL',
    support:     'Dukungan dari dosen/koordinator',
};

const lecturerLabels = {
    teaching_quality: 'Kualitas pengajaran',
    feedback_quality: 'Kualitas feedback/penilaian',
    availability:     'Ketersediaan untuk konsultasi',
};

const blockForm = useForm({
    responses: { overall: 4, relevance: 4, methodology: 4, support: 4, comment: '' },
});

const lecturerForms = {};
props.lecturers.forEach(bl => {
    lecturerForms[bl.user_id] = useForm({
        lecturer_id: bl.user_id,
        responses: { teaching_quality: 4, feedback_quality: 4, availability: 4, comment: '' },
    });
});

const submitBlock = () => {
    blockForm.post(route('teaching-evaluations.block', { pblBlock: props.block.id }), { preserveScroll: true });
};

const submitLecturer = (userId) => {
    lecturerForms[userId].post(route('teaching-evaluations.lecturer', { pblBlock: props.block.id }), { preserveScroll: true });
};

const lecturerDone = (userId) =>
    props.status.lecturer_status?.find(s => s.lecturer_id === userId)?.done ?? false;
</script>

<template>
    <Head :title="`Evaluasi — ${block.name}`" />
    <AuthenticatedLayout>
        <template #header>
            <h2 class="text-xl font-semibold text-gray-800">Evaluasi PBL — {{ block.name }}</h2>
        </template>

        <div class="py-8 max-w-3xl mx-auto px-4 space-y-6">

            <div class="bg-white rounded-lg shadow p-6">
                <div class="flex items-center justify-between mb-4">
                    <h3 class="font-semibold text-gray-700">Evaluasi Blok PBL</h3>
                    <span v-if="status.block_done" class="text-green-600 text-sm font-medium">✅ Sudah dievaluasi</span>
                </div>
                <template v-if="!status.block_done && can.submit">
                    <div v-for="q in blockQuestions" :key="q" class="mb-4">
                        <label class="block text-sm text-gray-600 mb-1">{{ blockLabels[q] ?? q }}</label>
                        <div class="flex gap-2">
                            <button v-for="n in [1,2,3,4,5]" :key="n"
                                @click="blockForm.responses[q] = n"
                                :class="blockForm.responses[q] >= n ? 'text-amber-400' : 'text-gray-200'"
                                class="text-2xl leading-none">★</button>
                        </div>
                    </div>
                    <textarea v-model="blockForm.responses.comment" placeholder="Komentar/saran (opsional)"
                        class="w-full border rounded p-2 text-sm mb-3" rows="3" />
                    <button @click="submitBlock" :disabled="blockForm.processing"
                        class="bg-teal-600 text-white px-4 py-2 rounded text-sm hover:bg-teal-700 disabled:opacity-50">
                        Kirim Evaluasi Blok
                    </button>
                </template>
                <p v-else-if="status.block_done" class="text-sm text-gray-500">Terima kasih atas evaluasi Anda.</p>
            </div>

            <div v-for="bl in lecturers" :key="bl.user_id" class="bg-white rounded-lg shadow p-6">
                <div class="flex items-center justify-between mb-4">
                    <h3 class="font-semibold text-gray-700">
                        {{ bl.user?.name }}
                        <span class="text-gray-400 font-normal text-sm ml-2">— {{ bl.course?.name }}</span>
                    </h3>
                    <span v-if="lecturerDone(bl.user_id)" class="text-green-600 text-sm font-medium">✅ Sudah</span>
                </div>
                <template v-if="can.submit && !lecturerDone(bl.user_id) && lecturerForms[bl.user_id]">
                    <div v-for="q in lecturerQuestions" :key="q" class="mb-4">
                        <label class="block text-sm text-gray-600 mb-1">{{ lecturerLabels[q] ?? q }}</label>
                        <div class="flex gap-2">
                            <button v-for="n in [1,2,3,4,5]" :key="n"
                                @click="lecturerForms[bl.user_id].responses[q] = n"
                                :class="lecturerForms[bl.user_id].responses[q] >= n ? 'text-amber-400' : 'text-gray-200'"
                                class="text-2xl leading-none">★</button>
                        </div>
                    </div>
                    <textarea v-model="lecturerForms[bl.user_id].responses.comment"
                        placeholder="Komentar (opsional)" class="w-full border rounded p-2 text-sm mb-3" rows="2" />
                    <button @click="submitLecturer(bl.user_id)"
                        :disabled="lecturerForms[bl.user_id].processing"
                        class="bg-indigo-600 text-white px-4 py-2 rounded text-sm hover:bg-indigo-700 disabled:opacity-50">
                        Kirim Evaluasi
                    </button>
                </template>
            </div>
        </div>
    </AuthenticatedLayout>
</template>
