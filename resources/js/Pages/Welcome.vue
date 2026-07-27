<script setup>
import { Head } from '@inertiajs/vue3';
import { router } from '@inertiajs/vue3';
import { onMounted } from 'vue';

onMounted(() => router.replace(route('showcase.home')));
</script>

<template>
    <Head title="PBL Polinema" />
</template>
