<script setup>
import { StatusBadge } from '@/Components/ui';
import { safeHref } from '@/lib/safeHref';

defineProps({
    evidences: { type: Array, required: true }, // { id, type, ref, status }
});

const TYPES = { git_commit: 'Commit', file: 'File', url: 'Link', task_ref: 'Task' };
</script>

<template>
    <ul v-if="evidences.length" class="space-y-1" aria-label="Evidence">
        <li v-for="evidence in evidences" :key="evidence.id" class="flex flex-wrap items-center gap-2 text-sm">
            <span class="shrink-0 text-xs font-semibold text-muted">{{ TYPES[evidence.type] ?? evidence.type }}</span>
            <a v-if="safeHref(evidence.ref)" :href="safeHref(evidence.ref)" target="_blank" rel="noopener noreferrer" class="focus-ring inline-flex min-w-0 items-center break-all rounded text-accent underline touch:min-h-11">{{ evidence.ref }}</a>
            <span v-else class="min-w-0 break-all text-text">{{ evidence.ref }}</span>
            <StatusBadge v-if="evidence.status" domain="evidenceVerification" :value="evidence.status" />
        </li>
    </ul>
    <p v-else class="text-sm text-muted">No evidence attached.</p>
</template>
