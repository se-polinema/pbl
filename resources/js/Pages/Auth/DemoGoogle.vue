<script setup>
import GuestLayout from '@/Layouts/GuestLayout.vue';
import InputError from '@/Components/InputError.vue';
import { Head, Link, useForm } from '@inertiajs/vue3';

defineProps({
    accounts: {
        type: Array,
        required: true,
    },
});

const form = useForm({ email: '' });

const signIn = (email) => {
    form.email = email;
    form.post(route('auth.google.demo.store'));
};
</script>

<template>
    <GuestLayout>
        <Head title="Simulated Google sign-in" />

        <h1 class="text-base font-semibold text-gray-900">Simulated Google sign-in</h1>
        <p class="mt-1 text-sm text-gray-600">
            Local development only. No request is sent to Google. Choose a staff account.
        </p>

        <InputError class="mt-2" :message="form.errors.email" />

        <ul class="mt-4 divide-y divide-gray-200 rounded-lg border border-gray-200">
            <li v-for="account in accounts" :key="account.email">
                <button
                    type="button"
                    class="w-full px-4 py-2 text-left hover:bg-gray-50"
                    :disabled="form.processing"
                    @click="signIn(account.email)"
                >
                    <span class="block text-sm text-gray-900">{{ account.name }}</span>
                    <span class="block text-xs text-gray-500">{{ account.email }}</span>
                </button>
            </li>
        </ul>

        <form class="mt-4 flex gap-2" @submit.prevent="form.post(route('auth.google.demo.store'))">
            <label for="demo-email" class="sr-only">Other address</label>
            <input
                id="demo-email"
                v-model="form.email"
                type="email"
                required
                placeholder="Other address"
                class="block w-full rounded-md border-gray-300 text-sm"
            />
            <button type="submit" class="rounded-md border border-gray-300 px-3 text-sm text-gray-700 hover:bg-gray-50">
                Sign in
            </button>
        </form>

        <p class="mt-4 text-center text-xs text-gray-500">
            <Link :href="route('login')" class="underline hover:text-gray-900">Back</Link>
        </p>
    </GuestLayout>
</template>
