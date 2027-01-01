<script setup>
import { Link } from '@inertiajs/vue3';
import { EmptyState, Panel } from '@/Components/ui';

defineProps({
    notifications: { type: Array, default: () => [] },
});
</script>

<template>
    <Panel title="Recent notifications" padding="none">
        <template v-if="notifications.length" #actions>
            <Link :href="route('notifications.index')" class="focus-ring inline-flex items-center rounded text-sm font-semibold text-accent underline-offset-2 hover:underline touch:min-h-11">View all</Link>
        </template>
        <ul v-if="notifications.length" class="divide-y divide-border">
            <li v-for="note in notifications" :key="note.id" class="flex min-h-9 items-center gap-2 px-4 py-1 text-sm">
                <span :class="['h-2 w-2 shrink-0 rounded-full', note.read ? '' : 'bg-accent']" aria-hidden="true" />
                <p :class="['min-w-0 flex-1', note.read ? 'text-muted' : 'font-semibold text-text']">
                    <span v-if="!note.read" class="sr-only">Unread: </span>{{ note.message }}
                </p>
                <span class="shrink-0 text-xs text-muted">{{ note.time }}</span>
            </li>
        </ul>
        <EmptyState v-else title="No notifications yet" />
    </Panel>
</template>
