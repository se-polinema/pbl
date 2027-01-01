<template>
  <TeamHubLayout :hub="hub">
  <div class="rounded-md p-4 text-text">
    <div class="mb-6 flex items-center justify-between">
      <div>
        <h2 class="text-2xl font-bold text-text">{{ deliverable.title }}</h2>
      </div>
      <span :class="statusClass(deliverable.status)"
        class="inline-flex items-center px-3 py-1 rounded-full text-sm font-medium">
        {{ deliverable.status }}
      </span>
    </div>

    <!-- Lecturer Actions -->
    <div v-if="can.review && ['submitted','under_review'].includes(deliverable.status)" class="mb-6 flex gap-3">
      <form @submit.prevent="acceptDeliverable">
        <button type="submit" class="bg-success text-accent-contrast px-4 py-2 rounded text-sm hover:bg-success/90">
          Terima
        </button>
      </form>
      <form @submit.prevent="showRevisionForm = true">
        <button type="button" @click="showRevisionForm = !showRevisionForm"
          class="bg-warning text-accent-contrast px-4 py-2 rounded text-sm hover:bg-warning/90">
          Minta Revisi
        </button>
      </form>
      <form @submit.prevent="showRejectForm = true">
        <button type="button" @click="showRejectForm = !showRejectForm"
          class="bg-danger text-danger-contrast px-4 py-2 rounded text-sm hover:bg-danger/90">
          Tolak
        </button>
      </form>
    </div>

    <div v-if="showRevisionForm" class="mb-4 bg-surface rounded-lg shadow p-4">
      <h3 class="font-semibold mb-2">Alasan Revisi</h3>
      <textarea v-model="revisionForm.reason" rows="3" class="w-full border rounded px-3 py-2 text-sm mb-2"></textarea>
      <button @click="requestRevision" class="bg-warning text-accent-contrast px-4 py-2 rounded text-sm">Kirim</button>
    </div>

    <div v-if="showRejectForm" class="mb-4 bg-surface rounded-lg shadow p-4">
      <h3 class="font-semibold mb-2">Alasan Penolakan</h3>
      <textarea v-model="rejectForm.reason" rows="3" class="w-full border rounded px-3 py-2 text-sm mb-2"></textarea>
      <button @click="rejectDeliverable" class="bg-danger text-danger-contrast px-4 py-2 rounded text-sm">Tolak</button>
    </div>

    <!-- Open Revision Requests -->
    <div v-if="deliverable.revision_requests?.length" class="mb-6 bg-warning-subtle rounded-lg p-4 border border-warning/40">
      <h2 class="font-semibold text-warning-text mb-2">Permintaan Revisi Terbuka</h2>
      <ul class="space-y-1">
        <li v-for="rr in deliverable.revision_requests" :key="rr.id" class="text-sm text-warning-text">
          <span class="font-medium">{{ rr.requested_by?.name }}:</span> {{ rr.reason }}
        </li>
      </ul>
    </div>

    <!-- Version History -->
    <div class="mb-6 bg-surface rounded-lg shadow p-4">
      <h2 class="font-semibold text-text mb-3">Riwayat Versi</h2>
      <div v-if="!deliverable.versions?.length" class="text-sm text-muted">Belum ada versi.</div>
      <div v-for="v in [...(deliverable.versions || [])].reverse()" :key="v.id"
        class="border rounded p-3 mb-2 last:mb-0">
        <div class="flex items-center justify-between mb-1">
          <span class="font-medium text-sm">Versi {{ v.version }}</span>
          <span :class="versionStatusClass(v.status)"
            class="inline-flex items-center px-2 py-0.5 rounded text-xs font-medium">
            {{ v.status }}
          </span>
        </div>
        <p class="text-xs text-muted">
          Dikumpulkan oleh {{ v.submitted_by?.name || '—' }}
        </p>
        <p v-if="v.notes" class="text-xs text-muted mt-1">{{ v.notes }}</p>
        <p v-if="v.reviewer_notes" class="text-xs text-warning-text mt-1">
          Catatan reviewer: {{ v.reviewer_notes }}
        </p>
      </div>
    </div>

    <!-- Assessments -->
    <div class="bg-surface rounded-lg shadow p-4">
      <h2 class="font-semibold text-text mb-3">Penilaian per Mata Kuliah</h2>
      <div v-if="!deliverable.assessments?.length" class="text-sm text-muted">Belum ada penilaian.</div>
      <div v-for="a in deliverable.assessments" :key="a.id" class="border rounded p-3 mb-2 last:mb-0">
        <div class="flex items-center justify-between">
          <span class="font-medium text-sm">{{ a.rubric?.course?.name || 'Mata Kuliah' }}</span>
          <span class="text-lg font-bold text-accent">{{ a.total_score ?? '—' }}</span>
        </div>
        <p class="text-xs text-muted">Penilai: {{ a.evaluator?.name }}</p>
        <p v-if="a.feedback" class="text-xs text-muted mt-1">{{ a.feedback }}</p>
      </div>
    </div>
  </div>
  </TeamHubLayout>
</template>

<script setup>
import TeamHubLayout from '@/Layouts/TeamHubLayout.vue'
import { ref } from 'vue'
import { useForm, router } from '@inertiajs/vue3'

const props = defineProps({ hub: Object,  deliverable: Object, team: Object, can: Object })

const showRevisionForm = ref(false)
const showRejectForm   = ref(false)

const revisionForm = useForm({ reason: '' })
const rejectForm   = useForm({ reason: '' })

function acceptDeliverable() {
  router.post(route('deliverables.accept', props.deliverable.id))
}

function requestRevision() {
  revisionForm.post(route('deliverables.revision', props.deliverable.id), {
    onSuccess: () => { showRevisionForm.value = false },
  })
}

function rejectDeliverable() {
  rejectForm.post(route('deliverables.reject', props.deliverable.id), {
    onSuccess: () => { showRejectForm.value = false },
  })
}

function statusClass(s) {
  const m = { draft:'bg-surface-sunken text-text', submitted:'bg-info-subtle text-info-text', under_review:'bg-warning-subtle text-warning-text', revision_requested:'bg-warning-subtle text-warning-text', accepted:'bg-success-subtle text-success-text', rejected:'bg-danger-subtle text-danger-text' }
  return m[s] || 'bg-surface-sunken text-text'
}

function versionStatusClass(s) {
  return statusClass(s)
}
</script>
