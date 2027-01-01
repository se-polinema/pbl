<script setup>
import { useAttrs } from 'vue';
import { SwitchRoot, SwitchThumb } from 'reka-ui';
import { useField } from './field';

defineOptions({ inheritAttrs: false });
defineProps({ disabled: { type: Boolean, default: false } });
const model = defineModel({ type: Boolean, default: false });

const attrs = useAttrs();
const field = useField(attrs);
</script>

<template>
    <label :class="['inline-flex min-h-8 items-center gap-2 text-sm touch:min-h-11', disabled ? 'cursor-not-allowed text-subtle' : 'cursor-pointer text-text']">
        <SwitchRoot
            v-bind="{ ...$attrs, ...field }"
            v-model="model"
            :disabled="disabled"
            class="focus-ring flex h-5 w-9 shrink-0 items-center rounded border border-border-strong bg-surface-sunken px-0.5 data-[state=checked]:border-accent data-[state=checked]:bg-accent disabled:opacity-60"
        >
            <SwitchThumb class="h-3.5 w-3.5 rounded-sm bg-border-strong transition-transform motion-reduce:transition-none data-[state=checked]:translate-x-4 data-[state=checked]:bg-accent-contrast" />
        </SwitchRoot>
        <span><slot /></span>
    </label>
</template>
