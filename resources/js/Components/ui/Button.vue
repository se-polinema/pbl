<script setup>
import { computed } from 'vue';
import { Link } from '@inertiajs/vue3';
import { LoaderCircle } from '@lucide/vue';

const props = defineProps({
    variant: { type: String, default: 'secondary' }, // primary, secondary, ghost, danger
    size: { type: String, default: 'sm' }, // sm (32px), md (36px, primary page actions)
    as: { type: [String, Object], default: 'button' }, // 'button', 'a' or 'link'
    type: { type: String, default: 'button' },
    href: { type: String, default: undefined },
    loading: { type: Boolean, default: false },
    disabled: { type: Boolean, default: false },
});

const VARIANTS = {
    primary: 'border-transparent bg-accent text-accent-contrast hover:bg-accent-hover',
    secondary: 'border-border-strong bg-surface text-text hover:bg-surface-sunken',
    ghost: 'border-transparent text-accent hover:bg-accent-subtle',
    danger: 'border-transparent bg-danger text-danger-contrast hover:opacity-90',
};

const isButton = computed(() => props.as === 'button');
const off = computed(() => props.disabled || props.loading);
// A disabled link has no href, so it cannot be followed or focused.
const tag = computed(() => (!isButton.value && off.value ? 'span' : props.as === 'link' ? Link : props.as));
</script>

<template>
    <component
        :is="tag"
        :type="isButton ? type : undefined"
        :href="!isButton && !off ? href : undefined"
        :disabled="isButton ? off : undefined"
        :aria-disabled="!isButton && off ? 'true' : undefined"
        :aria-busy="loading ? 'true' : undefined"
        :class="[
            'focus-ring inline-flex items-center justify-center gap-1.5 whitespace-nowrap rounded border text-sm font-semibold touch:min-h-11',
            size === 'md' ? 'h-9 px-4' : 'h-8 px-3',
            VARIANTS[variant],
            off && 'cursor-not-allowed opacity-60',
        ]"
    >
        <LoaderCircle v-if="loading" :size="16" class="animate-spin motion-reduce:animate-none" aria-hidden="true" />
        <slot v-else name="icon" />
        <slot />
    </component>
</template>
