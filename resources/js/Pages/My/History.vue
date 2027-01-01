<script setup>
import { Head } from '@inertiajs/vue3';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { EmptyState, PageHeader, Panel, StatusBadge } from '@/Components/ui';

defineProps({
    terms: { type: Array, required: true },
});
</script>

<template>
    <Head title="My history" />
    <AuthenticatedLayout>
        <div class="space-y-4 px-4 py-4 lg:px-6 lg:py-6">
            <PageHeader title="My history" description="Your classes, teams and work, term by term." />

            <EmptyState v-if="!terms.length" title="Nothing is recorded for you yet" />

            <Panel v-for="term in terms" :key="term.id" :title="term.label">
                <p class="flex flex-wrap items-center gap-2 text-sm text-muted">
                    <span>{{ term.class ? `Class ${term.class}` : 'No class' }}</span>
                    <StatusBadge domain="student" :value="term.status" />
                </p>

                <section v-for="team in term.teams" :key="team.id" class="mt-3 border-t border-border pt-3 text-sm">
                    <h3 class="break-words font-semibold text-text">{{ team.name }}</h3>
                    <p class="break-words text-muted">{{ team.block }}<template v-if="team.left">. You left this team.</template></p>
                    <p v-if="team.teammates.length" class="break-words text-muted">With {{ team.teammates.join(', ') }}</p>
                    <p v-if="team.contribution !== null" class="text-muted">Contribution factor {{ team.contribution }}</p>

                    <details v-if="team.logbooks.length" class="mt-1">
                        <summary class="focus-ring cursor-pointer rounded font-semibold text-text touch:min-h-11">Logbook ({{ team.logbooks.length }})</summary>
                        <ul class="divide-y divide-border">
                            <li v-for="entry in team.logbooks" :key="entry.id" class="py-1">
                                <p class="flex flex-wrap items-center gap-2 text-muted">Week of {{ entry.week }}, {{ entry.hours }} h<template v-if="entry.markedDays">, {{ entry.markedDays }} days without PBL activity</template> <StatusBadge domain="logbook" :value="entry.status" /></p>
                                <p v-for="(activity, index) in entry.activities" :key="index" class="whitespace-pre-line break-words text-text"><span class="tabular-nums text-muted">{{ activity.date }}, {{ activity.hours }} h.</span> {{ activity.description }}</p>
                            </li>
                        </ul>
                    </details>
                    <details v-if="team.tasks.length" class="mt-1">
                        <summary class="focus-ring cursor-pointer rounded font-semibold text-text touch:min-h-11">Tasks ({{ team.tasks.length }})</summary>
                        <ul class="divide-y divide-border">
                            <li v-for="task in team.tasks" :key="task.id" class="flex flex-wrap items-center justify-between gap-2 py-1">
                                <span class="break-words text-text">{{ task.title }}</span>
                                <StatusBadge domain="task" :value="task.column" />
                            </li>
                        </ul>
                    </details>
                </section>
            </Panel>
        </div>
    </AuthenticatedLayout>
</template>
