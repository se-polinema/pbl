<template>
  <TeamHubLayout :hub="hub">
  <div class="rounded-md p-4 text-text">
    <div class="mb-6">
      <h2 class="text-2xl font-bold text-text">Deliverables</h2>
      <p class="text-sm text-muted mt-1">Kelola pengumpulan deliverable per milestone.</p>
    </div>

    <div class="bg-surface rounded-lg shadow overflow-hidden">
      <table class="min-w-full divide-y divide-border">
        <thead class="bg-surface-sunken">
          <tr>
            <th class="px-6 py-3 text-left text-xs font-medium text-muted uppercase">Milestone</th>
            <th class="px-6 py-3 text-left text-xs font-medium text-muted uppercase">Tenggat</th>
            <th class="px-6 py-3 text-left text-xs font-medium text-muted uppercase">Status</th>
            <th class="px-6 py-3 text-left text-xs font-medium text-muted uppercase">Versi</th>
            <th class="px-6 py-3 text-left text-xs font-medium text-muted uppercase">Aksi</th>
          </tr>
        </thead>
        <tbody class="bg-surface divide-y divide-border">
          <tr v-for="ms in milestones" :key="ms.id">
            <td class="px-6 py-4 font-medium text-text">{{ ms.label }}</td>
            <td class="px-6 py-4 text-sm text-muted">{{ ms.due_date }}</td>
            <td class="px-6 py-4">
              <span v-if="ms.deliverables[0]" :class="statusClass(ms.deliverables[0].status)"
                class="inline-flex items-center px-2 py-0.5 rounded text-xs font-medium">
                {{ ms.deliverables[0].status }}
              </span>
              <span v-else class="text-xs text-muted">Belum dikumpulkan</span>
            </td>
            <td class="px-6 py-4 text-sm text-muted">
              {{ ms.deliverables[0] ? `v${ms.deliverables[0].version}` : '—' }}
            </td>
            <td class="px-6 py-4">
              <Link v-if="ms.deliverables[0]" :href="route('deliverables.show', ms.deliverables[0].id)"
                class="text-accent hover:text-accent-hover text-sm mr-3">Lihat</Link>
              <button v-if="can.submit && (!ms.deliverables[0] || ms.deliverables[0].status === 'revision_requested')"
                @click="openSubmitModal(ms)"
                class="text-sm bg-accent text-accent-contrast px-3 py-1 rounded hover:bg-accent-hover">
                {{ ms.deliverables[0] ? 'Revisi' : 'Kumpulkan' }}
              </button>
            </td>
          </tr>
        </tbody>
      </table>
    </div>

    <!-- Submit Modal -->
    <div v-if="showModal" class="fixed inset-0 bg-black bg-opacity-50 flex items-center justify-center z-50">
      <div class="bg-surface rounded-lg shadow-xl w-full max-w-lg p-6">
        <h2 class="text-lg font-semibold mb-4">
          Kumpulkan Deliverable — {{ selectedMilestone?.label }}
        </h2>
        <form @submit.prevent="submitDeliverable">
          <div class="mb-4">
            <label class="block text-sm font-medium text-text mb-1">Judul</label>
            <input v-model="form.title" type="text" class="w-full border rounded px-3 py-2 text-sm" required />
          </div>
          <div class="mb-4">
            <label class="block text-sm font-medium text-text mb-1">Deskripsi</label>
            <textarea v-model="form.description" rows="3" class="w-full border rounded px-3 py-2 text-sm"></textarea>
          </div>
          <div class="mb-4">
            <label class="block text-sm font-medium text-text mb-1">Catatan</label>
            <textarea v-model="form.notes" rows="2" class="w-full border rounded px-3 py-2 text-sm"></textarea>
          </div>
          <div class="flex justify-end gap-3">
            <button type="button" @click="showModal = false"
              class="px-4 py-2 text-sm border rounded hover:bg-surface-sunken">Batal</button>
            <button type="submit" :disabled="form.processing"
              class="px-4 py-2 text-sm bg-accent text-accent-contrast rounded hover:bg-accent-hover disabled:opacity-50">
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
    draft: 'bg-surface-sunken text-text',
    submitted: 'bg-info-subtle text-info-text',
    under_review: 'bg-warning-subtle text-warning-text',
    revision_requested: 'bg-warning-subtle text-warning-text',
    accepted: 'bg-success-subtle text-success-text',
    rejected: 'bg-danger-subtle text-danger-text',
  }
  return map[status] || 'bg-surface-sunken text-text'
}
</script>
