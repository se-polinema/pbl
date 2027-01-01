<script setup>
import { useForm, Link, Head } from '@inertiajs/vue3';
import GuestLayout from '@/Layouts/GuestLayout.vue';
import DemoStudentChooser from '@/Components/DemoStudentChooser.vue';

defineProps({
    // Sent only by the simulated SIAKAD of a developer machine.
    demoStudents: { type: Array, default: null },
});

const form = useForm({
    nim:      '',
    password: '',
});

const submit = () => {
    form.post(route('login.siakad.post'), {
        onFinish: () => form.reset('password'),
    });
};
</script>

<template>
    <GuestLayout :wide="demoStudents !== null">
        <Head title="Login Mahasiswa — SIAKAD" />

        <div class="mb-6 text-center">
            <h2 class="text-xl font-bold text-text">Login Mahasiswa</h2>
            <p class="text-sm text-muted mt-1">Gunakan NIM dan password SIAKAD Polinema</p>
        </div>

        <div v-if="form.errors.nim" class="mb-4 rounded-lg border border-danger/40 bg-danger-subtle px-4 py-3 text-sm text-danger-text">
            {{ form.errors.nim }}
        </div>

        <form @submit.prevent="submit" class="space-y-4">
            <div>
                <label for="nim" class="block text-sm font-medium text-text mb-1">NIM</label>
                <input id="nim" v-model="form.nim" type="text" autocomplete="username"
                    class="w-full border rounded-lg px-4 py-2 text-sm focus:ring-2 focus:ring-focus outline-none"
                    :class="{ 'border-danger': form.errors.nim }"
                    placeholder="Contoh: 2341760001" required />
                <p v-if="form.errors.nim" class="text-danger-text text-xs mt-1">{{ form.errors.nim }}</p>
            </div>

            <div>
                <label for="password" class="block text-sm font-medium text-text mb-1">Password SIAKAD</label>
                <input id="password" v-model="form.password" type="password" autocomplete="current-password"
                    class="w-full border rounded-lg px-4 py-2 text-sm focus:ring-2 focus:ring-focus outline-none"
                    placeholder="Password SIAKAD Anda" required />
                <p class="text-xs text-muted mt-1">Password tidak disimpan — hanya digunakan satu kali untuk verifikasi.</p>
            </div>

            <button type="submit" :disabled="form.processing"
                class="w-full bg-accent text-accent-contrast py-2 rounded-lg font-medium hover:bg-accent-hover disabled:opacity-50 transition">
                {{ form.processing ? 'Memverifikasi...' : 'Masuk' }}
            </button>
        </form>

        <DemoStudentChooser v-if="demoStudents" :students="demoStudents" class="mt-6" />

        <div class="mt-6 border-t border-border pt-5 text-center text-sm text-muted">
            <Link :href="route('login')" class="text-accent hover:underline">Other sign-in options</Link>
        </div>
    </GuestLayout>
</template>
