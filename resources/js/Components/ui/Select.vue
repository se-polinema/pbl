<script setup>
import { useAttrs } from 'vue';
import {
    SelectContent, SelectItem, SelectItemIndicator, SelectItemText, SelectPortal,
    SelectRoot, SelectTrigger, SelectValue, SelectViewport,
} from 'reka-ui';
import { Check, ChevronDown } from '@lucide/vue';
import { useField } from './field';

defineOptions({ inheritAttrs: false });
defineProps({
    options: { type: Array, required: true }, // { value, label, disabled? }; value may not be ''
    placeholder: { type: String, default: 'Choose' },
    disabled: { type: Boolean, default: false },
});
const model = defineModel({ type: [String, Number], default: undefined });

const attrs = useAttrs();
const field = useField(attrs);
</script>

<template>
    <SelectRoot v-model="model" :disabled="disabled" :required="field.required">
        <SelectTrigger v-bind="{ ...$attrs, ...field }" class="ui-control flex items-center justify-between gap-2 text-left">
            <span class="truncate"><SelectValue :placeholder="placeholder" /></span>
            <ChevronDown :size="16" class="shrink-0 text-muted" aria-hidden="true" />
        </SelectTrigger>
        <SelectPortal>
            <SelectContent position="popper" :side-offset="4" class="ui-popup max-h-72 min-w-[var(--reka-select-trigger-width)]">
                <SelectViewport>
                    <SelectItem v-for="option in options" :key="option.value" :value="option.value" :disabled="option.disabled" class="ui-option pr-8">
                        <SelectItemText>{{ option.label }}</SelectItemText>
                        <SelectItemIndicator class="absolute right-2"><Check :size="14" aria-hidden="true" /></SelectItemIndicator>
                    </SelectItem>
                </SelectViewport>
            </SelectContent>
        </SelectPortal>
    </SelectRoot>
</template>
