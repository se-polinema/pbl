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
            <h2 class="text-xl font-bold text-gray-800">Login Mahasiswa</h2>
            <p class="text-sm text-gray-500 mt-1">Gunakan NIM dan password SIAKAD Polinema</p>
        </div>

        <div v-if="form.errors.nim" class="mb-4 rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700">
            {{ form.errors.nim }}
        </div>

        <form @submit.prevent="submit" class="space-y-4">
            <div>
                <label for="nim" class="block text-sm font-medium text-gray-700 mb-1">NIM</label>
                <input id="nim" v-model="form.nim" type="text" autocomplete="username"
                    class="w-full border rounded-lg px-4 py-2 text-sm focus:ring-2 focus:ring-indigo-300 outline-none"
                    :class="{ 'border-red-400': form.errors.nim }"
                    placeholder="Contoh: 2341760001" required />
                <p v-if="form.errors.nim" class="text-red-500 text-xs mt-1">{{ form.errors.nim }}</p>
            </div>

            <div>
                <label for="password" class="block text-sm font-medium text-gray-700 mb-1">Password SIAKAD</label>
                <input id="password" v-model="form.password" type="password" autocomplete="current-password"
                    class="w-full border rounded-lg px-4 py-2 text-sm focus:ring-2 focus:ring-indigo-300 outline-none"
                    placeholder="Password SIAKAD Anda" required />
                <p class="text-xs text-gray-400 mt-1">Password tidak disimpan — hanya digunakan satu kali untuk verifikasi.</p>
            </div>

            <button type="submit" :disabled="form.processing"
                class="w-full bg-indigo-600 text-white py-2 rounded-lg font-medium hover:bg-indigo-700 disabled:opacity-50 transition">
                {{ form.processing ? 'Memverifikasi...' : 'Masuk' }}
            </button>
        </form>

        <DemoStudentChooser v-if="demoStudents" :students="demoStudents" class="mt-6" />

        <div class="mt-6 border-t border-gray-100 pt-5 text-center text-sm text-gray-500">
            <Link :href="route('login')" class="text-indigo-600 hover:underline">Other sign-in options</Link>
        </div>
    </GuestLayout>
</template>
