<script setup>
import ApplicationLogo from '@/Components/ApplicationLogo.vue';
import { Link } from '@inertiajs/vue3';

defineProps({ wide: { type: Boolean, default: false } });
</script>

<template>
    <div class="flex min-h-screen flex-col items-center bg-gray-100 pt-6 sm:justify-center" :class="wide ? 'pb-6' : 'sm:pt-0'">
        <div>
            <Link href="/" class="flex flex-col items-center gap-2">
                <ApplicationLogo class="h-14 w-14 text-indigo-600" />
                <span class="text-xl font-bold tracking-tight text-gray-900">PBL Polinema</span>
                <span class="text-xs text-gray-500">Project-Based Learning — Politeknik Negeri Malang</span>
            </Link>
        </div>

        <div class="mt-6 w-full overflow-hidden bg-white px-6 py-4 shadow-md sm:rounded-lg" :class="wide ? 'sm:max-w-2xl' : 'sm:max-w-md'">
            <slot />
        </div>
    </div>
</template>
