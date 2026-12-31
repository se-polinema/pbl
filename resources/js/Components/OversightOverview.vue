<script setup>
import { computed, reactive } from 'vue';
import { Link } from '@inertiajs/vue3';
import { ChevronDown, ChevronRight } from '@lucide/vue';
import { DataTable, Panel } from '@/Components/ui';
import { FIGURES, oversightRows } from '@/lib/oversight';

const props = defineProps({
    oversight: { type: Object, required: true },
});

const open = reactive(new Set());
const rows = computed(() => oversightRows(props.oversight.classes, open));
const toggle = (id) => (open.has(id) ? open.delete(id) : open.add(id));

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

        <DataTable
            v-else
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
                <!-- A class without a block has no figures; a missing one is not zero. -->
                <template v-if="value === undefined">
                    <span v-if="row.enrolled !== false && !['teams', 'studentsWithoutTeam'].includes(figure.key)" class="text-muted">
                        <span aria-hidden="true">—</span><span class="sr-only">no figure</span>
                    </span>
                </template>
                <span
                    v-else
                    :class="[figure.flag && value > 0
                        ? 'inline-block min-w-6 rounded-sm bg-warning-subtle px-1 text-center font-bold text-warning-text'
                        : value === 0 || value === 'none' ? 'text-muted' : '', figure.text ? '' : 'whitespace-nowrap']"
                >{{ value }}</span>
            </template>
        </DataTable>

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
