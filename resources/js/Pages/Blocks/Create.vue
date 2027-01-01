<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head, useForm } from '@inertiajs/vue3';
import { ref, computed } from 'vue';

const props = defineProps({
    studyPrograms: Array,
    academicTerms: Array,
    scheduleTemplates: Array,
    lecturers: Array,
    courses: Array,
});

const form = useForm({
    study_program_id: '',
    academic_term_id: '',
    schedule_template_id: '',
    coordinator_id: '',
    name: '',
    description: '',
    max_teams_per_project: 3,
    course_ids: [],
    lecturer_assignments: [],
});

const step = ref(1);

const filteredCourses = computed(() =>
    form.study_program_id
        ? props.courses.filter(c => String(c.study_program_id) === String(form.study_program_id))
        : props.courses
);

function toggleCourse(courseId) {
    const id = String(courseId);
    if (form.course_ids.includes(id)) {
        form.course_ids = form.course_ids.filter(c => c !== id);
        form.lecturer_assignments = form.lecturer_assignments.filter(a => String(a.course_id) !== id);
    } else {
        form.course_ids.push(id);
    }
}

function addLecturerAssignment() {
    form.lecturer_assignments.push({ user_id: '', course_id: '', is_coordinator: false });
}

function removeLecturerAssignment(index) {
    form.lecturer_assignments.splice(index, 1);
}

const selectedTemplate = computed(() =>
    props.scheduleTemplates.find(t => String(t.id) === String(form.schedule_template_id))
);

function submit() {
    form.post(route('blocks.store'));
}
</script>

<template>
    <Head title="Create PBL Block" />

    <AuthenticatedLayout>
        <template #header>
            <h2 class="text-xl font-semibold leading-tight text-text">Create PBL Block</h2>
        </template>

        <div class="py-12">
            <div class="mx-auto max-w-3xl sm:px-6 lg:px-8">
                <!-- Step indicator -->
                <div class="mb-6 flex space-x-2">
                    <div v-for="n in 3" :key="n"
                        class="flex h-8 w-8 items-center justify-center rounded-full text-sm font-medium"
                        :class="step === n ? 'bg-accent text-accent-contrast' : step > n ? 'bg-success text-accent-contrast' : 'bg-surface-sunken text-muted'"
                    >
                        {{ n }}
                    </div>
                    <div class="ml-2 flex items-center text-sm text-muted">
                        {{ step === 1 ? 'Basic Info' : step === 2 ? 'Courses & Lecturers' : 'Review & Submit' }}
                    </div>
                </div>

                <div class="overflow-hidden bg-surface shadow-sm sm:rounded-lg">
                    <div class="p-6">
                        <!-- Step 1: Basic Info -->
                        <div v-if="step === 1" class="space-y-4">
                            <div>
                                <label class="block text-sm font-medium text-text">Block Name</label>
                                <input v-model="form.name" type="text" class="mt-1 block w-full rounded-md border-border-strong shadow-sm focus:border-accent focus:ring-focus" />
                                <p v-if="form.errors.name" class="mt-1 text-sm text-danger-text">{{ form.errors.name }}</p>
                            </div>
                            <div>
                                <label class="block text-sm font-medium text-text">Study Program</label>
                                <select v-model="form.study_program_id" class="mt-1 block w-full rounded-md border-border-strong shadow-sm focus:border-accent focus:ring-focus">
                                    <option value="">-- Select --</option>
                                    <option v-for="sp in studyPrograms" :key="sp.id" :value="String(sp.id)">{{ sp.name }}</option>
                                </select>
                                <p v-if="form.errors.study_program_id" class="mt-1 text-sm text-danger-text">{{ form.errors.study_program_id }}</p>
                            </div>
                            <div>
                                <label class="block text-sm font-medium text-text">Academic Term</label>
                                <select v-model="form.academic_term_id" class="mt-1 block w-full rounded-md border-border-strong shadow-sm focus:border-accent focus:ring-focus">
                                    <option value="">-- Select --</option>
                                    <option v-for="term in academicTerms" :key="term.id" :value="String(term.id)">{{ term.name }}</option>
                                </select>
                            </div>
                            <div>
                                <label class="block text-sm font-medium text-text">Schedule Template</label>
                                <select v-model="form.schedule_template_id" class="mt-1 block w-full rounded-md border-border-strong shadow-sm focus:border-accent focus:ring-focus">
                                    <option value="">-- Select --</option>
                                    <option v-for="tpl in scheduleTemplates" :key="tpl.id" :value="String(tpl.id)">{{ tpl.name }}</option>
                                </select>
                            </div>
                            <div v-if="selectedTemplate" class="rounded bg-surface-sunken p-3 text-sm">
                                <p class="font-medium">Milestones preview:</p>
                                <ul class="mt-1 list-inside list-disc space-y-1 text-muted">
                                    <li v-for="m in selectedTemplate.milestones" :key="m.id">
                                        {{ m.label }} — Week {{ m.week_offset }} ({{ m.weight }}%)
                                    </li>
                                </ul>
                            </div>
                            <div>
                                <label class="block text-sm font-medium text-text">Max Teams per Project</label>
                                <input v-model.number="form.max_teams_per_project" type="number" min="1" max="10" class="mt-1 block w-24 rounded-md border-border-strong shadow-sm" />
                            </div>
                            <div>
                                <label class="block text-sm font-medium text-text">Description (optional)</label>
                                <textarea v-model="form.description" rows="3" class="mt-1 block w-full rounded-md border-border-strong shadow-sm"></textarea>
                            </div>
                            <div class="flex justify-end">
                                <button @click="step = 2" type="button" :disabled="!form.name || !form.study_program_id || !form.academic_term_id || !form.schedule_template_id"
                                    class="rounded-md bg-accent px-4 py-2 text-sm font-medium text-accent-contrast hover:bg-accent-hover disabled:opacity-50">
                                    Next →
                                </button>
                            </div>
                        </div>

                        <!-- Step 2: Courses & Lecturers -->
                        <div v-if="step === 2" class="space-y-6">
                            <div>
                                <p class="mb-2 text-sm font-medium text-text">Select Bundled Courses</p>
                                <div class="space-y-2">
                                    <label v-for="course in filteredCourses" :key="course.id" class="flex items-center gap-3 rounded border p-2 hover:bg-surface-sunken">
                                        <input type="checkbox" :value="String(course.id)" :checked="form.course_ids.includes(String(course.id))" @change="toggleCourse(course.id)" />
                                        <span class="text-sm">{{ course.code }} – {{ course.name }}</span>
                                    </label>
                                </div>
                                <p v-if="form.errors.course_ids" class="mt-1 text-sm text-danger-text">{{ form.errors.course_ids }}</p>
                            </div>

                            <div>
                                <div class="mb-2 flex items-center justify-between">
                                    <p class="text-sm font-medium text-text">Lecturer Assignments</p>
                                    <button @click="addLecturerAssignment" type="button" class="text-sm text-accent hover:text-accent-hover">+ Add</button>
                                </div>
                                <div v-for="(assignment, idx) in form.lecturer_assignments" :key="idx" class="mb-2 flex gap-2 rounded border p-2">
                                    <select v-model="assignment.user_id" class="flex-1 rounded-md border-border-strong text-sm">
                                        <option value="">-- Lecturer --</option>
                                        <option v-for="lec in lecturers" :key="lec.id" :value="String(lec.id)">{{ lec.name }}</option>
                                    </select>
                                    <select v-model="assignment.course_id" class="flex-1 rounded-md border-border-strong text-sm">
                                        <option value="">-- Course --</option>
                                        <option v-for="course in filteredCourses.filter(c => form.course_ids.includes(String(c.id)))" :key="course.id" :value="String(course.id)">
                                            {{ course.code }}
                                        </option>
                                    </select>
                                    <label class="flex items-center gap-1 text-xs text-muted">
                                        <input type="checkbox" v-model="assignment.is_coordinator" /> Coord
                                    </label>
                                    <button @click="removeLecturerAssignment(idx)" type="button" class="text-danger-text hover:text-danger-text">✕</button>
                                </div>
                            </div>

                            <div class="flex justify-between">
                                <button @click="step = 1" type="button" class="rounded-md border px-4 py-2 text-sm">← Back</button>
                                <button @click="step = 3" type="button" :disabled="form.course_ids.length === 0"
                                    class="rounded-md bg-accent px-4 py-2 text-sm font-medium text-accent-contrast hover:bg-accent-hover disabled:opacity-50">
                                    Next →
                                </button>
                            </div>
                        </div>

                        <!-- Step 3: Review -->
                        <div v-if="step === 3" class="space-y-4">
                            <h3 class="text-lg font-medium">Review & Submit</h3>
                            <dl class="grid grid-cols-2 gap-4 text-sm">
                                <div><dt class="font-medium text-muted">Block Name</dt><dd>{{ form.name }}</dd></div>
                                <div><dt class="font-medium text-muted">Max Teams/Project</dt><dd>{{ form.max_teams_per_project }}</dd></div>
                                <div><dt class="font-medium text-muted">Courses</dt><dd>{{ form.course_ids.length }} selected</dd></div>
                                <div><dt class="font-medium text-muted">Lecturers</dt><dd>{{ form.lecturer_assignments.length }} assigned</dd></div>
                            </dl>
                            <p class="text-sm text-muted">Milestones will be auto-generated from the selected template.</p>
                            <div v-if="form.errors.general" class="rounded bg-danger-subtle p-3 text-sm text-danger-text">{{ form.errors.general }}</div>
                            <div class="flex justify-between">
                                <button @click="step = 2" type="button" class="rounded-md border px-4 py-2 text-sm">← Back</button>
                                <button @click="submit" type="button" :disabled="form.processing"
                                    class="rounded-md bg-success px-6 py-2 text-sm font-medium text-accent-contrast hover:bg-success/90 disabled:opacity-50">
                                    {{ form.processing ? 'Creating...' : 'Create Block' }}
                                </button>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </AuthenticatedLayout>
</template>
