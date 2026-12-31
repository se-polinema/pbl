<script setup>
import { paginationLabel } from '@/lib/paginationLabel';
import { ref } from 'vue';
import { Head, Link, useForm } from '@inertiajs/vue3';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import InputError from '@/Components/InputError.vue';
import PrimaryButton from '@/Components/PrimaryButton.vue';
import RejectedRows from '@/Components/RejectedRows.vue';

const props = defineProps({
    staff:         { type: Object, required: true },
    studyPrograms: { type: Array, required: true },
    departments:   { type: Array, required: true },
    roleOptions:   { type: Array, required: true },
    domain:        { type: String, required: true },
});

const blank = { name: '', email: '', roles: [], study_program_id: null, department_id: null };

const form = useForm({ ...blank });
const editing = ref(null);
const upload = useForm({ file: null });

const needsProgram = () => form.roles.some(r => ['program_coordinator', 'kaprodi'].includes(r));
const needsDepartment = () => form.roles.includes('kajur');
const label = (role) => role.replace('_', ' ');
const codeOf = (list, id) => list.find(item => item.id === id)?.code;

const edit = (account) => {
    editing.value = account;
    form.clearErrors();
    Object.assign(form, {
        name: account.name,
        email: account.email,
        roles: [...account.roles],
        study_program_id: account.study_program_id,
        department_id: account.department_id,
    });
};

const cancel = () => {
    editing.value = null;
    form.clearErrors();
    Object.assign(form, { ...blank, roles: [] });
};

const save = () => {
    const options = { preserveScroll: true, onSuccess: cancel };

    if (editing.value) {
        form.patch(route('admin.staff.update', editing.value.id), options);
    } else {
        form.post(route('admin.staff.store'), options);
    }
};

const importFile = () => upload.post(route('admin.staff.import'), { forceFormData: true, preserveScroll: true });
</script>

<template>
    <Head title="Staff accounts" />
    <AuthenticatedLayout>
        <template #header>
            <h2 class="text-xl font-semibold text-gray-800">Staff accounts</h2>
        </template>

        <div class="py-8 max-w-5xl mx-auto px-4 sm:px-6 lg:px-8 space-y-6">
            <div v-if="$page.props.flash?.success"
                class="rounded-lg border border-green-200 bg-green-50 px-4 py-3 text-sm text-green-700">
                {{ $page.props.flash.success }}
            </div>
            <RejectedRows :rows="$page.props.flash?.rejected" />

            <form class="bg-white rounded-xl shadow p-6 space-y-4" @submit.prevent="save">
                <h3 class="text-base font-semibold text-gray-800">
                    {{ editing ? `Edit ${editing.name}` : 'Add a staff account' }}
                </h3>
                <p class="text-sm text-gray-500">
                    No password is set. The account is linked at the first Google sign-in with this @{{ domain }} address.
                </p>

                <div class="grid gap-4 sm:grid-cols-2">
                    <div>
                        <label for="name" class="block text-sm font-medium text-gray-700">Name</label>
                        <input id="name" v-model="form.name" type="text" required class="mt-1 w-full rounded-md border-gray-300 text-sm" />
                        <InputError class="mt-1" :message="form.errors.name" />
                    </div>
                    <div>
                        <label for="email" class="block text-sm font-medium text-gray-700">Email</label>
                        <input id="email" v-model="form.email" type="email" required :readonly="editing?.linked"
                            class="mt-1 w-full rounded-md border-gray-300 text-sm" :class="{ 'bg-gray-100': editing?.linked }" />
                        <InputError class="mt-1" :message="form.errors.email" />
                    </div>
                </div>

                <fieldset>
                    <legend class="text-sm font-medium text-gray-700">Roles</legend>
                    <div class="mt-1 flex flex-wrap gap-4">
                        <label v-for="role in roleOptions" :key="role" class="flex items-center gap-2 text-sm capitalize text-gray-700">
                            <input v-model="form.roles" type="checkbox" :value="role" class="rounded border-gray-300 text-indigo-600" />
                            {{ label(role) }}
                        </label>
                    </div>
                    <InputError class="mt-1" :message="form.errors.roles" />
                </fieldset>

                <div class="grid gap-4 sm:grid-cols-2">
                    <div v-if="needsProgram()">
                        <label for="program" class="block text-sm font-medium text-gray-700">Study program</label>
                        <select id="program" v-model="form.study_program_id" class="mt-1 w-full rounded-md border-gray-300 text-sm">
                            <option :value="null">Select</option>
                            <option v-for="program in studyPrograms" :key="program.id" :value="program.id">{{ program.name }}</option>
                        </select>
                        <InputError class="mt-1" :message="form.errors.study_program_id" />
                    </div>
                    <div v-if="needsDepartment()">
                        <label for="department" class="block text-sm font-medium text-gray-700">Department</label>
                        <select id="department" v-model="form.department_id" class="mt-1 w-full rounded-md border-gray-300 text-sm">
                            <option :value="null">Select</option>
                            <option v-for="department in departments" :key="department.id" :value="department.id">{{ department.name }}</option>
                        </select>
                        <InputError class="mt-1" :message="form.errors.department_id" />
                    </div>
                </div>

                <div class="flex justify-end gap-2">
                    <button v-if="editing" type="button" class="rounded-md border border-gray-300 px-4 py-2 text-sm text-gray-600" @click="cancel">Cancel</button>
                    <PrimaryButton :disabled="form.processing">{{ editing ? 'Save' : 'Add account' }}</PrimaryButton>
                </div>
            </form>

            <form class="bg-white rounded-xl shadow p-6 space-y-3" @submit.prevent="importFile">
                <h3 class="text-base font-semibold text-gray-800">Import from a spreadsheet</h3>
                <p class="text-sm text-gray-500">
                    Columns: <code>name</code>, <code>email</code>, <code>roles</code> (comma separated),
                    <code>study_program</code> and <code>department</code> (codes). Existing addresses are skipped.
                </p>
                <input type="file" accept=".csv,.xlsx,.xls" class="block text-sm" @change="upload.file = $event.target.files[0]" />
                <InputError :message="upload.errors.file" />
                <PrimaryButton :disabled="upload.processing || !upload.file">Import</PrimaryButton>
            </form>

            <div class="bg-white rounded-xl shadow overflow-x-auto">
                <table class="min-w-full divide-y divide-gray-200 text-sm">
                    <thead class="bg-gray-50 text-left text-xs font-medium uppercase text-gray-500">
                        <tr>
                            <th class="px-4 py-3">Name</th>
                            <th class="px-4 py-3">Email</th>
                            <th class="px-4 py-3">Roles</th>
                            <th class="px-4 py-3">Scope</th>
                            <th class="px-4 py-3">Google</th>
                            <th class="px-4 py-3"><span class="sr-only">Actions</span></th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100">
                        <tr v-for="account in staff.data" :key="account.id">
                            <td class="px-4 py-3 font-medium text-gray-800">{{ account.name }}</td>
                            <td class="px-4 py-3 text-gray-600">{{ account.email }}</td>
                            <td class="px-4 py-3 capitalize text-gray-600">{{ account.roles.map(label).join(', ') }}</td>
                            <td class="px-4 py-3 text-gray-600">
                                {{ codeOf(studyPrograms, account.study_program_id) ?? codeOf(departments, account.department_id) ?? '—' }}
                            </td>
                            <td class="px-4 py-3 text-gray-600">{{ account.linked ? 'Linked' : 'Not yet' }}</td>
                            <td class="px-4 py-3 text-right">
                                <button v-if="account.can.update" type="button" class="text-indigo-600 hover:underline" @click="edit(account)">Edit</button>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>

            <div v-if="staff.links?.length > 3" class="flex flex-wrap gap-1">
                <Link v-for="link in staff.links" :key="link.label" :href="link.url || '#'"
                    class="rounded border px-3 py-1 text-sm"
                    :class="link.active ? 'bg-indigo-600 text-white border-indigo-600' : 'text-gray-600 hover:bg-gray-50'">{{ paginationLabel(link.label) }}</Link>
            </div>
        </div>
    </AuthenticatedLayout>
</template>
