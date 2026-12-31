<script setup>
import { useAttrs } from 'vue';
import { useField } from './field';

defineOptions({ inheritAttrs: false });
defineProps({ type: { type: String, default: 'text' } });
const model = defineModel({ type: [String, Number], default: '' });

const attrs = useAttrs();
const field = useField(attrs);
</script>

<template>
    <div class="flex items-center gap-2">
        <span v-if="$slots.prefix" class="shrink-0 text-sm text-muted"><slot name="prefix" /></span>
        <input v-model="model" v-bind="{ ...$attrs, ...field }" :type="type" class="ui-control min-w-0">
        <span v-if="$slots.suffix" class="shrink-0 text-sm text-muted"><slot name="suffix" /></span>
    </div>
</template>
