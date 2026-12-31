<script setup>
import { Link } from '@inertiajs/vue3';
import DashboardSection from '@/Components/DashboardSection.vue';
import OversightStatLine from '@/Components/OversightStatLine.vue';

defineProps({
    oversight: { type: Object, required: true },
});

const linkClass = 'font-medium text-indigo-600 hover:underline dark:text-indigo-400';
</script>

<template>
    <DashboardSection title="Classes Overview">
        <p class="text-xs text-gray-500 dark:text-gray-400">
            Term selected in the header. A logbook week counts once it has ended; a member is behind when one of those weeks is not handed in.
        </p>

        <p v-if="!oversight.classes.length" class="mt-4 text-sm text-gray-500 dark:text-gray-400">No classes in this term yet.</p>

        <div class="divide-y divide-gray-200 dark:divide-gray-700">
            <section v-for="group in oversight.classes" :key="group.id" class="min-w-0 py-4">
                <h4 class="text-sm font-semibold text-gray-900 dark:text-white">
                    {{ group.name }}
                    <span class="font-normal text-gray-500 dark:text-gray-400">· {{ group.program }}</span>
                </h4>
                <OversightStatLine v-if="group.blocks.length" class="mt-1" :stats="group.stats" />
                <p v-else class="mt-1 text-xs text-gray-500 dark:text-gray-400">Not enrolled in a block.</p>

                <div v-for="block in group.blocks" :key="block.id" class="mt-3 border-l-2 border-gray-200 pl-3 dark:border-gray-700">
                    <Link :href="route('blocks.show', block.id)" :class="['break-words text-sm', linkClass]">{{ block.name }}</Link>
                    <!-- With one block the figures are those of the class. -->
                    <OversightStatLine v-if="group.blocks.length > 1" class="mt-1" :stats="block.stats" />

                    <details v-if="block.teams.length" class="mt-1">
                        <summary class="cursor-pointer text-xs text-gray-600 dark:text-gray-300">
                            Teams ({{ block.teams.length }})
                        </summary>
                        <ul class="mt-1 divide-y divide-gray-100 dark:divide-gray-700/60">
                            <li v-for="team in block.teams" :key="team.id" class="py-2">
                                <Link :href="route('teams.show', team.id)" :class="['break-words text-sm', linkClass]">{{ team.name }}</Link>
                                <OversightStatLine class="mt-1" :stats="team.stats" />
                                <p v-if="team.behind.length" class="mt-1 text-xs text-amber-700 dark:text-amber-300">
                                    Behind: {{ team.behind.join(', ') }}
                                </p>
                            </li>
                        </ul>
                    </details>
                </div>
            </section>
        </div>

        <div v-if="oversight.outsideClasses.length" class="border-t border-gray-200 pt-4 dark:border-gray-700">
            <h4 class="text-sm font-semibold text-gray-900 dark:text-white">Not tied to a class</h4>
            <ul class="mt-1 space-y-1 text-xs text-gray-600 dark:text-gray-300">
                <li v-for="block in oversight.outsideClasses" :key="block.id" class="break-words">
                    <Link :href="route('blocks.show', block.id)" :class="linkClass">{{ block.name }}</Link>
                    <span v-if="block.proposalsWaiting"> · proposals waiting {{ block.proposalsWaiting }}</span>
                    <span v-if="block.teams.length">
                        · teams without students:
                        <template v-for="(team, index) in block.teams" :key="team.id">
                            <template v-if="index">, </template>
                            <Link :href="route('teams.show', team.id)" :class="linkClass">{{ team.name }}</Link>
                        </template>
                    </span>
                </li>
            </ul>
        </div>
    </DashboardSection>
</template>
