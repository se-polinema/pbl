<script setup>
import { safeHref } from '@/lib/safeHref';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { useForm, Head } from '@inertiajs/vue3';

const props = defineProps({
    team: Object,
    checks: Array,
    latest: Object,
    can: Object,
});

const submitForm = useForm({ deliverable_id: '' });
const pollForm = useForm({});

const submit = () => {
    submitForm.post(route('originality.submit', { team: props.team.id }), { preserveScroll: true });
};

const poll = (checkId) => {
    pollForm.post(route('originality.poll', { team: props.team.id, originalityCheck: checkId }), { preserveScroll: true });
};

const statusColors = {
    pending: 'bg-gray-100 text-gray-600',
    processing: 'bg-yellow-100 text-yellow-700',
    completed: 'bg-green-100 text-green-700',
    failed: 'bg-red-100 text-red-700',
};
</script>

<template>
    <Head :title="`Originality Check — ${team.name}`" />
    <AuthenticatedLayout>
        <template #header>
            <h2 class="text-xl font-semibold text-gray-800">Originality Check — {{ team.name }}</h2>
        </template>

        <div class="py-8 max-w-3xl mx-auto px-4 space-y-6">

            <div v-if="latest" class="bg-white rounded-lg shadow p-6">
                <h3 class="font-semibold text-gray-700 mb-3">Hasil Terbaru</h3>
                <div class="flex items-center gap-4">
                    <span :class="statusColors[latest.status]" class="px-3 py-1 rounded-full text-sm font-medium">
                        {{ latest.status }}
                    </span>
                    <span v-if="latest.score !== null" class="text-2xl font-bold"
                        :class="latest.score > 30 ? 'text-red-600' : latest.score > 15 ? 'text-yellow-600' : 'text-green-600'">
                        {{ latest.score }}% similarity
                    </span>
                </div>
                <a v-if="safeHref(latest.report_url)" :href="safeHref(latest.report_url)" target="_blank" rel="noopener noreferrer"
                    class="mt-2 inline-block text-indigo-600 text-sm hover:underline">
                    Lihat laporan →
                </a>
                <button v-if="can.submit && latest.status === 'processing'" @click="poll(latest.id)"
                    :disabled="pollForm.processing"
                    class="mt-3 block bg-gray-100 text-gray-700 px-4 py-2 rounded text-sm hover:bg-gray-200">
                    Refresh status
                </button>
            </div>

            <div v-if="can.submit" class="bg-white rounded-lg shadow p-6">
                <h3 class="font-semibold text-gray-700 mb-4">Submit Originality Check</h3>
                <p class="text-sm text-gray-500 mb-3">Kosongkan deliverable untuk cek keseluruhan proyek.</p>
                <button @click="submit" :disabled="submitForm.processing"
                    class="bg-indigo-600 text-white px-4 py-2 rounded text-sm hover:bg-indigo-700 disabled:opacity-50">
                    Submit Check
                </button>
            </div>

            <div v-if="checks.length" class="bg-white rounded-lg shadow overflow-x-auto">
                <div class="px-4 py-3 border-b font-semibold text-gray-700">Riwayat</div>
                <table class="w-full text-sm">
                    <thead class="bg-gray-50 text-gray-600 text-left">
                        <tr>
                            <th class="px-4 py-3">ID</th>
                            <th class="px-4 py-3">Provider</th>
                            <th class="px-4 py-3 text-center">Status</th>
                            <th class="px-4 py-3 text-center">Similarity</th>
                            <th class="px-4 py-3">Diperiksa</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100">
                        <tr v-for="c in checks" :key="c.id">
                            <td class="px-4 py-3">{{ c.id }}</td>
                            <td class="px-4 py-3">{{ c.provider }}</td>
                            <td class="px-4 py-3 text-center">
                                <span :class="statusColors[c.status]" class="px-2 py-1 rounded-full text-xs">{{ c.status }}</span>
                            </td>
                            <td class="px-4 py-3 text-center">{{ c.score !== null ? c.score + '%' : '—' }}</td>
                            <td class="px-4 py-3 text-gray-500 text-xs">{{ c.checked_at ?? '—' }}</td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>
    </AuthenticatedLayout>
</template>
