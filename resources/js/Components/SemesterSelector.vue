<script setup>
import { computed } from 'vue';
import { usePage, router } from '@inertiajs/vue3';
import { CalendarDays, Check } from 'lucide-vue-next';
import Dropdown from '@/Components/Dropdown.vue';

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
</script>

<template>
    <!-- Hide entirely when there is only one term (nothing to switch). -->
    <Dropdown
        v-if="terms.length > 1"
        align="right"
        width="56"
        content-classes="py-1 bg-white dark:bg-gray-800"
    >
        <template #trigger>
            <button
                class="flex items-center gap-1.5 rounded-lg px-2.5 py-1.5 text-sm font-medium text-gray-600 transition hover:bg-gray-100 dark:text-gray-400 dark:hover:bg-gray-700"
                :title="activeTerm?.name"
            >
                <CalendarDays :size="15" class="shrink-0 text-gray-400 dark:text-gray-500" />
                <span class="hidden max-w-[100px] truncate sm:block">
                    {{ activeTerm?.code ?? '—' }}
                </span>
            </button>
        </template>

        <template #content>
            <p class="px-4 pt-2 pb-1 text-[11px] font-semibold uppercase tracking-wide text-gray-400 dark:text-gray-500">
                Semester
            </p>
            <div class="max-h-60 overflow-y-auto">
                <button
                    v-for="term in terms"
                    :key="term.id"
                    class="flex w-full items-start gap-2 px-4 py-2 text-left text-sm transition"
                    :class="term.id === activeTermId
                        ? 'font-semibold text-indigo-700 dark:text-indigo-300'
                        : 'text-gray-700 hover:bg-gray-50 dark:text-gray-300 dark:hover:bg-gray-700/60'"
                    @click="switchTerm(term.id)"
                >
                    <Check
                        v-if="term.id === activeTermId"
                        :size="14"
                        class="mt-0.5 shrink-0 text-indigo-600 dark:text-indigo-400"
                    />
                    <span v-else class="mt-0.5 inline-block h-3.5 w-3.5 shrink-0" />

                    <div class="min-w-0 flex-1">
                        <div class="truncate">{{ term.name }}</div>
                        <div class="text-xs text-gray-400 dark:text-gray-500">{{ term.code }}</div>
                    </div>

                    <span
                        v-if="term.is_active"
                        class="mt-0.5 shrink-0 rounded-full bg-green-100 px-1.5 py-0.5 text-[10px] font-semibold text-green-700 dark:bg-green-500/20 dark:text-green-400"
                    >
                        Active
                    </span>
                </button>
            </div>
        </template>
    </Dropdown>
</template>
