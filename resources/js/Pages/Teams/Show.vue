<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head, useForm, usePage, router } from '@inertiajs/vue3';
import { computed } from 'vue';

const props = defineProps({
    team: Object,
    members: Array,
    can: Object,
});

const assignMemberForm = useForm({ user_id: '' });
const assignProjectForm = useForm({ project_id: '' });
const transferForm = useForm({ user_id: '' });

const page = usePage();
const isMember = computed(() => props.members.some(m => m.user.id === page.props.auth?.user?.id));

function joinTeam() {
    router.post(route('teams.join', props.team.id));
}

function leaveTeam() {
    if (confirm('Apakah Anda yakin ingin keluar dari tim ini?')) {
        router.delete(route('teams.leave', props.team.id));
    }
}

function removeMember(userId) {
    const url = route('teams.members.remove', { team: props.team.id, user: userId });

    // Past forming, the reason is required and logged.
    if (props.team.status === 'forming') {
        if (confirm('Hapus anggota ini dari tim?')) router.delete(url);
        return;
    }

    const reason = prompt('Alasan mengeluarkan anggota ini:');
    if (reason?.trim()) router.delete(url, { data: { reason } });
}

function submitAssignMember() {
    assignMemberForm.post(route('teams.members.assign', props.team.id), {
        onSuccess: () => assignMemberForm.reset(),
    });
}

function submitAssignProject() {
    assignProjectForm.post(route('teams.project.assign', props.team.id), {
        onSuccess: () => assignProjectForm.reset(),
    });
}

function submitTransferLeadership() {
    if (confirm('Pindahkan kepemimpinan tim?')) {
        transferForm.post(route('teams.leadership.transfer', props.team.id), {
            onSuccess: () => transferForm.reset(),
        });
    }
}
</script>

<template>
    <Head :title="`Tim ${team.name}`" />
    <AuthenticatedLayout>
        <template #header>
            <div class="flex items-center gap-3">
                <h2 class="text-xl font-semibold leading-tight text-gray-800">{{ team.name }}</h2>
                <span
                    :class="{
                        'bg-yellow-100 text-yellow-800': team.status === 'forming',
                        'bg-green-100 text-green-800': team.status === 'active',
                        'bg-gray-100 text-gray-700': team.status === 'completed',
                    }"
                    class="rounded-full px-2 py-0.5 text-xs font-medium capitalize"
                >
                    {{ team.status }}
                </span>
            </div>
        </template>

        <div class="py-12">
            <div class="mx-auto max-w-4xl space-y-6 sm:px-6 lg:px-8">

                <!-- Info Card -->
                <div class="rounded-lg bg-white p-6 shadow">
                    <h3 class="mb-3 font-semibold text-gray-700">Informasi Tim</h3>
                    <dl class="grid grid-cols-2 gap-4 text-sm">
                        <div>
                            <dt class="text-gray-500">Kelas</dt>
                            <dd>{{ team.class_group?.name ?? '—' }}</dd>
                        </div>
                        <div>
                            <dt class="text-gray-500">Kode</dt>
                            <dd class="font-medium">{{ team.code ?? '-' }}</dd>
                        </div>
                        <div>
                            <dt class="text-gray-500">Mode Bergabung</dt>
                            <dd class="font-medium">{{ team.join_mode === 'open' ? 'Terbuka' : 'Ditugaskan dosen' }}</dd>
                        </div>
                        <div>
                            <dt class="text-gray-500">Blok PBL</dt>
                            <dd class="font-medium">{{ team.block?.name ?? '-' }}</dd>
                        </div>
                        <div>
                            <dt class="text-gray-500">Proyek</dt>
                            <dd class="font-medium">{{ team.project?.title ?? '-' }}</dd>
                        </div>
                    </dl>

                    <div class="mt-4 flex gap-2">
                        <button
                            v-if="can.join && !isMember"
                            @click="joinTeam"
                            class="rounded-md bg-indigo-600 px-3 py-1.5 text-sm font-medium text-white hover:bg-indigo-700"
                        >
                            Bergabung
                        </button>
                        <button
                            v-if="can.leave"
                            @click="leaveTeam"
                            class="rounded-md border border-red-300 px-3 py-1.5 text-sm font-medium text-red-600 hover:bg-red-50"
                        >
                            Keluar Tim
                        </button>
                    </div>
                </div>

                <!-- Members -->
                <div class="rounded-lg bg-white p-6 shadow">
                    <h3 class="mb-3 font-semibold text-gray-700">
                        Anggota ({{ members.length }} / {{ team.max_members }})
                    </h3>
                    <table class="w-full text-sm">
                        <thead>
                            <tr class="border-b text-left text-gray-500">
                                <th class="pb-2">Nama</th>
                                <th class="pb-2">NIM</th>
                                <th class="pb-2">Peran</th>
                                <th class="pb-2">Bergabung</th>
                                <th class="pb-2"></th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr v-for="m in members" :key="m.id" class="border-b last:border-0">
                                <td class="py-2 font-medium">{{ m.user.name }}</td>
                                <td class="py-2 text-gray-500">{{ m.user.nim ?? '-' }}</td>
                                <td class="py-2">
                                    <span
                                        :class="m.role === 'leader' ? 'bg-amber-100 text-amber-800' : 'bg-gray-100 text-gray-700'"
                                        class="rounded-full px-2 py-0.5 text-xs font-medium capitalize"
                                    >
                                        {{ m.role }}
                                    </span>
                                </td>
                                <td class="py-2 text-gray-500">{{ m.joined_at ? new Date(m.joined_at).toLocaleDateString('id-ID') : '-' }}</td>
                                <td class="py-2">
                                    <button
                                        v-if="m.can.remove"
                                        @click="removeMember(m.user.id)"
                                        class="text-xs text-red-500 hover:underline"
                                    >
                                        Hapus
                                    </button>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>

                <!-- Assign Member (staff) -->
                <div v-if="can.assignMember" class="rounded-lg bg-white p-6 shadow">
                    <h3 class="mb-3 font-semibold text-gray-700">Tambah Anggota (Dosen)</h3>
                    <form @submit.prevent="submitAssignMember" class="flex gap-3">
                        <input
                            v-model="assignMemberForm.user_id"
                            type="number"
                            placeholder="User ID mahasiswa"
                            class="flex-1 rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 text-sm"
                        />
                        <button
                            type="submit"
                            :disabled="assignMemberForm.processing"
                            class="rounded-md bg-indigo-600 px-4 py-2 text-sm font-medium text-white hover:bg-indigo-700 disabled:opacity-50"
                        >
                            Tambahkan
                        </button>
                    </form>
                    <p v-if="assignMemberForm.errors.team" class="mt-1 text-xs text-red-600">{{ assignMemberForm.errors.team }}</p>
                    <p v-if="assignMemberForm.errors.user_id" class="mt-1 text-xs text-red-600">{{ assignMemberForm.errors.user_id }}</p>
                </div>

                <!-- Assign Project -->
                <div v-if="can.assignProject && team.status === 'forming'" class="rounded-lg bg-white p-6 shadow">
                    <h3 class="mb-3 font-semibold text-gray-700">Tetapkan Proyek</h3>
                    <form @submit.prevent="submitAssignProject" class="flex gap-3">
                        <input
                            v-model="assignProjectForm.project_id"
                            type="number"
                            placeholder="Project ID"
                            class="flex-1 rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 text-sm"
                        />
                        <button
                            type="submit"
                            :disabled="assignProjectForm.processing"
                            class="rounded-md bg-green-600 px-4 py-2 text-sm font-medium text-white hover:bg-green-700 disabled:opacity-50"
                        >
                            Tetapkan
                        </button>
                    </form>
                    <p v-if="assignProjectForm.errors.team" class="mt-1 text-xs text-red-600">{{ assignProjectForm.errors.team }}</p>
                </div>

                <!-- Transfer Leadership -->
                <div v-if="can.transferLeadership" class="rounded-lg bg-white p-6 shadow">
                    <h3 class="mb-3 font-semibold text-gray-700">Pindah Kepemimpinan</h3>
                    <form @submit.prevent="submitTransferLeadership" class="flex gap-3">
                        <input
                            v-model="transferForm.user_id"
                            type="number"
                            placeholder="User ID anggota baru"
                            class="flex-1 rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 text-sm"
                        />
                        <button
                            type="submit"
                            :disabled="transferForm.processing"
                            class="rounded-md bg-amber-600 px-4 py-2 text-sm font-medium text-white hover:bg-amber-700 disabled:opacity-50"
                        >
                            Pindahkan
                        </button>
                    </form>
                    <p v-if="transferForm.errors.team" class="mt-1 text-xs text-red-600">{{ transferForm.errors.team }}</p>
                </div>

            </div>
        </div>
    </AuthenticatedLayout>
</template>
