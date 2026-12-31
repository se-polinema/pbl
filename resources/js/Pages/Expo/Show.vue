<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { useForm, Head } from '@inertiajs/vue3';

const props = defineProps({
    team: Object,
    feedbacks: Array,
    averageRating: Number,
    can: Object,
});

const feedbackForm = useForm({
    visitor_name: '',
    organization: '',
    rating: 4,
    comment: '',
});

const industryForm = useForm({
    contact_name: '',
    organization: '',
    rating: 4,
    comment: '',
    responses: {},
});

const submitFeedback = () => {
    feedbackForm.post(route('expo.feedback', { team: props.team.id }), {
        onSuccess: () => feedbackForm.reset(),
        preserveScroll: true,
    });
};

const submitIndustry = () => {
    industryForm.post(route('expo.industry-feedback', { team: props.team.id }), {
        onSuccess: () => industryForm.reset(),
        preserveScroll: true,
    });
};
</script>

<template>
    <Head :title="`Expo — ${team.name}`" />
    <AuthenticatedLayout>
        <template #header>
            <h2 class="text-xl font-semibold text-gray-800">Expo Feedback — {{ team.name }}</h2>
        </template>

        <div class="py-8 max-w-4xl mx-auto px-4 space-y-6">

            <div class="bg-white rounded-lg shadow p-6 flex items-center gap-6">
                <div class="text-center">
                    <div class="text-4xl font-bold text-amber-500">{{ averageRating?.toFixed(1) ?? '—' }}</div>
                    <div class="text-sm text-gray-500 mt-1">Rata-rata rating</div>
                </div>
                <div class="text-sm text-gray-600">{{ feedbacks.length }} feedback diterima</div>
            </div>

            <div v-if="can.feedback" class="bg-white rounded-lg shadow p-6">
                <h3 class="font-semibold text-gray-700 mb-4">Berikan Feedback (Pengunjung)</h3>
                <div class="grid grid-cols-1 md:grid-cols-2 gap-3 mb-3">
                    <input v-model="feedbackForm.visitor_name" placeholder="Nama (opsional)"
                        class="border rounded p-2 text-sm" />
                    <input v-model="feedbackForm.organization" placeholder="Institusi/Organisasi"
                        class="border rounded p-2 text-sm" />
                </div>
                <div class="mb-3">
                    <label class="block text-sm text-gray-600 mb-1">Rating</label>
                    <div class="flex gap-2">
                        <button v-for="n in [1,2,3,4,5]" :key="n"
                            @click="feedbackForm.rating = n"
                            :class="feedbackForm.rating >= n ? 'text-amber-500' : 'text-gray-300'"
                            class="text-2xl">★</button>
                    </div>
                </div>
                <textarea v-model="feedbackForm.comment" placeholder="Komentar/saran"
                    class="w-full border rounded p-2 text-sm mb-3" rows="3" />
                <button @click="submitFeedback" :disabled="feedbackForm.processing"
                    class="bg-amber-500 text-white px-4 py-2 rounded text-sm hover:bg-amber-600 disabled:opacity-50">
                    Kirim Feedback
                </button>
            </div>

            <div v-if="can.industryFeedback" class="bg-white rounded-lg shadow p-6">
                <h3 class="font-semibold text-gray-700 mb-4">Industry/Stakeholder Feedback</h3>
                <div class="grid grid-cols-1 md:grid-cols-2 gap-3 mb-3">
                    <input v-model="industryForm.contact_name" placeholder="Nama kontak"
                        class="border rounded p-2 text-sm" />
                    <input v-model="industryForm.organization" placeholder="Perusahaan/Lembaga *"
                        class="border rounded p-2 text-sm" required />
                </div>
                <div class="mb-3">
                    <label class="block text-sm text-gray-600 mb-1">Rating keseluruhan</label>
                    <div class="flex gap-2">
                        <button v-for="n in [1,2,3,4,5]" :key="n"
                            @click="industryForm.rating = n"
                            :class="industryForm.rating >= n ? 'text-amber-500' : 'text-gray-300'"
                            class="text-2xl">★</button>
                    </div>
                </div>
                <textarea v-model="industryForm.comment" placeholder="Feedback (relevansi industri, potensi implementasi, saran)"
                    class="w-full border rounded p-2 text-sm mb-3" rows="4" />
                <button @click="submitIndustry" :disabled="industryForm.processing"
                    class="bg-blue-700 text-white px-4 py-2 rounded text-sm hover:bg-blue-800 disabled:opacity-50">
                    Kirim Industry Feedback
                </button>
            </div>

            <div v-if="feedbacks.length" class="bg-white rounded-lg shadow p-6">
                <h3 class="font-semibold text-gray-700 mb-3">Semua Feedback</h3>
                <div v-for="f in feedbacks" :key="f.id" class="border-b last:border-0 py-3">
                    <div class="flex items-center justify-between mb-1">
                        <span class="font-medium text-sm">{{ f.visitor_name || 'Anonim' }}
                            <span v-if="f.organization" class="text-gray-400 font-normal">— {{ f.organization }}</span>
                        </span>
                        <div class="flex items-center gap-1">
                            <span class="text-amber-400 text-sm">{{ '★'.repeat(f.rating) }}{{ '☆'.repeat(5 - f.rating) }}</span>
                            <span class="text-xs bg-blue-100 text-blue-700 px-2 py-0.5 rounded-full ml-2">{{ f.type }}</span>
                        </div>
                    </div>
                    <p v-if="f.comment" class="text-sm text-gray-600">{{ f.comment }}</p>
                </div>
            </div>
        </div>
    </AuthenticatedLayout>
</template>
