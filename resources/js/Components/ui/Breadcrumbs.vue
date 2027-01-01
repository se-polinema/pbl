<script setup>
import { Link } from '@inertiajs/vue3';
import { ChevronRight } from '@lucide/vue';

defineProps({ items: { type: Array, required: true } }); // { label, href }
</script>

<template>
    <nav aria-label="Breadcrumb">
        <ol class="flex flex-wrap items-center gap-1 text-xs text-muted">
            <li v-for="(item, index) in items" :key="index" class="flex items-center gap-1">
                <ChevronRight v-if="index" :size="12" aria-hidden="true" />
                <span v-if="index === items.length - 1" aria-current="page" class="font-semibold text-text">{{ item.label }}</span>
                <Link v-else :href="item.href" class="focus-ring inline-flex items-center rounded text-accent underline-offset-2 hover:underline touch:min-h-11">{{ item.label }}</Link>
            </li>
        </ol>
    </nav>
</template>
