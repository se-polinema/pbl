<script setup>
import { DropdownMenuContent, DropdownMenuItem, DropdownMenuLabel, DropdownMenuPortal, DropdownMenuRoot, DropdownMenuTrigger } from 'reka-ui';
import { Link } from '@inertiajs/vue3';
import { Check } from '@lucide/vue';

defineProps({
    // { label, href?, method?, onSelect?, icon?, tone?, disabled?, checked?, hint? }
    // `checked` (true or false) turns the items into a list with one choice marked.
    items: { type: Array, default: () => [] },
    align: { type: String, default: 'end' },
    heading: { type: String, default: '' },
});
</script>

<template>
    <!-- Not modal: a modal menu hides the page from assistive technology while it still holds focusable elements. -->
    <DropdownMenuRoot :modal="false">
        <!-- The slot holds one button; it becomes the trigger. -->
        <DropdownMenuTrigger as-child><slot name="trigger" /></DropdownMenuTrigger>
        <DropdownMenuPortal>
            <DropdownMenuContent :align="align" :side-offset="4" class="ui-popup max-h-72 min-w-44 overflow-y-auto">
                <DropdownMenuLabel v-if="heading" class="block px-2 py-1 text-xs font-semibold text-muted">{{ heading }}</DropdownMenuLabel>
                <slot name="header" />
                <slot>
                    <template v-for="item in items" :key="item.label">
                        <DropdownMenuItem v-if="item.href" as-child :disabled="item.disabled">
                            <Link
                                :href="item.href"
                                :method="item.method ?? 'get'"
                                :as="item.method && item.method !== 'get' ? 'button' : 'a'"
                                :class="['ui-option w-full text-left', item.tone === 'danger' && 'text-danger-text']"
                            >
                                <component :is="item.icon" v-if="item.icon" :size="14" aria-hidden="true" />
                                {{ item.label }}
                            </Link>
                        </DropdownMenuItem>
                        <DropdownMenuItem
                            v-else
                            :disabled="item.disabled"
                            :class="['ui-option w-full', item.tone === 'danger' && 'text-danger-text', item.checked && 'font-semibold']"
                            @select="item.onSelect?.()"
                        >
                            <Check v-if="item.checked !== undefined" :size="14" :class="['shrink-0', !item.checked && 'invisible']" aria-hidden="true" />
                            <component :is="item.icon" v-if="item.icon" :size="14" aria-hidden="true" />
                            <span class="flex-1 whitespace-nowrap">{{ item.label }}</span>
                            <span v-if="item.checked" class="sr-only">(selected)</span>
                            <span v-if="item.hint" class="text-xs font-normal text-muted">{{ item.hint }}</span>
                        </DropdownMenuItem>
                    </template>
                </slot>
            </DropdownMenuContent>
        </DropdownMenuPortal>
    </DropdownMenuRoot>
</template>
