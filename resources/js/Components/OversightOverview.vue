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

const open = reactive(new Set());
const rows = computed(() => oversightRows(props.oversight.classes, open));
const toggle = (id) => (open.has(id) ? open.delete(id) : open.add(id));

// A card per class or block row, with the team rows that follow it.
const cards = computed(() => rows.value.reduce((list, row) => {
    if (row.kind === 'team') list.at(-1).teams.push(row);
    else list.push({ row, teams: [] });

    return list;
}, []));

const columns = [
    { key: 'name', label: 'Class, block and team', class: 'min-w-40 max-w-40 sm:min-w-52 sm:max-w-72 border-r border-border break-words' },
    ...FIGURES.map((f) => ({ key: f.key, label: f.label, numeric: !f.text, class: f.text ? 'min-w-36' : 'min-w-[4.5rem]' })),
];

const link = 'focus-ring rounded text-accent underline-offset-2 hover:underline';
</script>

<template>
    <Panel
        title="Classes overview"
        description="Term selected in the header. A logbook week counts once it has ended; a member is behind when one of those weeks is not handed in."
        padding="none"
    >
        <p v-if="!oversight.classes.length" class="p-4 text-sm text-muted">No classes in this term yet.</p>

        <template v-else>
            <!-- Below 1024px every figure is shown without sideways scrolling. -->
            <ul class="divide-y divide-border lg:hidden">
                <li v-for="card in cards" :key="card.row.id" class="px-4 py-3">
                    <p v-if="card.row.kind === 'class'" class="text-sm font-bold text-text">
                        {{ card.row.name }} <span class="font-normal text-muted">{{ card.row.program }}</span>
                    </p>
                    <p v-if="card.row.kind === 'class' && !card.row.enrolled" class="text-xs text-muted">Not enrolled in a block.</p>
                    <p v-if="card.row.block" class="text-sm">
                        <Link :href="route('blocks.show', card.row.block.id)" :class="[link, 'inline-flex items-center touch:min-h-11']">{{ card.row.block.name }}</Link>
                    </p>
                    <dl v-if="card.row.enrolled !== false" class="mt-1 grid grid-cols-2 gap-x-4 gap-y-1">
                        <div v-for="figure in FIGURES" :key="figure.key" :class="figure.text ? 'col-span-2' : 'flex flex-wrap items-baseline justify-between gap-x-2'">
                            <dt class="text-xs text-muted">{{ figure.label }}</dt>
                            <dd class="ml-auto text-sm tabular-nums text-text"><OversightFigure :row="card.row" :figure="figure" :value="card.row[figure.key]" /></dd>
                        </div>
                    </dl>
                    <button
                        v-if="card.row.teamCount"
                        type="button"
                        class="focus-ring mt-1 inline-flex min-h-11 items-center gap-1 rounded text-sm font-semibold text-muted hover:text-text"
                        :aria-expanded="card.row.expanded"
                        @click="toggle(card.row.id)"
                    >
                        <component :is="card.row.expanded ? ChevronDown : ChevronRight" :size="16" aria-hidden="true" />
                        Teams ({{ card.row.teamCount }})
                    </button>
                    <ul v-if="card.teams.length" class="space-y-2">
                        <li v-for="team in card.teams" :key="team.id" class="rounded border border-border bg-surface-sunken px-3 py-2">
                            <Link :href="route('teams.show', team.teamId)" :class="[link, 'inline-flex items-center text-sm font-semibold touch:min-h-11']">{{ team.name }}</Link>
                            <p v-if="team.behind.length" class="text-xs text-warning-text">Behind: {{ team.behind.join(', ') }}</p>
                            <dl class="mt-1 grid grid-cols-2 gap-x-4 gap-y-1">
                                <template v-for="figure in FIGURES" :key="figure.key">
                                    <div v-if="team[figure.key] !== undefined" :class="figure.text ? 'col-span-2' : 'flex flex-wrap items-baseline justify-between gap-x-2'">
                                        <dt class="text-xs text-muted">{{ figure.label }}</dt>
                                        <dd class="ml-auto text-sm tabular-nums text-text"><OversightFigure :row="team" :figure="figure" :value="team[figure.key]" /></dd>
                                    </div>
                                </template>
                            </dl>
                        </li>
                    </ul>
                </li>
            </ul>

            <div class="hidden lg:block">
            <DataTable
                label="Classes overview table"
                :columns="columns"
                :rows="rows"
                :row-class="(row) => (row.kind === 'team' ? '!bg-surface-sunken' : '')"
                sticky-first
            >
                <template #cell-name="{ row }">
                    <div :class="row.kind === 'team' ? 'pl-5' : row.kind === 'block' ? 'pl-3' : ''">
                        <p v-if="row.kind === 'class'" class="font-bold">
                            {{ row.name }}
                            <span class="font-normal text-muted">{{ row.program }}</span>
                        </p>
                        <p v-if="row.kind === 'class' && !row.enrolled" class="text-xs text-muted">Not enrolled in a block.</p>
                        <p v-if="row.block">
                            <Link :href="route('blocks.show', row.block.id)" :class="link">{{ row.block.name }}</Link>
                        </p>
                        <button
                            v-if="row.teamCount"
                            type="button"
                            class="focus-ring inline-flex items-center gap-1 rounded text-xs font-semibold text-muted hover:text-text touch:min-h-11"
                            :aria-expanded="row.expanded"
                            @click="toggle(row.id)"
                        >
                            <component :is="row.expanded ? ChevronDown : ChevronRight" :size="14" aria-hidden="true" />
                            Teams ({{ row.teamCount }})
                        </button>
                        <template v-if="row.kind === 'team'">
                            <Link :href="route('teams.show', row.teamId)" :class="link">{{ row.name }}</Link>
                            <p v-if="row.behind.length" class="text-xs text-warning-text">Behind: {{ row.behind.join(', ') }}</p>
                        </template>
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
