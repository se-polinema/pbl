<template>
  <TeamHubLayout :hub="hub">
  <div class="rounded-md bg-gray-100 p-4 text-gray-900 [color-scheme:light]">
    <div class="mb-6">
      <h2 class="text-2xl font-bold text-gray-900">Deliverables</h2>
      <p class="text-sm text-gray-600 mt-1">Kelola pengumpulan deliverable per milestone.</p>
    </div>

    <div class="bg-white rounded-lg shadow overflow-hidden">
      <table class="min-w-full divide-y divide-gray-200">
        <thead class="bg-gray-50">
          <tr>
            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Milestone</th>
            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Tenggat</th>
            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Status</th>
            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Versi</th>
            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Aksi</th>
          </tr>
        </thead>
        <tbody class="bg-white divide-y divide-gray-200">
          <tr v-for="ms in milestones" :key="ms.id">
            <td class="px-6 py-4 font-medium text-gray-900">{{ ms.label }}</td>
            <td class="px-6 py-4 text-sm text-gray-600">{{ ms.due_date }}</td>
            <td class="px-6 py-4">
              <span v-if="ms.deliverables[0]" :class="statusClass(ms.deliverables[0].status)"
                class="inline-flex items-center px-2 py-0.5 rounded text-xs font-medium">
                {{ ms.deliverables[0].status }}
              </span>
              <span v-else class="text-xs text-gray-400">Belum dikumpulkan</span>
            </td>
            <td class="px-6 py-4 text-sm text-gray-600">
              {{ ms.deliverables[0] ? `v${ms.deliverables[0].version}` : '—' }}
            </td>
            <td class="px-6 py-4">
              <Link v-if="ms.deliverables[0]" :href="route('deliverables.show', ms.deliverables[0].id)"
                class="text-indigo-600 hover:text-indigo-900 text-sm mr-3">Lihat</Link>
              <button v-if="can.submit && (!ms.deliverables[0] || ms.deliverables[0].status === 'revision_requested')"
                @click="openSubmitModal(ms)"
                class="text-sm bg-indigo-600 text-white px-3 py-1 rounded hover:bg-indigo-700">
                {{ ms.deliverables[0] ? 'Revisi' : 'Kumpulkan' }}
              </button>
            </td>
          </tr>
        </tbody>
      </table>
    </div>

    <!-- Submit Modal -->
    <div v-if="showModal" class="fixed inset-0 bg-black bg-opacity-50 flex items-center justify-center z-50">
      <div class="bg-white rounded-lg shadow-xl w-full max-w-lg p-6">
        <h2 class="text-lg font-semibold mb-4">
          Kumpulkan Deliverable — {{ selectedMilestone?.label }}
        </h2>
        <form @submit.prevent="submitDeliverable">
          <div class="mb-4">
            <label class="block text-sm font-medium text-gray-700 mb-1">Judul</label>
            <input v-model="form.title" type="text" class="w-full border rounded px-3 py-2 text-sm" required />
          </div>
          <div class="mb-4">
            <label class="block text-sm font-medium text-gray-700 mb-1">Deskripsi</label>
            <textarea v-model="form.description" rows="3" class="w-full border rounded px-3 py-2 text-sm"></textarea>
          </div>
          <div class="mb-4">
            <label class="block text-sm font-medium text-gray-700 mb-1">Catatan</label>
            <textarea v-model="form.notes" rows="2" class="w-full border rounded px-3 py-2 text-sm"></textarea>
          </div>
          <div class="flex justify-end gap-3">
            <button type="button" @click="showModal = false"
              class="px-4 py-2 text-sm border rounded hover:bg-gray-50">Batal</button>
            <button type="submit" :disabled="form.processing"
              class="px-4 py-2 text-sm bg-indigo-600 text-white rounded hover:bg-indigo-700 disabled:opacity-50">
              Kumpulkan
            </button>
          </div>
        </form>
      </div>
    </div>
  </div>
  </TeamHubLayout>
</template>

<script setup>
import TeamHubLayout from '@/Layouts/TeamHubLayout.vue'
import { ref } from 'vue'
import { Link, useForm } from '@inertiajs/vue3'

const props = defineProps({ hub: Object,  team: Object, milestones: Array, can: Object })

const showModal = ref(false)
const selectedMilestone = ref(null)

const form = useForm({ milestone_id: null, title: '', description: '', notes: '' })

function openSubmitModal(ms) {
  selectedMilestone.value = ms
  form.milestone_id = ms.id
  form.title = ''
  form.description = ''
  form.notes = ''
  showModal.value = true
}

function submitDeliverable() {
  form.post(route('deliverables.store', props.team.id), {
    onSuccess: () => { showModal.value = false },
  })
}

function statusClass(status) {
  const map = {
    draft: 'bg-gray-100 text-gray-700',
    submitted: 'bg-blue-100 text-blue-700',
    under_review: 'bg-yellow-100 text-yellow-700',
    revision_requested: 'bg-orange-100 text-orange-700',
    accepted: 'bg-green-100 text-green-700',
    rejected: 'bg-red-100 text-red-700',
  }
  return map[status] || 'bg-gray-100 text-gray-700'
}
</script>
