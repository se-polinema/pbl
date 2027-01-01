<script setup>
/* The classes one lecturer assignment reviews; no class chosen means all of them. */
import { computed } from 'vue';
import { useForm } from '@inertiajs/vue3';
import { Button, Combobox, Field } from '@/Components/ui';

const props = defineProps({
    blockId: { type: String, required: true },
    assignment: { type: Object, required: true },
    classGroups: { type: Array, default: () => [] },
    editable: { type: Boolean, default: false },
});

const ids = () => (props.assignment.class_groups ?? []).map((c) => c.id);
const form = useForm({ class_group_ids: ids() });

const options = computed(() => props.classGroups.map((c) => ({ value: c.id, label: c.name })));
const names = computed(() => (props.assignment.class_groups ?? []).map((c) => c.name).sort().join(', ') || 'All classes');
const error = computed(() => Object.values(form.errors)[0] ?? '');
const label = computed(() => `Classes of ${props.assignment.user?.name}, ${props.assignment.course?.code}`);

const save = () => form.put(route('blocks.lecturers.classes', [props.blockId, props.assignment.id]), {
    preserveScroll: true,
    onSuccess: () => { form.defaults({ class_group_ids: ids() }); form.reset(); },
});
</script>

<template>
    <div class="mt-1">
        <p class="text-xs text-muted">Reviews: <span class="text-text">{{ names }}</span></p>
        <form v-if="editable" class="mt-1 flex flex-wrap items-end gap-2" @submit.prevent="save">
            <Field :label="label" :error="error" class="min-w-56 flex-1 [&>label]:sr-only">
                <Combobox v-model="form.class_group_ids" multiple :options="options" placeholder="All classes" />
            </Field>
            <Button type="submit" :loading="form.processing" :disabled="!form.isDirty">Save classes</Button>
        </form>
    </div>
</template>
