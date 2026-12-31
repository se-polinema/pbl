<script setup>
import { computed, ref } from 'vue';
import { Head, router, useForm, usePage } from '@inertiajs/vue3';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import InputError from '@/Components/InputError.vue';
import PrimaryButton from '@/Components/PrimaryButton.vue';

const props = defineProps({
    classGroups:   { type: Array, required: true },
    studyPrograms: { type: Array, required: true },
});

const page = usePage();
const term = computed(() => (page.props.terms ?? []).find(t => t.id === page.props.activeTermId));

const form = useForm({
    name: '',
    study_program_id: props.studyPrograms.length === 1 ? props.studyPrograms[0].id : null,
});
const editing = ref(null);
const rename = useForm({ name: '' });

const create = () => form
    .transform(data => ({ ...data, academic_term_id: page.props.activeTermId }))
    .post(route('classes.store'), { preserveScroll: true, onSuccess: () => form.reset('name') });

const edit = (classGroup) => {
    editing.value = classGroup.id;
    rename.clearErrors();
    rename.name = classGroup.name;
};

const save = () => rename.patch(route('classes.update', editing.value), {
    preserveScroll: true,
    onSuccess: () => { editing.value = null; },
});

const remove = (classGroup) => {
    if (confirm(`Delete class ${classGroup.name}?`)) {
        router.delete(route('classes.destroy', classGroup.id), { preserveScroll: true });
    }
};
</script>

<template>
    <Head title="Classes" />
    <AuthenticatedLayout>
        <template #header>
            <h2 class="text-xl font-semibold text-gray-800">Classes <span v-if="term" class="text-gray-500">· {{ term.label }}</span></h2>
        </template>

        <div class="py-8 max-w-4xl mx-auto px-4 sm:px-6 lg:px-8 space-y-6">
            <div v-if="$page.props.flash?.success"
                class="rounded-lg border border-green-200 bg-green-50 px-4 py-3 text-sm text-green-700">
                {{ $page.props.flash.success }}
            </div>
            <InputError :message="$page.props.errors.class" />

            <form class="bg-white rounded-xl shadow p-6 space-y-4" @submit.prevent="create">
                <h3 class="text-base font-semibold text-gray-800">Add a class</h3>
                <p class="text-sm text-gray-500">The class belongs to the term selected in the header. Spaces and letter case are ignored.</p>
                <div class="flex flex-wrap items-end gap-3">
                    <div>
                        <label for="name" class="block text-sm font-medium text-gray-700">Name</label>
                        <input id="name" v-model="form.name" type="text" required maxlength="20" placeholder="3B-TI"
                            class="mt-1 w-40 rounded-md border-gray-300 text-sm" />
                    </div>
                    <div>
                        <label for="program" class="block text-sm font-medium text-gray-700">Study program</label>
                        <select id="program" v-model="form.study_program_id" required class="mt-1 rounded-md border-gray-300 text-sm">
                            <option :value="null" disabled>Select</option>
                            <option v-for="program in studyPrograms" :key="program.id" :value="program.id">{{ program.name }}</option>
                        </select>
                    </div>
                    <PrimaryButton :disabled="form.processing || !$page.props.activeTermId">Add class</PrimaryButton>
                </div>
                <InputError :message="form.errors.name" />
                <InputError :message="form.errors.study_program_id" />
                <InputError :message="form.errors.academic_term_id" />
            </form>

            <div class="bg-white rounded-xl shadow overflow-x-auto">
                <table class="min-w-full divide-y divide-gray-200 text-sm">
                    <thead class="bg-gray-50 text-left text-xs font-medium uppercase text-gray-500">
                        <tr>
                            <th class="px-4 py-3">Class</th>
                            <th class="px-4 py-3">Study program</th>
                            <th class="px-4 py-3">Enrollments</th>
                            <th class="px-4 py-3">Teams</th>
                            <th class="px-4 py-3"><span class="sr-only">Actions</span></th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100">
                        <tr v-for="classGroup in classGroups" :key="classGroup.id">
                            <td class="px-4 py-3 font-medium text-gray-800">
                                <form v-if="editing === classGroup.id" class="flex items-center gap-2" @submit.prevent="save">
                                    <input v-model="rename.name" :aria-label="`New name of ${classGroup.name}`" required maxlength="20"
                                        class="w-32 rounded-md border-gray-300 text-sm" />
                                    <button type="submit" :disabled="rename.processing" class="text-indigo-600 hover:underline">Save</button>
                                    <button type="button" class="text-gray-500 hover:underline" @click="editing = null">Cancel</button>
                                </form>
                                <span v-else>{{ classGroup.name }}</span>
                                <InputError v-if="editing === classGroup.id" :message="rename.errors.name" />
                            </td>
                            <td class="px-4 py-3 text-gray-600">{{ classGroup.study_program?.name }}</td>
                            <td class="px-4 py-3 text-gray-600">{{ classGroup.enrollments_count }}</td>
                            <td class="px-4 py-3 text-gray-600">{{ classGroup.teams_count }}</td>
                            <td class="px-4 py-3 text-right space-x-3">
                                <button type="button" class="text-indigo-600 hover:underline" @click="edit(classGroup)">Rename</button>
                                <button type="button" class="text-red-600 hover:underline" @click="remove(classGroup)">Delete</button>
                            </td>
                        </tr>
                        <tr v-if="!classGroups.length">
                            <td colspan="5" class="px-4 py-6 text-center text-gray-500">No classes in this term yet.</td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>
    </AuthenticatedLayout>
</template>
