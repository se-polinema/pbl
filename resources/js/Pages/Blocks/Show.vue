<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Alert, Button, Field, Select } from '@/Components/ui';
import LecturerClasses from '@/Components/Blocks/LecturerClasses.vue';
import { Head, Link, router, useForm, usePage } from '@inertiajs/vue3';
import { computed, ref } from 'vue';

const props = defineProps({
    block: Object,
    candidates: { type: Array, default: () => [] },
    classGroups: { type: Array, default: () => [] },
    can: Object,
});

const showEnrollForm = ref(false);
const enrollForm = useForm({
    student_ids: [],
    class_group_id: null,
});

const page = usePage();
const wholeClass = useForm({ class_group_id: undefined });
const wholeClassOptions = computed(() => props.classGroups.map((c) => ({ value: c.id, label: `${c.name} (${c.members_count} on its list)` })));
const enrollClass = () => wholeClass.post(route('blocks.enroll-class', props.block.id), { preserveScroll: true, onSuccess: () => wholeClass.reset() });

const moveError = ref(null);
function moveClass(enrollment, event) {
    moveError.value = null;
    router.patch(route('blocks.enrollments.class', [props.block.id, enrollment.id]), { class_group_id: event.target.value }, {
        preserveScroll: true,
        onError: (errors) => {
            moveError.value = errors.class_group_id;
            event.target.value = enrollment.class_group_id;
        },
    });
}

const search = ref('');
const matches = computed(() => {
    const term = search.value.trim().toLowerCase();

    return term
        ? props.candidates.filter((s) => `${s.name ?? ''} ${s.nim ?? ''}`.toLowerCase().includes(term))
        : props.candidates;
});

function submitEnroll(blockId) {
    enrollForm.post(route('blocks.enroll', blockId), {
        onSuccess: () => {
            showEnrollForm.value = false;
            enrollForm.reset();
            search.value = '';
        },
    });
}
</script>

<template>
    <Head :title="block.name" />

    <AuthenticatedLayout>
        <template #header>
            <div class="flex items-center gap-4">
                <Link :href="route('blocks.index')" class="text-sm text-muted hover:text-text">← Blocks</Link>
                <h2 class="text-xl font-semibold leading-tight text-text">{{ block.name }}</h2>
                <span class="rounded-full bg-info-subtle px-2 py-0.5 text-xs font-medium text-info-text">{{ block.status }}</span>
            </div>
        </template>

        <div class="py-12">
            <div class="mx-auto max-w-7xl space-y-6 sm:px-6 lg:px-8">

                <!-- Block Details -->
                <div class="overflow-hidden bg-surface shadow-sm sm:rounded-lg">
                    <div class="p-6">
                        <dl class="grid grid-cols-2 gap-4 text-sm md:grid-cols-4">
                            <div><dt class="font-medium text-muted">Program</dt><dd>{{ block.study_program?.name }}</dd></div>
                            <div><dt class="font-medium text-muted">Term</dt><dd>{{ block.academic_term?.name }}</dd></div>
                            <div><dt class="font-medium text-muted">Coordinator</dt><dd>{{ block.coordinator?.name ?? '—' }}</dd></div>
                            <div><dt class="font-medium text-muted">Max Teams/Project</dt><dd>{{ block.max_teams_per_project }}</dd></div>
                        </dl>
                        <p v-if="block.description" class="mt-4 text-sm text-muted">{{ block.description }}</p>
                    </div>
                </div>

                <!-- Milestones -->
                <div class="overflow-hidden bg-surface shadow-sm sm:rounded-lg">
                    <div class="border-b px-6 py-4">
                        <h3 class="font-medium">Milestones</h3>
                    </div>
                    <div class="p-6">
                        <table class="min-w-full text-sm">
                            <thead>
                                <tr class="text-left text-xs font-medium uppercase text-muted">
                                    <th class="pb-2 pr-4">Label</th>
                                    <th class="pb-2 pr-4">Due Date</th>
                                    <th class="pb-2 pr-4">Week</th>
                                    <th class="pb-2 pr-4">Weight</th>
                                    <th class="pb-2 pr-4">Status</th>
                                    <th class="pb-2">Flags</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-border">
                                <tr v-for="m in block.milestones" :key="m.id">
                                    <td class="py-2 pr-4 font-medium">{{ m.label }}</td>
                                    <td class="py-2 pr-4 text-muted">{{ m.due_date }}</td>
                                    <td class="py-2 pr-4 text-muted">{{ m.week_offset }}</td>
                                    <td class="py-2 pr-4 text-muted">{{ m.weight }}%</td>
                                    <td class="py-2 pr-4">
                                        <span class="rounded-full px-2 text-xs"
                                            :class="m.status === 'open' ? 'bg-success-subtle text-success-text' : m.status === 'closed' ? 'bg-surface-sunken text-muted' : 'bg-warning-subtle text-warning-text'">
                                            {{ m.status }}
                                        </span>
                                    </td>
                                    <td class="py-2 space-x-1">
                                        <span v-if="m.is_gate" class="rounded bg-danger-subtle px-1 text-xs text-danger-text">gate</span>
                                        <span v-if="m.is_proposal" class="rounded bg-info-subtle px-1 text-xs text-info-text">proposal</span>
                                        <span v-if="m.is_defense" class="rounded bg-warning-subtle px-1 text-xs text-warning-text">defense</span>
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>

                <!-- Bundled Courses & Lecturers -->
                <div class="grid gap-6 md:grid-cols-2">
                    <div class="overflow-hidden bg-surface shadow-sm sm:rounded-lg">
                        <div class="border-b px-6 py-4">
                            <h3 class="font-medium">Bundled Courses</h3>
                        </div>
                        <ul class="divide-y">
                            <li v-for="bc in block.block_courses" :key="bc.id" class="px-6 py-3 text-sm">
                                {{ bc.course?.code }} – {{ bc.course?.name }}
                            </li>
                        </ul>
                    </div>

                    <div class="rounded-md border border-border bg-surface text-text">
                        <div class="border-b px-6 py-4">
                            <h3 class="font-medium">Lecturers</h3>
                        </div>
                        <ul class="divide-y">
                            <li v-for="bl in block.block_lecturers" :key="bl.id" class="px-6 py-3 text-sm">
                                {{ bl.user?.name }}
                                <span class="ml-2 text-muted">{{ bl.course?.code }}</span>
                                <span v-if="bl.is_coordinator" class="ml-2 rounded bg-accent-subtle px-1 text-xs text-accent">coord</span>
                                <LecturerClasses :block-id="block.id" :assignment="bl" :class-groups="classGroups" :editable="can.assignClasses" />
                            </li>
                        </ul>
                    </div>
                </div>

                <p v-if="can.logbookWeeks">
                    <Link :href="route('logbook-weeks.show', block.id)" class="focus-ring inline-flex items-center rounded text-sm font-semibold text-accent underline-offset-2 hover:underline touch:min-h-11">
                        Logbook weeks: holidays, reopening and unanswered revision requests
                    </Link>
                </p>

                <!-- Projects -->
                <div class="overflow-hidden bg-surface shadow-sm sm:rounded-lg">
                    <div class="flex items-center justify-between border-b px-6 py-4">
                        <h3 class="font-medium">Projects</h3>
                        <Link v-if="can.propose" :href="route('projects.create', { block_id: block.id })" class="text-sm text-accent hover:text-accent-hover">
                            + Propose Project
                        </Link>
                    </div>
                    <div class="p-6">
                        <p v-if="!block.projects?.length" class="text-sm text-muted">No projects yet.</p>
                        <ul v-else class="divide-y">
                            <li v-for="project in block.projects" :key="project.id" class="flex items-center justify-between py-3">
                                <div>
                                    <p class="text-sm font-medium">{{ project.title }}</p>
                                    <p class="text-xs text-muted">{{ project.status }} · {{ project.type }} · {{ project.sharing_mode }}</p>
                                </div>
                                <Link :href="route('projects.show', project.id)" class="text-sm text-accent hover:text-accent-hover">View</Link>
                            </li>
                        </ul>
                    </div>
                </div>

                <!-- Enrollments -->
                <div v-if="can.viewEnrollments" class="overflow-hidden bg-surface shadow-sm sm:rounded-lg">
                    <div class="flex items-center justify-between border-b px-6 py-4">
                        <h3 class="font-medium">Enrolled Students ({{ block.enrollments?.length ?? 0 }})</h3>
                        <div class="flex items-center gap-4">
                            <Link v-if="can.import" :href="route('students.import', block.id)" class="focus-ring inline-flex items-center rounded text-sm font-semibold text-accent underline-offset-2 hover:underline touch:min-h-11">
                                Import students
                            </Link>
                            <button v-if="can.enroll" @click="showEnrollForm = !showEnrollForm" class="text-sm text-accent hover:text-accent-hover">
                            + Enroll
                        </button>
                        </div>
                    </div>
                    <div v-if="showEnrollForm" class="border-b p-6">
                        <p class="mb-2 text-sm text-muted">Pick the students and their class. For a whole class at once, use the import.</p>
                        <input v-model="search" type="search" aria-label="Search students" placeholder="Search name or NIM"
                            class="mb-2 w-full rounded-md border-border-strong text-sm" />
                        <ul class="mb-3 max-h-56 overflow-y-auto rounded-md border border-border">
                            <li v-for="student in matches" :key="student.id">
                                <label class="flex cursor-pointer items-center gap-2 px-3 py-1.5 text-sm hover:bg-surface-sunken">
                                    <input v-model="enrollForm.student_ids" type="checkbox" :value="student.id" class="rounded border-border-strong text-accent" />
                                    <span class="flex-1">{{ student.name ?? '(no name yet)' }}</span>
                                    <span class="text-xs text-muted">{{ student.nim }}</span>
                                </label>
                            </li>
                            <li v-if="!matches.length" class="px-3 py-2 text-sm text-muted">
                                {{ candidates.length ? 'No student matches.' : 'Every student of this program is already enrolled.' }}
                            </li>
                        </ul>
                        <div class="flex gap-3">
                            <select v-model="enrollForm.class_group_id" aria-label="Class" class="w-40 rounded-md border-border-strong text-sm">
                                <option :value="null" disabled>Class</option>
                                <option v-for="classGroup in classGroups" :key="classGroup.id" :value="classGroup.id">{{ classGroup.name }}</option>
                            </select>
                            <button @click="submitEnroll(block.id)" :disabled="enrollForm.processing || !enrollForm.student_ids.length || !enrollForm.class_group_id"
                                class="rounded-md bg-accent px-4 py-2 text-sm text-accent-contrast hover:bg-accent-hover disabled:opacity-50">
                                Enroll {{ enrollForm.student_ids.length || '' }}
                            </button>
                        </div>
                        <p v-for="(message, field) in enrollForm.errors" :key="field" class="mt-2 text-xs text-danger-text">{{ message }}</p>
                        <p v-if="!classGroups.length" class="mt-2 text-xs text-muted">This program and term have no class yet. Import students to create one, or ask the program coordinator.</p>
                    </div>
                    <div v-if="can.enroll && classGroups.length" class="border-b px-6 py-4">
                        <Alert v-if="page.props.flash?.success" :key="page.props.flash.success" tone="success" class="mb-2">{{ page.props.flash.success }}</Alert>
                        <Alert v-if="page.props.errors.enroll" tone="warning" class="mb-2">{{ page.props.errors.enroll }}</Alert>
                        <form class="flex flex-wrap items-end gap-2" @submit.prevent="enrollClass">
                            <Field label="Enroll a whole class" class="min-w-56" :error="wholeClass.errors.class_group_id">
                                <Select v-model="wholeClass.class_group_id" :options="wholeClassOptions" placeholder="Choose a class" />
                            </Field>
                            <Button type="submit" :loading="wholeClass.processing" :disabled="!wholeClass.class_group_id">Enroll class</Button>
                        </form>
                    </div>
                    <p v-if="moveError" role="alert" class="border-b px-6 py-2 text-sm text-danger-text">{{ moveError }}</p>
                    <ul class="divide-y">
                        <li v-for="e in block.enrollments" :key="e.id" class="flex items-center justify-between px-6 py-3 text-sm">
                            <span>{{ e.user?.name }}</span>
                            <select v-if="can.enroll" :value="e.class_group_id" @change="moveClass(e, $event)"
                                :aria-label="`Class of ${e.user?.name}`" class="w-32 rounded-md border-border-strong py-1 text-sm">
                                <option v-for="classGroup in classGroups" :key="classGroup.id" :value="classGroup.id">{{ classGroup.name }}</option>
                            </select>
                            <span v-else class="text-muted">{{ e.class_group?.name }}</span>
                        </li>
                    </ul>
                </div>
            </div>
        </div>
    </AuthenticatedLayout>
</template>
