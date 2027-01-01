<script setup>
import { useAttrs } from 'vue';
import { useField } from './field';

defineOptions({ inheritAttrs: false });
defineProps({
    type: { type: String, default: 'date' }, // date or datetime
    min: { type: String, default: undefined },
    max: { type: String, default: undefined },
});
const model = defineModel({ type: String, default: '' });

const attrs = useAttrs();
const field = useField(attrs);
</script>

<template>
    <input
        v-model="model"
        v-bind="{ ...$attrs, ...field }"
        :type="type === 'datetime' ? 'datetime-local' : 'date'"
        :min="min"
        :max="max"
        class="ui-control tabular-nums"
    >
</template>
