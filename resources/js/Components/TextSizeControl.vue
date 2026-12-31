<script setup>
import { computed } from 'vue';
import { ALargeSmall } from '@lucide/vue';
import { DropdownMenu } from '@/Components/ui';
import { useTextSize } from '@/composables/useTextSize.js';
import { TEXT_SIZES } from '@/lib/textSize.js';

const { textSize, setTextSize } = useTextSize();

const items = computed(() => TEXT_SIZES.map((size) => ({
    label: size.label,
    checked: size.key === textSize.value,
    onSelect: () => setTextSize(size.key),
})));
</script>

<template>
    <DropdownMenu :items="items" heading="Text size">
        <template #trigger>
            <button
                type="button"
                aria-label="Text size"
                class="focus-ring inline-flex h-9 w-9 items-center justify-center rounded text-muted hover:bg-surface-sunken hover:text-text touch:h-11 touch:w-11"
            >
                <ALargeSmall :size="20" aria-hidden="true" />
            </button>
        </template>
    </DropdownMenu>
</template>
