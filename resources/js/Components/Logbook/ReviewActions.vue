<script setup>
/* Verify, or reject with a reason. The server returns to the page it came from. */
import { nextTick, ref } from 'vue';
import { router, useForm } from '@inertiajs/vue3';
import { Alert, Button, Field, Textarea } from '@/Components/ui';

const props = defineProps({
    logbookId: { type: String, required: true },
    subject: { type: String, required: true }, // whose entry, for the button names
});

const rejecting = ref(false);
const verifying = ref(false);
const failure = ref('');
const reason = ref(null);
const form = useForm({ reason: '' });

const keep = { preserveScroll: true, preserveState: true };

function verify() {
    failure.value = '';
    router.post(route('logbooks.verify', props.logbookId), {}, {
        ...keep,
        onStart: () => { verifying.value = true; },
        onFinish: () => { verifying.value = false; },
        onError: (errors) => { failure.value = errors.logbook; },
    });
}

async function startReject() {
    rejecting.value = true;
    await nextTick();
    reason.value?.querySelector('textarea')?.focus();
}

const reject = () => form.post(route('logbooks.reject', props.logbookId), {
    ...keep,
    onError: (errors) => { failure.value = errors.logbook ?? ''; },
});
</script>

<template>
    <div class="space-y-2">
        <Alert v-if="failure" tone="danger" title="Not saved">{{ failure }}</Alert>
        <div v-if="!rejecting" class="flex flex-wrap gap-2">
            <Button variant="primary" :loading="verifying" :aria-label="`Verify ${subject}`" @click="verify">Verify</Button>
            <Button :aria-label="`Reject ${subject}`" @click="startReject">Reject</Button>
        </div>
        <form v-else ref="reason" class="max-w-xl space-y-2" @submit.prevent="reject">
            <Field label="Reason for rejecting" hint="The student sees this." :error="form.errors.reason" required>
                <Textarea v-model="form.reason" :rows="2" required />
            </Field>
            <div class="flex flex-wrap gap-2">
                <Button type="submit" variant="danger" :loading="form.processing" :disabled="!form.reason.trim()">Reject entry</Button>
                <Button variant="ghost" @click="rejecting = false">Cancel</Button>
            </div>
        </form>
    </div>
</template>
