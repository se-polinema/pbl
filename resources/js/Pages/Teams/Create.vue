<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head, useForm } from '@inertiajs/vue3';

const props = defineProps({
    block: Object,
    projects: Array,
    can: Object,
});

const form = useForm({
    block_id: props.block.id,
    name: '',
    code: '',
    max_members: 5,
    join_mode: 'open',
    project_id: null,
});

function submit() {
    form.post(route('teams.store'));
}
</script>

<template>
    <Head title="Buat Tim" />
    <AuthenticatedLayout>
        <template #header>
            <h2 class="text-xl font-semibold leading-tight text-text">Buat Tim Baru</h2>
        </template>

        <div class="py-12">
            <div class="mx-auto max-w-2xl sm:px-6 lg:px-8">
                <div class="rounded-lg bg-surface p-6 shadow">
                    <div class="mb-4 rounded bg-accent-subtle p-3 text-sm text-accent">
                        Blok: <span class="font-semibold">{{ block.name }}</span>
                    </div>

                    <form @submit.prevent="submit" class="space-y-5">
                        <div>
                            <label class="block text-sm font-medium text-text">Nama Tim <span class="text-danger-text">*</span></label>
                            <input
                                v-model="form.name"
                                type="text"
                                class="mt-1 w-full rounded-md border-border-strong shadow-sm focus:border-accent focus:ring-focus"
                                placeholder="Contoh: Tim Alpha"
                            />
                            <p v-if="form.errors.name" class="mt-1 text-xs text-danger-text">{{ form.errors.name }}</p>
                        </div>

                        <div>
                            <label class="block text-sm font-medium text-text">Kode Tim</label>
                            <input
                                v-model="form.code"
                                type="text"
                                maxlength="10"
                                class="mt-1 w-full rounded-md border-border-strong shadow-sm focus:border-accent focus:ring-focus"
                                placeholder="Maks 10 karakter (opsional)"
                            />
                        </div>

                        <div>
                            <label class="block text-sm font-medium text-text">Maksimal Anggota</label>
                            <input
                                v-model.number="form.max_members"
                                type="number"
                                min="2"
                                max="20"
                                class="mt-1 w-full rounded-md border-border-strong shadow-sm focus:border-accent focus:ring-focus"
                            />
                        </div>

                        <div>
                            <label class="block text-sm font-medium text-text">Mode Bergabung</label>
                            <select
                                v-model="form.join_mode"
                                class="mt-1 w-full rounded-md border-border-strong shadow-sm focus:border-accent focus:ring-focus"
                            >
                                <option value="open">Terbuka (mahasiswa bisa langsung bergabung)</option>
                                <option v-if="can.createAssigned" value="lecturer_assign">Ditugaskan dosen</option>
                            </select>
                        </div>

                        <div v-if="projects.length > 0">
                            <label class="block text-sm font-medium text-text">Proyek (opsional)</label>
                            <select
                                v-model="form.project_id"
                                class="mt-1 w-full rounded-md border-border-strong shadow-sm focus:border-accent focus:ring-focus"
                            >
                                <option :value="null">-- Pilih proyek --</option>
                                <option v-for="p in projects" :key="p.id" :value="p.id">
                                    {{ p.title }} ({{ p.sharing_mode === 'exclusive' ? 'eksklusif' : `maks ${p.max_teams} tim` }})
                                </option>
                            </select>
                        </div>

                        <p v-if="form.errors.team" class="text-sm text-danger-text">{{ form.errors.team }}</p>

                        <div class="flex justify-end gap-3">
                            <a :href="route('teams.index', { block_id: block.id })" class="rounded-md border border-border-strong px-4 py-2 text-sm text-text hover:bg-surface-sunken">
                                Batal
                            </a>
                            <button
                                type="submit"
                                :disabled="form.processing"
                                class="rounded-md bg-accent px-4 py-2 text-sm font-medium text-accent-contrast hover:bg-accent-hover disabled:opacity-50"
                            >
                                {{ form.processing ? 'Menyimpan...' : 'Buat Tim' }}
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </AuthenticatedLayout>
</template>
