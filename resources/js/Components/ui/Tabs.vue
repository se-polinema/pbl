<script setup>
import { computed } from 'vue';
import { Link, usePage } from '@inertiajs/vue3';
import { TabsContent, TabsList, TabsRoot, TabsTrigger } from 'reka-ui';

const props = defineProps({
    tabs: { type: Array, required: true }, // { key, label, href?, count? }
    label: { type: String, required: true },
});
const model = defineModel({ type: String, default: undefined });

const links = computed(() => props.tabs.some((t) => t.href));
const page = usePage();
const current = (tab) => (model.value !== undefined ? tab.key === model.value : tab.href && new URL(tab.href, 'http://x').pathname === page.url.split('?')[0]);

const base = 'focus-ring -mb-px inline-flex h-9 items-center gap-1.5 whitespace-nowrap border-b-2 px-3 text-sm font-semibold focus-visible:-outline-offset-2 touch:h-11';
const on = 'border-accent bg-accent-subtle text-accent';
const off = 'border-transparent text-muted hover:text-text';
</script>

<template>
    <nav v-if="links" :aria-label="label" class="flex overflow-x-auto border-b border-border">
        <Link v-for="tab in tabs" :key="tab.key" :href="tab.href" :aria-current="current(tab) ? 'page' : undefined" :class="[base, current(tab) ? on : off]">
            {{ tab.label }}<span v-if="tab.count !== undefined" class="font-normal tabular-nums">({{ tab.count }})</span>
        </Link>
    </nav>
    <TabsRoot v-else v-model="model" :default-value="tabs[0]?.key">
        <TabsList :aria-label="label" class="flex overflow-x-auto border-b border-border">
            <TabsTrigger v-for="tab in tabs" :key="tab.key" :value="tab.key" :class="[base, 'border-transparent text-muted hover:text-text data-[state=active]:border-accent data-[state=active]:bg-accent-subtle data-[state=active]:text-accent']">
                {{ tab.label }}<span v-if="tab.count !== undefined" class="font-normal tabular-nums">({{ tab.count }})</span>
            </TabsTrigger>
        </TabsList>
        <TabsContent v-for="tab in tabs" :key="tab.key" :value="tab.key" class="focus-ring py-3 text-sm text-text">
            <slot :name="tab.key" />
        </TabsContent>
    </TabsRoot>
</template>
