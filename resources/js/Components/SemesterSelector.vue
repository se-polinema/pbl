<script setup>
import { computed } from 'vue';
import { usePage, router } from '@inertiajs/vue3';
import { CalendarDays, ChevronDown } from '@lucide/vue';
import { DropdownMenu } from '@/Components/ui';

const page = usePage();

const terms        = computed(() => page.props.terms ?? []);
const activeTermId = computed(() => page.props.activeTermId);
const activeTerm   = computed(() => terms.value.find(t => t.id === activeTermId.value));

function switchTerm(termId) {
    if (termId === activeTermId.value) return;
    // preserveState: false forces Inertia to reload the page's props
    // so the re-scoped list data is reflected immediately.
    router.post(route('semester.update'), { term_id: termId }, {
        preserveScroll: true,
        preserveState: false,
    });
}

const items = computed(() => terms.value.map((term) => ({
    label: term.label,
    checked: term.id === activeTermId.value,
    hint: term.is_active ? 'Active' : '',
    onSelect: () => switchTerm(term.id),
})));
</script>

<template>
    <!-- Hidden when there is only one term (nothing to switch). -->
    <DropdownMenu v-if="terms.length > 1" :items="items" heading="Semester">
        <template #trigger>
            <button
                type="button"
                class="focus-ring inline-flex h-9 items-center gap-1.5 rounded px-2 text-sm font-semibold text-text hover:bg-surface-sunken touch:h-11 touch:min-w-11"
                :aria-label="`Semester: ${activeTerm?.label ?? 'none'}`"
            >
                <CalendarDays :size="18" class="shrink-0 text-muted" aria-hidden="true" />
                <span class="hidden whitespace-nowrap sm:block">{{ activeTerm?.label ?? '—' }}</span>
                <ChevronDown :size="14" class="hidden shrink-0 text-muted sm:block" aria-hidden="true" />
            </button>
        </template>
    </DropdownMenu>
</template>
