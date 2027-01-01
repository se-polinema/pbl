<script setup>
import { computed, reactive } from 'vue';
import { Link } from '@inertiajs/vue3';
import { ChevronDown, ChevronRight } from '@lucide/vue';
import { DataTable, Panel } from '@/Components/ui';
import OversightFigure from '@/Components/OversightFigure.vue';
import { FIGURES, oversightRows } from '@/lib/oversight';

const props = defineProps({
    oversight: { type: Object, required: true },
});

const toggled = reactive(new Set());
const rows = computed(() => oversightRows(props.oversight, toggled));
const toggle = (id) => (toggled.has(id) ? toggled.delete(id) : toggled.add(id));

// The first column names the levels shown, which start at the viewer's scope.
const columns = computed(() => [
    { key: 'name', label: props.oversight.scope === 'department' ? 'Department, program, level, class and team' : 'Program, level, class and team', class: 'min-w-40 max-w-40 sm:min-w-52 sm:max-w-72 border-r border-border break-words' },
    ...FIGURES.map((f) => ({ key: f.key, label: f.label, numeric: !f.text, class: f.text ? 'min-w-36' : 'min-w-[4.5rem]' })),
]);

// Departments, programs and levels head the classes below them.
const heading = (row) => ['department', 'program', 'level'].includes(row.kind);
const INDENT = ['', 'pl-2', 'pl-4', 'pl-6', 'pl-8', 'pl-10'];
const CARD_INDENT = ['pl-3', 'pl-5', 'pl-7', 'pl-9', 'pl-11', 'pl-11'];

const link = 'focus-ring rounded text-accent underline-offset-2 hover:underline';
const toggleClass = 'focus-ring inline-flex items-center gap-1 rounded text-xs font-semibold text-muted hover:text-text touch:min-h-11';
const toggleLabel = (row) => `${row.childLabel} (${row.childCount}) of ${row.name}`;
</script>

<template>
    <Panel
        title="Classes overview"
        description="Term selected in the header. A logbook week counts once it has ended; a member is behind when one of those weeks is not handed in."
        padding="none"
    >
        <p v-if="!oversight.tree.length" class="p-4 text-sm text-muted">No classes in this term yet.</p>

        <template v-else>
            <ul class="divide-y divide-border lg:hidden">
                <li
                    v-for="row in rows"
                    :key="row.id"
                    :class="['min-w-0 break-words py-2 pr-3', CARD_INDENT[row.depth], row.kind === 'team' || heading(row) ? 'bg-surface-sunken' : '']"
                >
                    <p :class="['text-sm', heading(row) ? 'font-bold text-text' : 'font-semibold text-text']">
                        <Link v-if="row.kind === 'team'" :href="route('teams.show', row.teamId)" :class="[link, 'inline-flex items-center touch:min-h-11']">{{ row.name }}</Link>
                        <template v-else-if="row.kind !== 'block'">{{ row.name }}</template>
                    </p>
                    <p v-if="row.block" class="text-sm">
                        <Link :href="route('blocks.show', row.block.id)" :class="[link, 'inline-flex items-center touch:min-h-11']">{{ row.block.name }}</Link>
                    </p>
                    <p v-if="row.kind === 'class' && !row.enrolled" class="text-xs text-muted">Not enrolled in a block.</p>
                    <p v-if="row.behind?.length" class="text-xs text-warning-text">Behind: {{ row.behind.join(', ') }}</p>
                    <dl v-if="row.enrolled !== false" class="mt-1 grid grid-cols-2 gap-x-4 gap-y-1">
                        <template v-for="figure in FIGURES" :key="figure.key">
                            <div v-if="row[figure.key] !== undefined" :class="figure.text ? 'col-span-2' : 'flex flex-wrap items-baseline justify-between gap-x-2'">
                                <dt class="text-xs text-muted">{{ figure.label }}</dt>
                                <dd class="ml-auto text-sm tabular-nums text-text"><OversightFigure :row="row" :figure="figure" :value="row[figure.key]" /></dd>
                            </div>
                        </template>
                    </dl>
                    <button v-if="row.childCount" type="button" :class="toggleClass" :aria-expanded="row.expanded" :aria-label="toggleLabel(row)" @click="toggle(row.id)">
                        <component :is="row.expanded ? ChevronDown : ChevronRight" :size="14" aria-hidden="true" />
                        {{ row.childLabel }} ({{ row.childCount }})
                    </button>
                </li>
            </ul>

            <div class="hidden lg:block">
                <DataTable
                    label="Classes overview table"
                    :columns="columns"
                    :rows="rows"
                    :row-class="(row) => (row.kind === 'team' || heading(row) ? '!bg-surface-sunken' : '')"
                    sticky-first
                >
                    <template #cell-name="{ row }">
                        <div :class="INDENT[row.depth]">
                            <p v-if="heading(row) || row.kind === 'class'" class="font-bold">{{ row.name }}</p>
                            <p v-if="row.kind === 'class' && !row.enrolled" class="text-xs text-muted">Not enrolled in a block.</p>
                            <p v-if="row.block">
                                <Link :href="route('blocks.show', row.block.id)" :class="link">{{ row.block.name }}</Link>
                            </p>
                            <template v-if="row.kind === 'team'">
                                <Link :href="route('teams.show', row.teamId)" :class="link">{{ row.name }}</Link>
                                <p v-if="row.behind.length" class="text-xs text-warning-text">Behind: {{ row.behind.join(', ') }}</p>
                            </template>
                            <button v-if="row.childCount" type="button" :class="toggleClass" :aria-expanded="row.expanded" :aria-label="toggleLabel(row)" @click="toggle(row.id)">
                                <component :is="row.expanded ? ChevronDown : ChevronRight" :size="14" aria-hidden="true" />
                                {{ row.childLabel }} ({{ row.childCount }})
                            </button>
                        </div>
                    </template>

                    <template v-for="figure in FIGURES" :key="figure.key" #[`cell-${figure.key}`]="{ row, value }">
                        <OversightFigure :row="row" :figure="figure" :value="value" />
                    </template>
                </DataTable>
            </div>
        </template>

        <div v-if="oversight.outsideClasses.length" class="border-t border-border px-4 py-3">
            <h3 class="text-sm font-semibold text-text">Not tied to a class</h3>
            <ul class="mt-1 space-y-1 text-sm text-muted">
                <li v-for="block in oversight.outsideClasses" :key="block.id" class="break-words">
                    <Link :href="route('blocks.show', block.id)" :class="link">{{ block.name }}</Link><template v-if="block.proposalsWaiting">, proposals waiting {{ block.proposalsWaiting }}</template><template v-if="block.teams.length">, teams without students:
                        <template v-for="(team, index) in block.teams" :key="team.id"><template v-if="index">, </template><Link :href="route('teams.show', team.id)" :class="link">{{ team.name }}</Link></template>
                    </template>
                </li>
            </ul>
        </div>
    </Panel>
</template>
