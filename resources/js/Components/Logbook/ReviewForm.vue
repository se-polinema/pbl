<script setup>
/* A new review of a week, or a change to one's own (`review`). */
import { computed, ref } from 'vue';
import { useForm } from '@inertiajs/vue3';
import { Alert, Button, Field, Input, RadioGroup, Textarea } from '@/Components/ui';

const props = defineProps({
    logbookId: { type: String, required: true },
    version: { type: Number, required: true },
    activities: { type: Array, default: () => [] }, // { id, label }
    canRequestRevision: { type: Boolean, default: true },
    subject: { type: String, required: true }, // whose week, for the button names
    review: { type: Object, default: null },
});
const emit = defineEmits(['done']);

const DECISIONS = computed(() => [
    { value: 'none', label: 'Comment only' },
    { value: 'approve', label: 'Approve' },
    { value: 'request_revision', label: 'Request revision', disabled: !props.canRequestRevision },
]);

const existing = Object.fromEntries((props.review?.remarks ?? []).map((r) => [r.activityId, r.remark]));
const form = useForm({
    decision: props.review?.decision ?? 'none',
    comment: props.review?.comment ?? '',
    remarks: { ...existing },
});
const remarking = ref(Object.keys(existing).length > 0);
const failure = ref('');

function save() {
    failure.value = '';
    const options = {
        preserveScroll: true,
        preserveState: true,
        onError: (errors) => { failure.value = errors.logbook ?? ''; },
        onSuccess: () => { form.reset(); emit('done'); },
    };
    form.transform((data) => ({ ...data, decision: data.decision === 'none' ? null : data.decision, version: props.version }));

    return props.review
        ? form.patch(route('logbooks.reviews.update', [props.logbookId, props.review.id]), options)
        : form.post(route('logbooks.reviews.store', props.logbookId), options);
}
</script>

<template>
    <form class="max-w-xl space-y-2" :aria-label="`Review ${subject}`" @submit.prevent="save">
        <Alert v-if="failure" tone="danger" title="Not saved">{{ failure }}</Alert>
        <Field label="Comment" hint="The student sees it." :error="form.errors.comment" :required="form.decision === 'request_revision'">
            <Textarea v-model="form.comment" :rows="2" />
        </Field>
        <RadioGroup v-model="form.decision" :options="DECISIONS" orientation="horizontal" label="Decision" />
        <template v-if="activities.length">
            <Button variant="ghost" :aria-expanded="remarking" @click="remarking = !remarking">Remarks on single entries</Button>
            <div v-if="remarking" class="space-y-2">
                <Field v-for="activity in activities" :key="activity.id" :label="activity.label">
                    <Input v-model="form.remarks[activity.id]" maxlength="1000" />
                </Field>
            </div>
        </template>
        <div class="flex flex-wrap gap-2">
            <Button type="submit" variant="primary" :loading="form.processing" :aria-label="`Save review of ${subject}`">Save review</Button>
            <Button v-if="review" variant="ghost" @click="emit('done')">Cancel</Button>
        </div>
    </form>
</template>
