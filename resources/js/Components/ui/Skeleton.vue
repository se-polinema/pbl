<script setup>
defineProps({
    lines: { type: Number, default: 1 },
    shape: { type: String, default: 'line' }, // line, block, circle
});
</script>

<template>
    <div aria-hidden="true" class="space-y-2">
        <div
            v-for="n in lines"
            :key="n"
            :class="['animate-pulse bg-surface-sunken motion-reduce:animate-none', shape === 'circle' ? 'h-8 w-8 rounded-full' : shape === 'block' ? 'h-20 rounded-md' : 'h-3 rounded-sm', shape === 'line' && lines > 1 && n === lines && 'w-2/3']"
        />
    </div>
</template>
