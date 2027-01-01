<script setup>
import { computed, ref } from 'vue';
import { useForm } from '@inertiajs/vue3';
import { Button, EmptyState, Field, Input, Panel } from '@/Components/ui';

const props = defineProps({
    students: { type: Array, required: true }, // { nim, name, classes, conditions }
});

const search = ref('');

// Every word has to occur somewhere in the row.
const matches = computed(() => {
    const words = search.value.toLowerCase().split(/\s+/).filter(Boolean);

    return props.students.filter((student) => {
        const text = [student.nim, student.name, ...student.classes, ...student.conditions].join(' ').toLowerCase();

        return words.every((word) => text.includes(word));
    });
});

// A row for each of several hundred students would slow the sign-in page.
const LIMIT = 50;
const shown = computed(() => matches.value.slice(0, LIMIT));

const form = useForm({ nim: '' });

const signIn = (nim) => {
    form.nim = nim;
    form.post(route('login.siakad.demo'));
};
</script>

<template>
    <Panel title="Simulated SIAKAD (local only)" description="No request is sent to SIAKAD. Choose a demo student to sign in as." padding="none">
        <div class="border-b border-border p-4">
            <Field label="Filter students" hint="By NIM, name, class or condition.">
                <Input v-model="search" type="search" />
            </Field>
            <p class="mt-2 text-xs text-muted" aria-live="polite">
                <template v-if="matches.length > shown.length">Showing {{ shown.length }} of {{ matches.length }} students. Filter to narrow the list.</template>
                <template v-else>{{ matches.length }} of {{ students.length }} students</template>
            </p>
        </div>

        <ul v-if="matches.length" class="max-h-96 divide-y divide-border overflow-y-auto">
            <li v-for="student in shown" :key="student.nim" class="flex items-start justify-between gap-3 px-4 py-2">
                <div class="min-w-0">
                    <p class="text-sm font-semibold text-text">{{ student.name || 'No name yet' }}</p>
                    <p class="text-xs tabular-nums text-muted">{{ student.nim }} · {{ student.classes.join(', ') || 'No class' }}</p>
                    <ul v-if="student.conditions.length" class="mt-1 flex flex-wrap gap-1" aria-label="Conditions">
                        <li v-for="condition in student.conditions" :key="condition" class="rounded-sm border border-border-strong px-1.5 text-xs leading-5 text-muted">
                            {{ condition }}
                        </li>
                    </ul>
                </div>
                <Button :loading="form.processing && form.nim === student.nim" :disabled="form.processing" :aria-label="`Sign in as ${student.nim}`" @click="signIn(student.nim)">
                    Sign in
                </Button>
            </li>
        </ul>
        <EmptyState v-else title="No student matches" />
    </Panel>
</template>
