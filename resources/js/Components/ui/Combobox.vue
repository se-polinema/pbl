<script setup>
import { computed, onBeforeUnmount, ref, useAttrs, watch } from 'vue';
import {
    ComboboxAnchor, ComboboxContent, ComboboxInput, ComboboxItem, ComboboxItemIndicator,
    ComboboxPortal, ComboboxRoot, ComboboxTrigger, ComboboxViewport,
} from 'reka-ui';
import { Check, ChevronDown, X } from '@lucide/vue';
import { useField } from './field';

defineOptions({ inheritAttrs: false });
const props = defineProps({
    options: { type: Array, default: () => [] }, // { value, label }
    search: { type: Function, default: null }, // async (term) => options
    multiple: { type: Boolean, default: false },
    placeholder: { type: String, default: 'Type to search' },
    disabled: { type: Boolean, default: false },
});
const model = defineModel({ type: [String, Number, Array], default: undefined });

const attrs = useAttrs();
const field = useField(attrs);

const term = ref('');
const found = ref([]);
const status = ref('idle'); // idle, loading, error
const known = new Map();
let timer;
let request = 0;

const list = computed(() => {
    const all = props.search ? found.value : props.options;
    if (props.search) return all;
    const needle = term.value.trim().toLowerCase();

    return needle ? all.filter((o) => o.label.toLowerCase().includes(needle)) : all;
});

watch(() => [props.options, found.value], ([a, b]) => [...a, ...b].forEach((o) => known.set(o.value, o.label)), { immediate: true });

const labelOf = (value) => known.get(value) ?? '';
const selected = computed(() => (props.multiple ? model.value ?? [] : []));

async function run(value) {
    const current = ++request;
    status.value = 'loading';
    try {
        const options = await props.search(value);
        if (current !== request) return;
        found.value = options;
        status.value = 'idle';
    } catch {
        if (current === request) status.value = 'error';
    }
}

watch(term, (value) => {
    if (!props.search) return;
    clearTimeout(timer);
    timer = setTimeout(run, 250, value);
});
onBeforeUnmount(() => clearTimeout(timer));

const remove = (value) => { model.value = selected.value.filter((v) => v !== value); };
</script>

<template>
    <div>
        <ul v-if="selected.length" class="mb-1 flex flex-wrap gap-1">
            <li v-for="value in selected" :key="value" class="inline-flex items-center gap-1 rounded-sm bg-accent-subtle py-0.5 pl-2 pr-1 text-xs text-text">
                {{ labelOf(value) }}
                <button type="button" class="focus-ring rounded-sm p-0.5 touch:p-3" :aria-label="`Remove ${labelOf(value)}`" :disabled="disabled" @click="remove(value)">
                    <X :size="12" aria-hidden="true" />
                </button>
            </li>
        </ul>
        <ComboboxRoot v-model="model" :multiple="multiple" :disabled="disabled" ignore-filter open-on-click @update:open="(open) => open && search && run(term)">
            <ComboboxAnchor class="relative block">
                <ComboboxInput
                    v-bind="{ ...$attrs, ...field }"
                    class="ui-control pr-9"
                    :placeholder="placeholder"
                    :display-value="(value) => (multiple ? '' : labelOf(value))"
                    @input="term = $event.target.value"
                    @blur="term = ''"
                />
                <ComboboxTrigger class="focus-ring absolute inset-y-0 right-0 flex w-9 items-center justify-center rounded text-muted" aria-label="Show options">
                    <ChevronDown :size="16" aria-hidden="true" />
                </ComboboxTrigger>
            </ComboboxAnchor>
            <ComboboxPortal>
                <ComboboxContent position="popper" :side-offset="4" class="ui-popup max-h-72 w-[var(--reka-combobox-trigger-width)] overflow-hidden">
                    <p v-if="status === 'loading'" role="status" class="px-2 py-1.5 text-muted">Searching</p>
                    <p v-else-if="status === 'error'" role="alert" class="px-2 py-1.5 text-danger-text">Search failed. Type again to retry.</p>
                    <p v-else-if="!list.length" role="status" class="px-2 py-1.5 text-muted">No matches.</p>
                    <ComboboxViewport class="max-h-64 overflow-y-auto">
                        <ComboboxItem v-for="option in list" :key="option.value" :value="option.value" class="ui-option pr-8">
                            <slot name="item" :option="option">{{ option.label }}</slot>
                            <ComboboxItemIndicator class="absolute right-2"><Check :size="14" aria-hidden="true" /></ComboboxItemIndicator>
                        </ComboboxItem>
                    </ComboboxViewport>
                </ComboboxContent>
            </ComboboxPortal>
        </ComboboxRoot>
    </div>
</template>
