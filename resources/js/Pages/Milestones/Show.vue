<template>
  <AuthenticatedLayout>
  <div class="m-4 rounded-md bg-gray-100 p-4 text-gray-900 [color-scheme:light] lg:m-6">
    <!-- Header -->
    <div class="mb-6 bg-white rounded-lg shadow p-5">
      <div class="flex items-center justify-between">
        <div>
          <h1 class="text-2xl font-bold text-gray-900">{{ milestone.label }}</h1>
          <p class="text-sm text-gray-500 mt-1">Tenggat: {{ milestone.due_date }} &bull; Bobot: {{ milestone.weight }}%</p>
        </div>
        <div class="flex items-center gap-3">
          <span :class="statusClass(milestone.status)" class="px-3 py-1 rounded-full text-sm font-medium">
            {{ milestone.status }}
          </span>
          <span v-if="milestone.is_gate" class="px-2 py-1 rounded text-xs font-medium bg-yellow-100 text-yellow-800">Gate</span>
        </div>
      </div>

      <!-- Open / Close Actions -->
      <div class="mt-4 flex gap-3">
        <button
          v-if="can.open && milestone.status === 'upcoming'"
          @click="openMilestone"
          class="px-4 py-2 bg-indigo-600 text-white text-sm rounded-lg hover:bg-indigo-700"
        >Buka Milestone</button>
        <button
          v-if="can.close && milestone.status === 'open'"
          @click="closeMilestone"
          class="px-4 py-2 bg-gray-700 text-white text-sm rounded-lg hover:bg-gray-800"
        >Tutup Milestone</button>
      </div>
    </div>

    <!-- Gate Status Table -->
    <div v-if="milestone.is_gate" class="mb-6 bg-white rounded-lg shadow p-5">
      <h2 class="font-semibold text-gray-800 mb-3">Status Gate per Tim</h2>
      <table class="w-full text-sm">
        <thead>
          <tr class="text-left text-gray-500 border-b">
            <th class="pb-2 font-medium">Tim</th>
            <th class="pb-2 font-medium">Status</th>
            <th class="pb-2 font-medium">Disetujui oleh</th>
            <th class="pb-2 font-medium">Aksi</th>
          </tr>
        </thead>
        <tbody>
          <tr v-for="team in teams" :key="team.id" class="border-b last:border-0">
            <td class="py-2 font-medium text-gray-900">{{ team.name }}</td>
            <td class="py-2">
              <span :class="gateStatusClass(gateFor(team)?.status)" class="px-2 py-0.5 rounded-full text-xs font-medium">
                {{ gateFor(team)?.status || 'tidak ada' }}
              </span>
            </td>
            <td class="py-2 text-gray-500">{{ gateFor(team)?.approved_by?.name || '—' }}</td>
            <td class="py-2">
              <div v-if="gateFor(team)?.can?.decide" class="flex gap-2">
                <button
                  @click="approveGate(gateFor(team))"
                  class="text-xs px-2 py-1 bg-green-100 text-green-700 rounded hover:bg-green-200"
                >Setujui</button>
                <button
                  @click="rejectGate(gateFor(team))"
                  class="text-xs px-2 py-1 bg-red-100 text-red-700 rounded hover:bg-red-200"
                >Tolak</button>
              </div>
            </td>
          </tr>
        </tbody>
      </table>
    </div>

    <!-- Deliverable Template -->
    <div v-if="milestone.template" class="mb-6 bg-white rounded-lg shadow p-5">
      <h2 class="font-semibold text-gray-800 mb-1">{{ milestone.template.title }}</h2>
      <p v-if="milestone.template.description" class="text-sm text-gray-500 mb-3">{{ milestone.template.description }}</p>
      <div class="space-y-2">
        <div v-for="item in milestone.template.items" :key="item.id" class="flex items-center gap-3">
          <span class="text-sm text-gray-700">{{ item.label }}</span>
          <div class="ml-auto flex gap-2 text-xs text-gray-400">
            <span v-for="team in teams" :key="team.id">
              {{ team.name }}: {{ completionCount(item, team) > 0 ? '✓' : '○' }}
            </span>
          </div>
        </div>
      </div>
    </div>

    <!-- Feedback -->
    <div class="bg-white rounded-lg shadow p-5">
      <h2 class="font-semibold text-gray-800 mb-3">Feedback</h2>
      <div v-if="milestone.feedbacks?.length" class="space-y-3 mb-4">
        <div v-for="fb in milestone.feedbacks" :key="fb.id" class="border border-gray-100 rounded p-3">
          <div class="flex items-start justify-between gap-2">
            <div>
              <p class="text-sm text-gray-500 mb-1"><strong>{{ fb.team?.name }}</strong> — dari {{ fb.given_by?.name }}</p>
              <p class="text-sm text-gray-900">{{ fb.content }}</p>
            </div>
            <span :class="feedbackStatusClass(fb.status)" class="text-xs px-2 py-0.5 rounded-full font-medium shrink-0">
              {{ fb.status }}
            </span>
          </div>
        </div>
      </div>
      <p v-else class="text-sm text-gray-400 mb-4">Belum ada feedback.</p>

      <!-- Add Feedback Form -->
      <div v-if="can.addFeedback" class="border-t pt-4">
        <h3 class="text-sm font-medium text-gray-700 mb-2">Tambah Feedback</h3>
        <div class="flex gap-2 mb-2">
          <select v-model="feedbackForm.team_id" class="text-sm border border-gray-200 rounded px-2 py-1 flex-1">
            <option value="">Pilih Tim</option>
            <option v-for="team in teams" :key="team.id" :value="team.id">{{ team.name }}</option>
          </select>
        </div>
        <textarea
          v-model="feedbackForm.content"
          rows="3"
          placeholder="Isi feedback..."
          class="w-full text-sm border border-gray-200 rounded px-3 py-2 mb-2 focus:outline-none focus:ring-1 focus:ring-indigo-400"
        ></textarea>
        <button
          @click="submitFeedback"
          class="px-4 py-2 bg-indigo-600 text-white text-sm rounded hover:bg-indigo-700"
        >Kirim Feedback</button>
      </div>
    </div>
  </div>
  </AuthenticatedLayout>
</template>

<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue'
import { ref } from 'vue'
import { router } from '@inertiajs/vue3'

const props = defineProps({
  milestone: Object,
  teams: Array,
  checklistProgress: Object,
  can: Object,
})

const feedbackForm = ref({ team_id: '', content: '' })

function gateFor(team) {
  return props.milestone.gates?.find(g => g.team_id === team.id)
}

function completionCount(item, team) {
  return props.checklistProgress?.[team.id]?.completed || 0
}

function openMilestone() {
  if (!confirm('Buka milestone ini?')) return
  router.post(route('milestones.open', props.milestone.id))
}

function closeMilestone() {
  if (!confirm('Tutup milestone ini? Pastikan semua gate sudah disetujui.')) return
  router.post(route('milestones.close', props.milestone.id))
}

function approveGate(gate) {
  const notes = prompt('Catatan (opsional):')
  router.post(route('milestone-gates.approve', gate.id), { notes })
}

function rejectGate(gate) {
  const notes = prompt('Alasan penolakan:')
  router.post(route('milestone-gates.reject', gate.id), { notes })
}

function submitFeedback() {
  if (!feedbackForm.value.team_id || !feedbackForm.value.content.trim()) return
  router.post(route('milestones.feedback.add', props.milestone.id), feedbackForm.value, {
    onSuccess: () => { feedbackForm.value = { team_id: '', content: '' } },
  })
}

function statusClass(status) {
  return {
    upcoming: 'bg-gray-100 text-gray-600',
    open:     'bg-green-100 text-green-700',
    closed:   'bg-blue-100 text-blue-700',
  }[status] || 'bg-gray-100 text-gray-600'
}

function gateStatusClass(status) {
  return {
    pending:  'bg-yellow-100 text-yellow-800',
    approved: 'bg-green-100 text-green-800',
    rejected: 'bg-red-100 text-red-800',
  }[status] || 'bg-gray-100 text-gray-600'
}

function feedbackStatusClass(status) {
  return {
    open:         'bg-orange-100 text-orange-700',
    acknowledged: 'bg-blue-100 text-blue-700',
    resolved:     'bg-green-100 text-green-700',
  }[status] || 'bg-gray-100 text-gray-600'
}
</script>
