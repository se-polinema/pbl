<script setup>
import { computed, ref, watch } from 'vue';

const props = defineProps({
    name: { type: String, required: true },
    src: { type: String, default: '' },
    size: { type: String, default: 'md' }, // sm, md, lg
});

const broken = ref(false);
watch(() => props.src, () => { broken.value = false; });

const initials = computed(() => props.name.trim().split(/\s+/).slice(0, 2).map((w) => w[0]?.toUpperCase()).join(''));
const SIZES = { sm: 'h-6 w-6 text-xs', md: 'h-8 w-8 text-xs', lg: 'h-10 w-10 text-sm' };
</script>

<template>
    <img v-if="src && !broken" :src="src" :alt="name" :class="['shrink-0 rounded-full object-cover', SIZES[size]]" @error="broken = true">
    <span v-else role="img" :aria-label="name" :class="['inline-flex shrink-0 items-center justify-center rounded-full bg-accent-subtle font-semibold text-accent', SIZES[size]]">{{ initials }}</span>
</template>
