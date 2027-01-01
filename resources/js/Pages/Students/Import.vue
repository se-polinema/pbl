<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import RejectedRows from '@/Components/RejectedRows.vue';
import { useForm, Head } from '@inertiajs/vue3';
import { ref } from 'vue';

const props = defineProps({
    block:    Object,
    enrolled: Number,
    classGroups: { type: Array, default: () => [] },
});

const form = useForm({
    file:       null,
    class_name: '',
});

const fileLabel = ref('Pilih file CSV/Excel');

const onFileChange = (e) => {
    const file = e.target.files[0];
    form.file   = file;
    fileLabel.value = file ? file.name : 'Pilih file CSV/Excel';
};

const submit = () => {
    form.post(route('students.import.post', { pblBlock: props.block.id }), {
        forceFormData: true,
        onSuccess: () => {
            form.reset();
            fileLabel.value = 'Pilih file CSV/Excel';
        },
    });
};
</script>

<template>
    <Head :title="`Import Mahasiswa — ${block.name}`" />
    <AuthenticatedLayout>
        <template #header>
            <h2 class="text-xl font-semibold text-text">Import Mahasiswa — {{ block.name }}</h2>
        </template>

        <div class="py-8 max-w-2xl mx-auto px-4 space-y-6">
            <div class="bg-accent-subtle border border-accent rounded-lg p-4 text-sm text-accent">
                <strong>Format CSV/Excel yang diharapkan:</strong><br>
                Kolom wajib: <code>nim</code>, <code>name</code> (atau <code>nama</code>)<br>
                Kolom opsional: <code>email</code><br>
                NIM yang sudah ada di sistem akan dilewati. Baris yang tidak valid ditolak dan dilaporkan.
            </div>

            <div v-if="$page.props.flash?.success"
                class="bg-success-subtle border border-success/40 rounded-lg p-4 text-sm text-success-text">
                {{ $page.props.flash.success }}
            </div>

            <RejectedRows :rows="$page.props.flash?.rejected" />

            <div class="bg-surface rounded-lg shadow p-6 space-y-4">
                <p class="text-sm text-muted">Mahasiswa terdaftar saat ini: <strong>{{ enrolled }}</strong></p>

                <div>
                    <label class="block text-sm font-medium text-text mb-1">File CSV/Excel</label>
                    <label class="flex items-center gap-3 border-2 border-dashed border-border-strong rounded-lg px-4 py-6 cursor-pointer hover:border-accent transition">
                        <span class="text-2xl">📂</span>
                        <span class="text-sm text-muted">{{ fileLabel }}</span>
                        <input type="file" class="hidden" accept=".csv,.xlsx,.xls" @change="onFileChange" />
                    </label>
                    <p v-if="form.errors.file" class="text-danger-text text-xs mt-1">{{ form.errors.file }}</p>
                </div>

                <div>
                    <label class="block text-sm font-medium text-text mb-1">Kelas (opsional — untuk auto-enroll)</label>
                    <input v-model="form.class_name" type="text" placeholder="Contoh: 3B-TI" list="class-groups" maxlength="30"
                        class="border rounded-lg px-3 py-2 text-sm w-40" />
                    <datalist id="class-groups">
                        <option v-for="classGroup in classGroups" :key="classGroup.id" :value="classGroup.name" />
                    </datalist>
                    <p v-if="form.errors.class_name" class="text-danger-text text-xs mt-1">{{ form.errors.class_name }}</p>
                    <p class="text-xs text-muted mt-1">Jika diisi, mahasiswa di file akan didaftarkan ke blok ini. Pilih kelas yang ada atau ketik nama baru; huruf besar dan spasi diabaikan.</p>
                </div>

                <button @click="submit" :disabled="form.processing || !form.file"
                    class="bg-accent text-accent-contrast px-5 py-2 rounded-lg text-sm hover:bg-accent-hover disabled:opacity-50">
                    {{ form.processing ? 'Mengimpor...' : 'Import Mahasiswa' }}
                </button>
            </div>
        </div>
    </AuthenticatedLayout>
</template>
