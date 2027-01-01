<script setup>
import TeamHubLayout from '@/Layouts/TeamHubLayout.vue';
import { useForm } from '@inertiajs/vue3';
import { Head } from '@inertiajs/vue3';

const props = defineProps({
    hub: Object,
    team: Object,
    milestone: Object,
    members: Array,
    completionStatus: Array,
    myPeerGiven: Array,
    mySelf: Object,
    myReflection: Object,
    can: Object,
});

const peerForms = {};
props.members.forEach(member => {
    peerForms[member.id] = useForm({
        evaluatee_id: member.id,
        responses: { contribution: 3, communication: 3, quality: 3, comment: '' },
    });
});

const selfForm = useForm({
    responses: { contribution: 3, communication: 3, quality: 3, comment: '' },
});

const reflectionForm = useForm({
    responses: {
        what_went_well:   props.myReflection?.responses?.what_went_well   ?? '',
        what_to_improve:  props.myReflection?.responses?.what_to_improve  ?? '',
        learning_outcome: props.myReflection?.responses?.learning_outcome ?? '',
        rating:           props.myReflection?.responses?.rating           ?? 4,
    },
});

const peerAlreadyGiven = (memberId) =>
    props.myPeerGiven.some(p => p.evaluatee_id === memberId);

const criteriaLabels = {
    contribution:  'Kontribusi',
    communication: 'Komunikasi',
    quality:       'Kualitas Kerja',
};

const submitPeer = (memberId) => {
    peerForms[memberId].post(route('peer-assessments.store', {
        team: props.team.id,
        milestone: props.milestone.id,
    }), { preserveScroll: true });
};

const submitSelf = () => {
    selfForm.post(route('self-assessments.store', {
        team: props.team.id,
        milestone: props.milestone.id,
    }), { preserveScroll: true });
};

const submitReflection = () => {
    reflectionForm.post(route('reflections.store', {
        team: props.team.id,
        milestone: props.milestone.id,
    }), { preserveScroll: true });
};
</script>

<template>
    <Head :title="`Peer Assessment — ${milestone.label}`" />
    <TeamHubLayout :hub="hub">
        <div class="max-w-4xl space-y-8 rounded-md p-4 text-text">
            <h2 class="text-lg font-bold">360 assessment, {{ milestone.label }}</h2>

            <!-- Completion status -->
            <div class="bg-surface rounded-lg shadow p-6">
                <h3 class="font-semibold text-text mb-3">Status Penyelesaian</h3>
                <table class="w-full text-sm">
                    <thead>
                        <tr class="text-left text-muted border-b">
                            <th class="pb-2">Anggota</th>
                            <th class="pb-2 text-center">Peer</th>
                            <th class="pb-2 text-center">Self</th>
                            <th class="pb-2 text-center">Refleksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr v-for="s in completionStatus" :key="s.user_id" class="border-b last:border-0">
                            <td class="py-2">{{ s.name }}</td>
                            <td class="py-2 text-center">{{ s.peer_done ? '✅' : '⬜' }}</td>
                            <td class="py-2 text-center">{{ s.self_done ? '✅' : '⬜' }}</td>
                            <td class="py-2 text-center">{{ s.reflection_done ? '✅' : '⬜' }}</td>
                        </tr>
                    </tbody>
                </table>
            </div>

            <!-- Peer assessments per member -->
            <div v-for="member in (can.submit ? members : [])" :key="member.id" class="bg-surface rounded-lg shadow p-6">
                <div class="flex items-center justify-between mb-4">
                    <h3 class="font-semibold text-text">Nilai untuk: {{ member.name }}</h3>
                    <span v-if="peerAlreadyGiven(member.id)" class="text-success-text text-sm font-medium">✅ Sudah dinilai</span>
                </div>
                <div v-if="!peerAlreadyGiven(member.id)">
                    <div v-for="(label, key) in criteriaLabels" :key="key" class="mb-3">
                        <label class="block text-sm text-muted mb-1">{{ label }}</label>
                        <div class="flex gap-2">
                            <button v-for="n in [1,2,3,4]" :key="n"
                                type="button"
                                @click="peerForms[member.id].responses[key] = n"
                                :class="peerForms[member.id].responses[key] === n
                                    ? 'bg-accent text-accent-contrast'
                                    : 'bg-surface-sunken text-text'"
                                class="w-10 h-10 rounded font-medium text-sm hover:bg-accent-hover hover:text-accent-contrast transition">
                                {{ n }}
                            </button>
                        </div>
                    </div>
                    <textarea v-model="peerForms[member.id].responses.comment"
                        placeholder="Komentar (opsional)"
                        class="mt-2 w-full border rounded p-2 text-sm" rows="2" />
                    <button type="button"
                        @click="submitPeer(member.id)"
                        :disabled="peerForms[member.id].processing"
                        class="mt-3 bg-accent text-accent-contrast px-4 py-2 rounded text-sm hover:bg-accent-hover disabled:opacity-50">
                        Kirim Penilaian
                    </button>
                </div>
            </div>

            <!-- Self assessment -->
            <div v-if="can.submit" class="bg-surface rounded-lg shadow p-6">
                <h3 class="font-semibold text-text mb-4">Self Assessment</h3>
                <div v-if="mySelf" class="text-success-text text-sm">✅ Sudah disubmit (skor: {{ mySelf.total_score }})</div>
                <div v-else>
                    <div v-for="(label, key) in criteriaLabels" :key="key" class="mb-3">
                        <label class="block text-sm text-muted mb-1">{{ label }}</label>
                        <div class="flex gap-2">
                            <button v-for="n in [1,2,3,4]" :key="n"
                                type="button"
                                @click="selfForm.responses[key] = n"
                                :class="selfForm.responses[key] === n
                                    ? 'bg-info text-accent-contrast'
                                    : 'bg-surface-sunken text-text'"
                                class="w-10 h-10 rounded font-medium text-sm hover:bg-info/90 hover:text-accent-contrast transition">
                                {{ n }}
                            </button>
                        </div>
                    </div>
                    <textarea v-model="selfForm.responses.comment" placeholder="Komentar"
                        class="mt-2 w-full border rounded p-2 text-sm" rows="2" />
                    <button type="button"
                        @click="submitSelf"
                        :disabled="selfForm.processing"
                        class="mt-3 bg-info text-accent-contrast px-4 py-2 rounded text-sm hover:bg-info/90 disabled:opacity-50">
                        Kirim Self Assessment
                    </button>
                </div>
            </div>

            <!-- Reflection -->
            <div v-if="can.submit" class="bg-surface rounded-lg shadow p-6">
                <h3 class="font-semibold text-text mb-4">Refleksi Pembelajaran</h3>
                <div v-if="myReflection" class="text-success-text text-sm mb-2">✅ Sudah disubmit</div>
                <div>
                    <label class="block text-sm font-medium text-muted mb-1">Apa yang berjalan baik?</label>
                    <textarea v-model="reflectionForm.responses.what_went_well"
                        class="w-full border rounded p-2 text-sm mb-3" rows="3" />
                    <label class="block text-sm font-medium text-muted mb-1">Apa yang perlu diperbaiki?</label>
                    <textarea v-model="reflectionForm.responses.what_to_improve"
                        class="w-full border rounded p-2 text-sm mb-3" rows="3" />
                    <label class="block text-sm font-medium text-muted mb-1">Capaian pembelajaran</label>
                    <textarea v-model="reflectionForm.responses.learning_outcome"
                        class="w-full border rounded p-2 text-sm mb-3" rows="3" />
                    <label class="block text-sm font-medium text-muted mb-1">Rating keseluruhan (1–5)</label>
                    <div class="flex gap-2 mb-3">
                        <button v-for="n in [1,2,3,4,5]" :key="n"
                            type="button"
                            @click="reflectionForm.responses.rating = n"
                            :class="reflectionForm.responses.rating === n
                                ? 'bg-warning text-accent-contrast'
                                : 'bg-surface-sunken text-text'"
                            class="w-10 h-10 rounded font-medium text-sm hover:bg-warning/90 hover:text-accent-contrast transition">
                            {{ n }}
                        </button>
                    </div>
                    <button type="button"
                        @click="submitReflection"
                        :disabled="reflectionForm.processing"
                        class="bg-warning text-accent-contrast px-4 py-2 rounded text-sm hover:bg-warning/90 disabled:opacity-50">
                        Kirim Refleksi
                    </button>
                </div>
            </div>
        </div>
    </TeamHubLayout>
</template>
