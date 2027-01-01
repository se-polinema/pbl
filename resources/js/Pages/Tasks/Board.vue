<template>
  <TeamHubLayout :hub="hub">
  <div class="rounded-md p-4 text-text">
    <!-- Header -->
    <div class="mb-6 flex items-center justify-between">
      <div>
        <p v-if="milestone" class="text-sm text-muted mt-1">
          {{ milestone.label }} — Tenggat: {{ formatDate(milestone.due_date) }}
          <span v-if="milestone.is_gate" class="ml-2 inline-flex items-center px-2 py-0.5 rounded text-xs font-medium bg-warning-subtle text-warning-text">Gate</span>
        </p>
      </div>
    </div>

    <!-- Gate Status Panel -->
    <div v-if="milestone?.is_gate && gateStatus" class="mb-6 rounded-lg bg-surface p-4 shadow">
      <h2 class="font-semibold text-text mb-2">Status Gate Milestone</h2>
      <div class="flex items-center gap-4">
        <span :class="gateStatusClass(gateStatus.status)" class="inline-flex items-center px-3 py-1 rounded-full text-sm font-medium">
          {{ gateStatusLabel(gateStatus.status) }}
        </span>
        <span v-if="gateStatus.approved_by" class="text-sm text-muted">
          oleh {{ gateStatus.approved_by.name }}
        </span>
        <p v-if="gateStatus.notes" class="text-sm text-muted italic">{{ gateStatus.notes }}</p>
      </div>
    </div>

    <!-- Checklist Panel -->
    <div v-if="checklistProgress && checklistProgress.total > 0" class="mb-6 rounded-lg bg-surface p-4 shadow">
      <div class="flex items-center justify-between mb-2">
        <h2 class="font-semibold text-text">Checklist Deliverable</h2>
        <span class="text-sm text-muted">{{ checklistProgress.completed }}/{{ checklistProgress.total }}</span>
      </div>
      <div class="w-full bg-surface-sunken rounded-full h-2">
        <div class="bg-accent h-2 rounded-full transition-all" :style="{ width: checklistProgress.percent + '%' }"></div>
      </div>
    </div>

    <!-- Kanban Columns -->
    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-4">
      <div v-for="col in columns" :key="col.key" class="bg-surface-sunken rounded-lg p-3">
        <h3 class="font-semibold text-text mb-3 flex items-center justify-between">
          {{ col.label }}
          <span class="text-xs bg-border text-muted px-2 py-0.5 rounded-full">
            {{ (tasks[col.key] || []).length }}
          </span>
        </h3>

        <!-- Task Cards -->
        <div class="space-y-2">
          <div
            v-for="task in (tasks[col.key] || [])"
            :key="task.id"
            class="bg-surface rounded-lg p-3 shadow-sm border border-border"
          >
            <p class="text-sm font-medium text-text mb-1">{{ task.title }}</p>
            <div class="flex items-center gap-2 flex-wrap">
              <span :class="priorityClass(task.priority)" class="text-xs px-1.5 py-0.5 rounded font-medium">
                {{ task.priority }}
              </span>
              <span v-if="task.assigned_to" class="text-xs text-muted">
                {{ task.assigned_to.name }}
              </span>
              <span v-if="task.due_date" class="text-xs text-muted">{{ formatDate(task.due_date) }}</span>
            </div>
            <!-- Move Buttons -->
            <div v-if="can.manage" class="flex gap-1 mt-2">
              <button
                v-if="col.key !== 'todo'"
                @click="moveTask(task, prevColumn(col.key))"
                class="text-xs px-2 py-0.5 bg-surface-sunken hover:bg-border rounded"
              >&larr;</button>
              <button
                v-if="col.key !== 'done'"
                @click="moveTask(task, nextColumn(col.key))"
                class="text-xs px-2 py-0.5 bg-accent-subtle hover:bg-accent-subtle text-accent rounded"
              >&rarr;</button>
            </div>
          </div>
        </div>

        <!-- Add Task Form -->
        <div v-if="can.manage" class="mt-3">
          <div v-if="addingTo === col.key" class="bg-surface rounded-lg p-2 shadow-sm">
            <input
              v-model="newTask.title"
              type="text"
              placeholder="Judul task..."
              class="w-full text-sm border border-border rounded px-2 py-1 mb-1 focus:outline-none focus:ring-1 focus:ring-focus"
            />
            <select v-model="newTask.priority" class="w-full text-xs border border-border rounded px-2 py-1 mb-2">
              <option value="low">Low</option>
              <option value="medium">Medium</option>
              <option value="high">High</option>
            </select>
            <div class="flex gap-1">
              <button @click="submitTask(col.key)" class="flex-1 text-xs bg-accent text-accent-contrast rounded py-1 hover:bg-accent-hover">Tambah</button>
              <button @click="addingTo = null" class="text-xs text-muted px-2">Batal</button>
            </div>
          </div>
          <button
            v-else
            @click="startAdding(col.key)"
            class="w-full text-sm text-muted hover:text-text hover:bg-border rounded py-1 transition-colors"
          >+ Tambah Task</button>
        </div>
      </div>
    </div>

    <!-- Feedback Panel -->
    <div v-if="feedbacks && feedbacks.length > 0" class="mt-6 rounded-lg bg-surface p-4 shadow">
      <h2 class="font-semibold text-text mb-3">Feedback Dosen</h2>
      <div class="space-y-3">
        <div v-for="fb in feedbacks" :key="fb.id" class="border border-border rounded p-3">
          <div class="flex items-start justify-between">
            <div>
              <p class="text-sm text-text">{{ fb.content }}</p>
              <p class="text-xs text-muted mt-1">dari {{ fb.given_by?.name }}</p>
            </div>
            <span :class="feedbackStatusClass(fb.status)" class="text-xs px-2 py-0.5 rounded-full font-medium">
              {{ fb.status }}
            </span>
          </div>
        </div>
      </div>
    </div>
  </div>
  </TeamHubLayout>
</template>

<script setup>
import TeamHubLayout from '@/Layouts/TeamHubLayout.vue'
import { formatDate } from '@/lib/formatDate'
import { ref } from 'vue'
import { router } from '@inertiajs/vue3'

const props = defineProps({
    hub: Object,
  team: Object,
  milestone: Object,
  tasks: Object,
  gateStatus: Object,
  checklistProgress: Object,
  feedbacks: Array,
  can: Object,
})

const columns = [
  { key: 'todo',        label: 'To Do' },
  { key: 'in_progress', label: 'In Progress' },
  { key: 'review',      label: 'Review' },
  { key: 'done',        label: 'Done' },
]

const columnOrder = ['todo', 'in_progress', 'review', 'done']
const prevColumn = (col) => columnOrder[columnOrder.indexOf(col) - 1]
const nextColumn = (col) => columnOrder[columnOrder.indexOf(col) + 1]

const addingTo = ref(null)
const newTask = ref({ title: '', priority: 'medium' })

function startAdding(col) {
  addingTo.value = col
  newTask.value = { title: '', priority: 'medium' }
}

function submitTask(col) {
  if (!newTask.value.title.trim()) return
  router.post(route('tasks.store', props.team.id), {
    milestone_id: props.milestone?.id,
    title: newTask.value.title,
    priority: newTask.value.priority,
    column: col,
  }, {
    onSuccess: () => { addingTo.value = null },
  })
}

function moveTask(task, column) {
  const targetTasks = props.tasks[column] || []
  router.patch(route('tasks.move', task.id), {
    column,
    sort_order: targetTasks.length,
  })
}

function priorityClass(priority) {
  return {
    low:    'bg-success-subtle text-success-text',
    medium: 'bg-warning-subtle text-warning-text',
    high:   'bg-danger-subtle text-danger-text',
  }[priority] || 'bg-surface-sunken text-muted'
}

function gateStatusClass(status) {
  return {
    pending:  'bg-warning-subtle text-warning-text',
    approved: 'bg-success-subtle text-success-text',
    rejected: 'bg-danger-subtle text-danger-text',
  }[status] || 'bg-surface-sunken text-muted'
}

function gateStatusLabel(status) {
  return { pending: 'Menunggu', approved: 'Disetujui', rejected: 'Ditolak' }[status] || status
}

function feedbackStatusClass(status) {
  return {
    open:         'bg-warning-subtle text-warning-text',
    acknowledged: 'bg-info-subtle text-info-text',
    resolved:     'bg-success-subtle text-success-text',
  }[status] || 'bg-surface-sunken text-muted'
}
</script>
