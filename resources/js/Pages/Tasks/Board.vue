<template>
  <TeamHubLayout :hub="hub">
  <div class="rounded-md bg-gray-100 p-4 text-gray-900 [color-scheme:light]">
    <!-- Header -->
    <div class="mb-6 flex items-center justify-between">
      <div>
        <p v-if="milestone" class="text-sm text-gray-600 mt-1">
          {{ milestone.label }} — Tenggat: {{ formatDate(milestone.due_date) }}
          <span v-if="milestone.is_gate" class="ml-2 inline-flex items-center px-2 py-0.5 rounded text-xs font-medium bg-yellow-100 text-yellow-800">Gate</span>
        </p>
      </div>
    </div>

    <!-- Gate Status Panel -->
    <div v-if="milestone?.is_gate && gateStatus" class="mb-6 rounded-lg bg-white p-4 shadow">
      <h2 class="font-semibold text-gray-800 mb-2">Status Gate Milestone</h2>
      <div class="flex items-center gap-4">
        <span :class="gateStatusClass(gateStatus.status)" class="inline-flex items-center px-3 py-1 rounded-full text-sm font-medium">
          {{ gateStatusLabel(gateStatus.status) }}
        </span>
        <span v-if="gateStatus.approved_by" class="text-sm text-gray-600">
          oleh {{ gateStatus.approved_by.name }}
        </span>
        <p v-if="gateStatus.notes" class="text-sm text-gray-500 italic">{{ gateStatus.notes }}</p>
      </div>
    </div>

    <!-- Checklist Panel -->
    <div v-if="checklistProgress && checklistProgress.total > 0" class="mb-6 rounded-lg bg-white p-4 shadow">
      <div class="flex items-center justify-between mb-2">
        <h2 class="font-semibold text-gray-800">Checklist Deliverable</h2>
        <span class="text-sm text-gray-600">{{ checklistProgress.completed }}/{{ checklistProgress.total }}</span>
      </div>
      <div class="w-full bg-gray-200 rounded-full h-2">
        <div class="bg-indigo-600 h-2 rounded-full transition-all" :style="{ width: checklistProgress.percent + '%' }"></div>
      </div>
    </div>

    <!-- Kanban Columns -->
    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-4">
      <div v-for="col in columns" :key="col.key" class="bg-gray-200 rounded-lg p-3">
        <h3 class="font-semibold text-gray-700 mb-3 flex items-center justify-between">
          {{ col.label }}
          <span class="text-xs bg-gray-300 text-gray-600 px-2 py-0.5 rounded-full">
            {{ (tasks[col.key] || []).length }}
          </span>
        </h3>

        <!-- Task Cards -->
        <div class="space-y-2">
          <div
            v-for="task in (tasks[col.key] || [])"
            :key="task.id"
            class="bg-white rounded-lg p-3 shadow-sm border border-gray-100"
          >
            <p class="text-sm font-medium text-gray-900 mb-1">{{ task.title }}</p>
            <div class="flex items-center gap-2 flex-wrap">
              <span :class="priorityClass(task.priority)" class="text-xs px-1.5 py-0.5 rounded font-medium">
                {{ task.priority }}
              </span>
              <span v-if="task.assigned_to" class="text-xs text-gray-500">
                {{ task.assigned_to.name }}
              </span>
              <span v-if="task.due_date" class="text-xs text-gray-400">{{ formatDate(task.due_date) }}</span>
            </div>
            <!-- Move Buttons -->
            <div v-if="can.manage" class="flex gap-1 mt-2">
              <button
                v-if="col.key !== 'todo'"
                @click="moveTask(task, prevColumn(col.key))"
                class="text-xs px-2 py-0.5 bg-gray-100 hover:bg-gray-200 rounded"
              >&larr;</button>
              <button
                v-if="col.key !== 'done'"
                @click="moveTask(task, nextColumn(col.key))"
                class="text-xs px-2 py-0.5 bg-indigo-100 hover:bg-indigo-200 text-indigo-700 rounded"
              >&rarr;</button>
            </div>
          </div>
        </div>

        <!-- Add Task Form -->
        <div v-if="can.manage" class="mt-3">
          <div v-if="addingTo === col.key" class="bg-white rounded-lg p-2 shadow-sm">
            <input
              v-model="newTask.title"
              type="text"
              placeholder="Judul task..."
              class="w-full text-sm border border-gray-200 rounded px-2 py-1 mb-1 focus:outline-none focus:ring-1 focus:ring-indigo-400"
            />
            <select v-model="newTask.priority" class="w-full text-xs border border-gray-200 rounded px-2 py-1 mb-2">
              <option value="low">Low</option>
              <option value="medium">Medium</option>
              <option value="high">High</option>
            </select>
            <div class="flex gap-1">
              <button @click="submitTask(col.key)" class="flex-1 text-xs bg-indigo-600 text-white rounded py-1 hover:bg-indigo-700">Tambah</button>
              <button @click="addingTo = null" class="text-xs text-gray-500 px-2">Batal</button>
            </div>
          </div>
          <button
            v-else
            @click="startAdding(col.key)"
            class="w-full text-sm text-gray-500 hover:text-gray-700 hover:bg-gray-300 rounded py-1 transition-colors"
          >+ Tambah Task</button>
        </div>
      </div>
    </div>

    <!-- Feedback Panel -->
    <div v-if="feedbacks && feedbacks.length > 0" class="mt-6 rounded-lg bg-white p-4 shadow">
      <h2 class="font-semibold text-gray-800 mb-3">Feedback Dosen</h2>
      <div class="space-y-3">
        <div v-for="fb in feedbacks" :key="fb.id" class="border border-gray-100 rounded p-3">
          <div class="flex items-start justify-between">
            <div>
              <p class="text-sm text-gray-900">{{ fb.content }}</p>
              <p class="text-xs text-gray-500 mt-1">dari {{ fb.given_by?.name }}</p>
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
    low:    'bg-green-100 text-green-700',
    medium: 'bg-yellow-100 text-yellow-700',
    high:   'bg-red-100 text-red-700',
  }[priority] || 'bg-gray-100 text-gray-600'
}

function gateStatusClass(status) {
  return {
    pending:  'bg-yellow-100 text-yellow-800',
    approved: 'bg-green-100 text-green-800',
    rejected: 'bg-red-100 text-red-800',
  }[status] || 'bg-gray-100 text-gray-600'
}

function gateStatusLabel(status) {
  return { pending: 'Menunggu', approved: 'Disetujui', rejected: 'Ditolak' }[status] || status
}

function feedbackStatusClass(status) {
  return {
    open:         'bg-orange-100 text-orange-700',
    acknowledged: 'bg-blue-100 text-blue-700',
    resolved:     'bg-green-100 text-green-700',
  }[status] || 'bg-gray-100 text-gray-600'
}
</script>
