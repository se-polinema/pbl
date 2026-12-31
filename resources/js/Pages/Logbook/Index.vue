<template>
  <Head title="Logbook" />
  <AuthenticatedLayout>
    <template #header>
      <h2 class="text-xl font-semibold text-gray-800">Logbook — {{ team.name }}</h2>
    </template>

    <div class="py-8 max-w-5xl mx-auto px-4 space-y-6">
      <!-- New Entry Form -->
      <div v-if="can.create" class="bg-white rounded-lg shadow p-6">
        <h3 class="font-semibold text-gray-700 mb-4">New Logbook Entry</h3>
        <form @submit.prevent="submitEntry" class="grid grid-cols-2 gap-4">
          <div class="col-span-2">
            <label class="block text-sm font-medium text-gray-700">Milestone</label>
            <select v-model="form.milestone_id" class="mt-1 block w-full border-gray-300 rounded-md shadow-sm" required>
              <option value="">Select milestone</option>
              <option v-for="m in milestones" :key="m.id" :value="m.id">{{ m.label }}</option>
            </select>
          </div>
          <div>
            <label class="block text-sm font-medium text-gray-700">Week</label>
            <input v-model.number="form.week" type="number" min="1" max="16" class="mt-1 block w-full border-gray-300 rounded-md shadow-sm" required />
          </div>
          <div>
            <label class="block text-sm font-medium text-gray-700">Hours</label>
            <input v-model.number="form.hours" type="number" step="0.5" min="0.5" max="24" class="mt-1 block w-full border-gray-300 rounded-md shadow-sm" required />
          </div>
          <div class="col-span-2">
            <label class="block text-sm font-medium text-gray-700">Activity</label>
            <textarea v-model="form.activity" rows="3" class="mt-1 block w-full border-gray-300 rounded-md shadow-sm" required></textarea>
          </div>
          <div class="col-span-2">
            <button type="submit" :disabled="form.processing" class="bg-blue-600 text-white px-4 py-2 rounded-md hover:bg-blue-700">
              Add Entry
            </button>
          </div>
        </form>
      </div>

      <!-- Logbook List -->
      <div v-for="logbook in logbooks.data" :key="logbook.id" class="bg-white rounded-lg shadow">
        <div class="p-4 flex items-start justify-between">
          <div>
            <div class="flex items-center gap-3">
              <span class="font-medium text-gray-800">Week {{ logbook.week }}</span>
              <span :class="statusClass(logbook.status)" class="px-2 py-0.5 rounded-full text-xs font-semibold">
                {{ logbook.status }}
              </span>
              <span class="text-sm text-gray-500">{{ logbook.hours }}h</span>
            </div>
            <p class="mt-1 text-sm text-gray-600 line-clamp-2">{{ logbook.activity }}</p>
            <p class="text-xs text-gray-400 mt-1">{{ logbook.evidences.length }} evidence(s) · {{ logbook.user?.name }}</p>
          </div>
          <div class="flex gap-2">
            <button v-if="logbook.can.update" @click="expandedLogbook = expandedLogbook === logbook.id ? null : logbook.id"
              class="text-sm text-blue-600 hover:underline">Manage</button>
            <form v-if="logbook.can.update" :action="route('logbooks.submit', logbook.id)" method="POST" @submit.prevent="submitLogbook(logbook.id)">
              <button type="submit" class="text-sm bg-green-600 text-white px-3 py-1 rounded hover:bg-green-700">Submit</button>
            </form>
            <form v-if="logbook.can.review && logbook.status === 'submitted'" :action="route('logbooks.verify', logbook.id)" method="POST" @submit.prevent="verifyLogbook(logbook.id)">
              <button type="submit" class="text-sm bg-blue-600 text-white px-3 py-1 rounded hover:bg-blue-700">Verify</button>
            </form>
          </div>
        </div>

        <!-- Evidence Panel (expanded) -->
        <div v-if="logbook.can.update && expandedLogbook === logbook.id" class="border-t p-4 bg-gray-50 space-y-3">
          <div v-for="ev in logbook.evidences" :key="ev.id" class="flex items-center gap-3 text-sm">
            <span class="font-mono text-xs bg-gray-200 px-1 rounded">{{ ev.type }}</span>
            <span class="text-gray-700 truncate">{{ ev.ref || ev.commit_hash }}</span>
            <span :class="verificationClass(ev.verification_status)" class="ml-auto px-2 py-0.5 rounded-full text-xs">
              {{ ev.verification_status }}
            </span>
          </div>

          <!-- Add Evidence -->
          <form @submit.prevent="addEvidence(logbook.id)" class="flex gap-2 mt-2">
            <select v-model="evidenceForm.type" class="border-gray-300 rounded text-sm">
              <option value="url">URL</option>
              <option value="git_commit">Git Commit</option>
              <option value="task_ref">Task Ref</option>
            </select>
            <input v-model="evidenceForm.ref" type="text" placeholder="URL / commit hash / task ID"
              class="flex-1 border-gray-300 rounded text-sm" />
            <button type="submit" class="bg-gray-700 text-white px-3 py-1 rounded text-sm">Add</button>
          </form>
        </div>
      </div>

      <!-- Teammates: week and status only -->
      <div v-if="teammateStatuses.length" class="bg-white rounded-lg shadow p-4">
        <h3 class="font-semibold text-gray-700 mb-2">Teammates</h3>
        <ul class="divide-y">
          <li v-for="(s, i) in teammateStatuses" :key="i" class="flex items-center gap-3 py-2 text-sm">
            <span class="text-gray-700">{{ s.name }}</span>
            <span class="text-gray-500">Week {{ s.week }}</span>
            <span :class="statusClass(s.status)" class="ml-auto px-2 py-0.5 rounded-full text-xs font-semibold">{{ s.status }}</span>
          </li>
        </ul>
      </div>

      <!-- Pagination -->
      <div v-if="logbooks.links?.length > 3" class="flex gap-1">
        <Link v-for="link in logbooks.links" :key="link.label" :href="link.url || '#'"
          class="px-3 py-1 border rounded text-sm" :class="link.active ? 'bg-blue-600 text-white' : 'text-gray-600'">{{ paginationLabel(link.label) }}</Link>
      </div>
    </div>
  </AuthenticatedLayout>
</template>

<script setup>
import { paginationLabel } from '@/lib/paginationLabel';
import { ref } from 'vue'
import { Head, Link, useForm, router } from '@inertiajs/vue3'
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue'

const props = defineProps({
  team: Object,
  logbooks: Object,
  milestones: Array,
  teammateStatuses: Array,
  can: Object,
})

const expandedLogbook = ref(null)

const form = useForm({
  milestone_id: '',
  week: '',
  activity: '',
  hours: '',
})

const evidenceForm = ref({ type: 'url', ref: '' })

const submitEntry = () => {
  form.post(route('logbooks.store', props.team.id), { onSuccess: () => form.reset() })
}

const addEvidence = (logbookId) => {
  router.post(route('logbooks.evidence', logbookId), {
    type: evidenceForm.value.type,
    ref: evidenceForm.value.ref,
    commit_hash: evidenceForm.value.type === 'git_commit' ? evidenceForm.value.ref : null,
  })
  evidenceForm.value.ref = ''
}

const submitLogbook = (id) => router.post(route('logbooks.submit', id))
const verifyLogbook = (id) => router.post(route('logbooks.verify', id))

const statusClass = (status) => ({
  'bg-yellow-100 text-yellow-800': status === 'draft',
  'bg-blue-100 text-blue-800': status === 'submitted',
  'bg-green-100 text-green-800': status === 'verified',
  'bg-red-100 text-red-800': status === 'rejected',
})

const verificationClass = (status) => ({
  'bg-gray-100 text-gray-600': status === 'pending',
  'bg-green-100 text-green-700': status === 'verified',
  'bg-red-100 text-red-700': status === 'failed',
  'bg-yellow-100 text-yellow-700': status === 'manual',
})
</script>
