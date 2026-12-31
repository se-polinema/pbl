<script setup>
import { computed, useSlots } from 'vue';
import { ArrowDown, ArrowUp, ArrowUpDown } from '@lucide/vue';
import Skeleton from './Skeleton.vue';

const props = defineProps({
    columns: { type: Array, required: true }, // { key, label, align, sortable, numeric, class }
    rows: { type: Array, required: true },
    rowKey: { type: [String, Function], default: 'id' },
    sort: { type: Object, default: null }, // { key, direction: 'asc' | 'desc' }; the caller orders the rows
    label: { type: String, required: true },
    loading: { type: Boolean, default: false },
    stickyFirst: { type: Boolean, default: false },
    rowClass: { type: Function, default: () => '' },
});
const emit = defineEmits(['update:sort']);
const slots = useSlots();

const count = computed(() => props.columns.length + (slots.actions ? 1 : 0));
const keyOf = (row) => (typeof props.rowKey === 'function' ? props.rowKey(row) : row[props.rowKey]);
const ariaSort = (column) => (!column.sortable ? undefined : props.sort?.key !== column.key ? 'none' : props.sort.direction === 'asc' ? 'ascending' : 'descending');

const toggle = (column) => emit('update:sort', {
    key: column.key,
    direction: props.sort?.key === column.key && props.sort.direction === 'asc' ? 'desc' : 'asc',
});

const right = (column) => column.align === 'right' || (column.numeric && !column.align);
const cellClass = (column, index) => [
    'px-3 py-1.5',
    right(column) ? 'text-right' : 'text-left',
    column.numeric && 'tabular-nums',
    props.stickyFirst && index === 0 && 'sticky left-0 z-10 bg-inherit',
    column.class,
];
</script>

<template>
    <!-- Focusable, so a keyboard user can scroll a table wider than the screen. -->
    <div role="region" :aria-label="label" tabindex="0" class="focus-ring relative overflow-x-auto focus-visible:-outline-offset-2" :aria-busy="loading ? 'true' : undefined">
        <table class="w-full border-collapse text-sm text-text">
            <caption class="sr-only">{{ label }}</caption>
            <thead>
                <tr class="border-b border-border-strong bg-surface-sunken">
                    <th v-for="(column, index) in columns" :key="column.key" scope="col" :aria-sort="ariaSort(column)" :class="[cellClass(column, index), 'h-9 align-bottom text-xs font-semibold text-muted']">
                        <button v-if="column.sortable" type="button" :class="['focus-ring inline-flex items-center gap-1 rounded text-left font-semibold touch:min-h-11', right(column) && 'flex-row-reverse text-right']" @click="toggle(column)">
                            {{ column.label }}
                            <ArrowUp v-if="ariaSort(column) === 'ascending'" :size="12" aria-hidden="true" />
                            <ArrowDown v-else-if="ariaSort(column) === 'descending'" :size="12" aria-hidden="true" />
                            <ArrowUpDown v-else :size="12" aria-hidden="true" />
                        </button>
                        <template v-else>{{ column.label }}</template>
                    </th>
                    <th v-if="slots.actions" scope="col" class="px-3"><span class="sr-only">Actions</span></th>
                </tr>
            </thead>
            <tbody>
                <template v-if="loading">
                    <tr v-for="n in 3" :key="n" class="h-9 border-b border-border">
                        <td v-for="index in count" :key="index" class="px-3"><Skeleton /></td>
                    </tr>
                </template>
                <tr v-else-if="!rows.length">
                    <td :colspan="count" class="px-3 py-6 text-center text-muted"><slot name="empty">No records.</slot></td>
                </tr>
                <template v-else>
                    <tr v-for="row in rows" :key="keyOf(row)" :class="['h-9 border-b border-border bg-surface last:border-b-0 touch:h-11', rowClass(row)]">
                        <component :is="index === 0 ? 'th' : 'td'" v-for="(column, index) in columns" :key="column.key" :scope="index === 0 ? 'row' : undefined" :class="[cellClass(column, index), 'align-top font-normal']">
                            <slot :name="`cell-${column.key}`" :row="row" :value="row[column.key]">{{ row[column.key] }}</slot>
                        </component>
                        <td v-if="slots.actions" class="px-3 py-1 text-right align-top"><slot name="actions" :row="row" /></td>
                    </tr>
                </template>
            </tbody>
        </table>
    </div>
</template>
