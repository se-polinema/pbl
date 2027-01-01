<script setup>
import { useId } from 'vue';
import { RadioGroupIndicator, RadioGroupItem, RadioGroupRoot } from 'reka-ui';

defineProps({
    options: { type: Array, required: true }, // { value, label, disabled? }
    orientation: { type: String, default: 'vertical' },
    disabled: { type: Boolean, default: false },
    label: { type: String, default: undefined }, // accessible name of the group
});
const model = defineModel({ type: [String, Number], default: undefined });
const id = useId();
</script>

<template>
    <RadioGroupRoot v-model="model" :orientation="orientation" :disabled="disabled" :aria-label="label" :class="['flex', orientation === 'vertical' ? 'flex-col' : 'flex-wrap gap-x-4']">
        <label v-for="(option, index) in options" :key="option.value" :class="['inline-flex min-h-8 items-center gap-2 text-sm touch:min-h-11', disabled || option.disabled ? 'cursor-not-allowed text-subtle' : 'cursor-pointer text-text']">
            <RadioGroupItem :id="`${id}-${index}`" :value="option.value" :disabled="option.disabled" class="focus-ring flex h-4 w-4 shrink-0 items-center justify-center rounded-full border border-border-strong bg-surface data-[state=checked]:border-accent disabled:opacity-60">
                <RadioGroupIndicator class="h-2 w-2 rounded-full bg-accent" />
            </RadioGroupItem>
            <span>{{ option.label }}</span>
        </label>
    </RadioGroupRoot>
</template>
