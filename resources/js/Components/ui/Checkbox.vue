<script setup>
import { useAttrs } from 'vue';
import { CheckboxIndicator, CheckboxRoot } from 'reka-ui';
import { Check, Minus } from '@lucide/vue';
import { useField } from './field';

defineOptions({ inheritAttrs: false });
const props = defineProps({
    indeterminate: { type: Boolean, default: false },
    disabled: { type: Boolean, default: false },
});
const model = defineModel({ type: Boolean, default: false });

const attrs = useAttrs();
const field = useField(attrs);
</script>

<template>
    <label :class="['inline-flex min-h-8 items-center gap-2 text-sm touch:min-h-11', disabled ? 'cursor-not-allowed text-subtle' : 'cursor-pointer text-text']">
        <CheckboxRoot
            v-bind="{ ...$attrs, ...field }"
            :model-value="props.indeterminate ? 'indeterminate' : model"
            :disabled="disabled"
            class="focus-ring flex h-4 w-4 shrink-0 items-center justify-center rounded-sm border border-border-strong bg-surface data-[state=checked]:border-accent data-[state=indeterminate]:border-accent data-[state=checked]:bg-accent data-[state=indeterminate]:bg-accent disabled:opacity-60"
            @update:model-value="model = $event === true"
        >
            <CheckboxIndicator class="text-accent-contrast">
                <Minus v-if="indeterminate" :size="12" :stroke-width="3" aria-hidden="true" />
                <Check v-else :size="12" :stroke-width="3" aria-hidden="true" />
            </CheckboxIndicator>
        </CheckboxRoot>
        <span><slot /></span>
    </label>
</template>
