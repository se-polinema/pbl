<script setup>
import { computed, provide, useId } from 'vue';
import { FIELD } from './field';

const props = defineProps({
    label: { type: String, required: true },
    hint: { type: String, default: '' },
    error: { type: String, default: '' },
    required: { type: Boolean, default: false },
    for: { type: String, default: undefined },
});

const auto = useId();
const id = computed(() => props.for ?? auto);
const describedBy = computed(() => [props.hint && `${id.value}-hint`, props.error && `${id.value}-error`].filter(Boolean).join(' ') || undefined);

provide(FIELD, {
    id,
    describedBy,
    invalid: computed(() => !!props.error),
    required: computed(() => props.required),
});
</script>

<template>
    <div>
        <label :id="`${id}-label`" :for="id" class="mb-1 block text-sm font-semibold text-text">
            {{ label }}<span v-if="required" class="font-normal text-muted"> (required)</span>
        </label>
        <slot />
        <p v-if="hint" :id="`${id}-hint`" class="mt-1 text-xs text-muted">{{ hint }}</p>
        <p v-if="error" :id="`${id}-error`" class="mt-1 text-xs font-semibold text-danger-text">{{ error }}</p>
    </div>
</template>
