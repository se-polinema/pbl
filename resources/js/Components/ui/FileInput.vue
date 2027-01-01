<script setup>
import { computed, ref, useAttrs } from 'vue';
import { Upload, X } from '@lucide/vue';
import { useField } from './field';
import Progress from './Progress.vue';

defineOptions({ inheritAttrs: false });
const props = defineProps({
    accept: { type: String, default: undefined }, // '.pdf,.zip' or 'image/*'
    maxSize: { type: Number, default: undefined }, // bytes
    multiple: { type: Boolean, default: false },
    disabled: { type: Boolean, default: false },
    progress: { type: Number, default: null }, // 0 to 100 while uploading
});
const model = defineModel({ type: Array, default: () => [] });

const attrs = useAttrs();
const field = useField(attrs);
const dragging = ref(false);
const error = ref('');
const input = ref(null);

const size = (bytes) => (bytes < 1048576 ? `${Math.ceil(bytes / 1024)} KB` : `${(bytes / 1048576).toFixed(1)} MB`);

const accepted = (file) => !props.accept || props.accept.split(',').map((s) => s.trim().toLowerCase()).some((rule) =>
    rule.startsWith('.') ? file.name.toLowerCase().endsWith(rule)
        : rule.endsWith('/*') ? file.type.startsWith(rule.slice(0, -1))
            : file.type === rule);

function take(files) {
    if (props.disabled) return;
    const list = [...files].slice(0, props.multiple ? undefined : 1);
    const wrong = list.find((f) => !accepted(f));
    const big = list.find((f) => props.maxSize && f.size > props.maxSize);
    error.value = wrong ? `${wrong.name} is not an accepted file type.` : big ? `${big.name} is larger than ${size(props.maxSize)}.` : '';
    if (!error.value && list.length) model.value = list;
}

function remove(index) {
    model.value = model.value.filter((_, i) => i !== index);
    input.value.value = '';
}

const hint = computed(() => [props.accept, props.maxSize && `up to ${size(props.maxSize)}`].filter(Boolean).join(', '));
</script>

<template>
    <div>
        <div
            :class="['rounded border border-dashed p-4', dragging ? 'border-accent bg-accent-subtle' : error ? 'border-danger' : 'border-border-strong', disabled && 'bg-surface-sunken']"
            @dragover.prevent="dragging = !disabled"
            @dragleave="dragging = false"
            @drop.prevent="dragging = false; take($event.dataTransfer.files)"
        >
            <input
                ref="input"
                v-bind="{ ...$attrs, ...field }"
                type="file"
                :accept="accept"
                :multiple="multiple"
                :disabled="disabled"
                class="focus-ring block w-full rounded text-sm text-text file:mr-3 file:h-8 file:cursor-pointer file:rounded file:border file:border-solid file:border-border-strong file:bg-surface file:px-3 file:text-sm file:font-semibold file:text-text touch:file:h-11"
                @change="take($event.target.files)"
            >
            <p class="mt-1 flex items-center gap-1 text-xs text-muted">
                <Upload :size="12" aria-hidden="true" />
                Choose or drop {{ multiple ? 'files' : 'a file' }}<template v-if="hint"> ({{ hint }})</template>
            </p>
        </div>
        <p v-if="error" role="alert" class="mt-1 text-xs font-semibold text-danger-text">{{ error }}</p>
        <ul aria-live="polite" class="mt-2 divide-y divide-border text-sm">
            <li v-for="(file, index) in model" :key="file.name" class="flex items-center justify-between gap-2 py-1">
                <span class="min-w-0 break-words">{{ file.name }} <span class="text-muted">{{ size(file.size) }}</span></span>
                <button v-if="progress === null" type="button" class="focus-ring shrink-0 rounded p-1 text-muted touch:p-3.5" :aria-label="`Remove ${file.name}`" @click="remove(index)">
                    <X :size="14" aria-hidden="true" />
                </button>
            </li>
        </ul>
        <Progress v-if="progress !== null" class="mt-2" :value="progress" :max="100" label="Uploading" :value-text="`${progress}%`" />
    </div>
</template>
