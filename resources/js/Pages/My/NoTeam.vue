<script setup>
import { Head, Link } from '@inertiajs/vue3';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { EmptyState, PageHeader, Panel } from '@/Components/ui';

defineProps({
    title: { type: String, required: true },
});
</script>

<template>
    <Head :title="title" />

    <AuthenticatedLayout>
        <div class="space-y-4 px-4 py-4 lg:px-6 lg:py-6">
            <PageHeader :title="title" />
            <Panel>
                <EmptyState title="You are not in an active team" :level="2" description="Your logbook and tasks belong to a team. Join one, or ask your lecturer to add you.">
                    <Link :href="route('teams.index')" class="focus-ring inline-flex items-center rounded text-sm font-semibold text-accent underline touch:min-h-11">Browse teams</Link>
                </EmptyState>
            </Panel>
        </div>
    </AuthenticatedLayout>
</template>
