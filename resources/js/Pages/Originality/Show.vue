<script setup>
import { safeHref } from '@/lib/safeHref';
import TeamHubLayout from '@/Layouts/TeamHubLayout.vue';
import { useForm, Head } from '@inertiajs/vue3';

const props = defineProps({
    hub: Object,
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
    pending: 'bg-surface-sunken text-muted',
    processing: 'bg-warning-subtle text-warning-text',
    completed: 'bg-success-subtle text-success-text',
    failed: 'bg-danger-subtle text-danger-text',
};
</script>

<template>
    <Head :title="`Originality Check — ${team.name}`" />
    <TeamHubLayout :hub="hub">
        <div class="max-w-3xl space-y-6 rounded-md p-4 text-text">
            <h2 class="text-lg font-bold">Originality check</h2>

            <div v-if="latest" class="bg-surface rounded-lg shadow p-6">
                <h3 class="font-semibold text-text mb-3">Hasil Terbaru</h3>
                <div class="flex items-center gap-4">
                    <span :class="statusColors[latest.status]" class="px-3 py-1 rounded-full text-sm font-medium">
                        {{ latest.status }}
                    </span>
                    <span v-if="latest.score !== null" class="text-2xl font-bold"
                        :class="latest.score > 30 ? 'text-danger-text' : latest.score > 15 ? 'text-warning-text' : 'text-success-text'">
                        {{ latest.score }}% similarity
                    </span>
                </div>
                <a v-if="safeHref(latest.report_url)" :href="safeHref(latest.report_url)" target="_blank" rel="noopener noreferrer"
                    class="mt-2 inline-block text-accent text-sm hover:underline">
                    Lihat laporan →
                </a>
                <button v-if="can.submit && latest.status === 'processing'" @click="poll(latest.id)"
                    :disabled="pollForm.processing"
                    class="mt-3 block bg-surface-sunken text-text px-4 py-2 rounded text-sm hover:bg-border">
                    Refresh status
                </button>
            </div>

            <div v-if="can.submit" class="bg-surface rounded-lg shadow p-6">
                <h3 class="font-semibold text-text mb-4">Submit Originality Check</h3>
                <p class="text-sm text-muted mb-3">Kosongkan deliverable untuk cek keseluruhan proyek.</p>
                <button @click="submit" :disabled="submitForm.processing"
                    class="bg-accent text-accent-contrast px-4 py-2 rounded text-sm hover:bg-accent-hover disabled:opacity-50">
                    Submit Check
                </button>
            </div>

            <div v-if="checks.length" class="bg-surface rounded-lg shadow overflow-x-auto">
                <div class="px-4 py-3 border-b font-semibold text-text">Riwayat</div>
                <table class="w-full text-sm">
                    <thead class="bg-surface-sunken text-muted text-left">
                        <tr>
                            <th class="px-4 py-3">ID</th>
                            <th class="px-4 py-3">Provider</th>
                            <th class="px-4 py-3 text-center">Status</th>
                            <th class="px-4 py-3 text-center">Similarity</th>
                            <th class="px-4 py-3">Diperiksa</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-border">
                        <tr v-for="c in checks" :key="c.id">
                            <td class="px-4 py-3">{{ c.id }}</td>
                            <td class="px-4 py-3">{{ c.provider }}</td>
                            <td class="px-4 py-3 text-center">
                                <span :class="statusColors[c.status]" class="px-2 py-1 rounded-full text-xs">{{ c.status }}</span>
                            </td>
                            <td class="px-4 py-3 text-center">{{ c.score !== null ? c.score + '%' : '—' }}</td>
                            <td class="px-4 py-3 text-muted text-xs">{{ c.checked_at ?? '—' }}</td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>
    </TeamHubLayout>
</template>
