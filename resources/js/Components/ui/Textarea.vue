<script setup>
import { nextTick, onMounted, ref, useAttrs, watch } from 'vue';
import { useField } from './field';

defineOptions({ inheritAttrs: false });
const props = defineProps({
    rows: { type: Number, default: 3 },
    autosize: { type: Boolean, default: false },
    maxlength: { type: Number, default: undefined },
});
const model = defineModel({ type: String, default: '' });

const attrs = useAttrs();
const field = useField(attrs);
const el = ref(null);

async function resize() {
    if (!props.autosize) return;
    await nextTick();
    el.value.style.height = 'auto';
    el.value.style.height = `${el.value.scrollHeight + 2}px`;
}

onMounted(resize);
watch(model, resize);
</script>

<template>
    <div>
        <textarea ref="el" v-model="model" v-bind="{ ...$attrs, ...field }" :rows="rows" :maxlength="maxlength" class="ui-control" />
        <p v-if="maxlength" aria-live="polite" class="mt-1 text-right text-xs tabular-nums text-muted">
            {{ model?.length ?? 0 }} / {{ maxlength }} characters
        </p>
    </div>
</template>
