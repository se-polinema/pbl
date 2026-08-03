<script setup>
import { useForm, Head } from '@inertiajs/vue3';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';

const props = defineProps({
    siakadEnabled: { type: Boolean, required: true },
    status:        { type: String,  default: null },
});

const form = useForm({
    siakad_login_enabled: props.siakadEnabled,
});

const save = () => form.post(route('admin.settings.update'));
</script>

<template>
    <Head title="Admin Settings" />
    <AuthenticatedLayout>
        <template #header>
            <h2 class="text-xl font-semibold text-gray-800">Admin Settings</h2>
        </template>

        <div class="py-8 max-w-2xl mx-auto px-4 sm:px-6 lg:px-8 space-y-6">

            <!-- Saved banner -->
            <div v-if="status === 'saved'"
                class="rounded-lg border border-green-200 bg-green-50 px-4 py-3 text-sm text-green-700">
                Settings saved.
            </div>

            <!-- Student Login -->
            <div class="bg-white rounded-xl shadow p-6">
                <h3 class="text-base font-semibold text-gray-800 mb-1">Student Login</h3>
                <p class="text-sm text-gray-500 mb-5">
                    Control which login method is available for students.
                    When SKKM is disabled the "Login Mahasiswa" button is hidden
                    and the <code class="bg-gray-100 px-1 rounded">/login/siakad</code> route returns 404.
                </p>

                <label class="flex items-center gap-3 cursor-pointer select-none">
                    <button type="button" role="switch" :aria-checked="form.siakad_login_enabled"
                        @click="form.siakad_login_enabled = !form.siakad_login_enabled"
                        class="relative inline-flex h-6 w-11 shrink-0 rounded-full border-2 border-transparent transition-colors focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:ring-offset-2"
                        :class="form.siakad_login_enabled ? 'bg-indigo-600' : 'bg-gray-200'">
                        <span class="pointer-events-none inline-block h-5 w-5 rounded-full bg-white shadow ring-0 transition-transform"
                            :class="form.siakad_login_enabled ? 'translate-x-5' : 'translate-x-0'" />
                    </button>
                    <span class="text-sm font-medium text-gray-700">
                        Login Mahasiswa (SKKM)
                        <span class="ml-2 text-xs font-normal"
                            :class="form.siakad_login_enabled ? 'text-indigo-600' : 'text-gray-400'">
                            {{ form.siakad_login_enabled ? 'Enabled' : 'Disabled' }}
                        </span>
                    </span>
                </label>

                <div class="mt-6 flex justify-end">
                    <button @click="save" :disabled="form.processing"
                        class="bg-indigo-600 text-white px-5 py-2 rounded-lg text-sm font-medium hover:bg-indigo-700 disabled:opacity-50 transition">
                        {{ form.processing ? 'Saving…' : 'Save Settings' }}
                    </button>
                </div>
            </div>

        </div>
    </AuthenticatedLayout>
</template>
