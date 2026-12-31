<script setup>
import { DropdownMenuContent, DropdownMenuItem, DropdownMenuPortal, DropdownMenuRoot, DropdownMenuTrigger } from 'reka-ui';
import { Link } from '@inertiajs/vue3';

defineProps({
    items: { type: Array, default: () => [] }, // { label, href?, method?, onSelect?, icon?, tone?, disabled? }
    align: { type: String, default: 'end' },
});
</script>

<template>
    <!-- Not modal: a modal menu hides the page from assistive technology while it still holds focusable elements. -->
    <DropdownMenuRoot :modal="false">
        <!-- The slot holds one button; it becomes the trigger. -->
        <DropdownMenuTrigger as-child><slot name="trigger" /></DropdownMenuTrigger>
        <DropdownMenuPortal>
            <DropdownMenuContent :align="align" :side-offset="4" class="ui-popup min-w-44">
                <slot>
                    <DropdownMenuItem
                        v-for="item in items"
                        :key="item.label"
                        :as="item.href ? Link : 'div'"
                        v-bind="item.href ? { href: item.href, method: item.method } : {}"
                        :disabled="item.disabled"
                        :class="['ui-option w-full', item.tone === 'danger' && 'text-danger-text']"
                        @select="item.onSelect?.()"
                    >
                        <component :is="item.icon" v-if="item.icon" :size="14" aria-hidden="true" />
                        {{ item.label }}
                    </DropdownMenuItem>
                </slot>
            </DropdownMenuContent>
        </DropdownMenuPortal>
    </DropdownMenuRoot>
</template>
