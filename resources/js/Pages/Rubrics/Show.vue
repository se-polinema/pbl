<template>
  <div class="min-h-screen bg-gray-100 p-6">
    <div class="mb-6">
      <h1 class="text-2xl font-bold text-gray-900">{{ rubric.name }}</h1>
      <p class="text-sm text-gray-600 mt-1">{{ rubric.course?.name }}</p>
    </div>

    <!-- Criteria Table -->
    <div class="mb-6 bg-white rounded-lg shadow overflow-hidden">
      <h2 class="font-semibold text-gray-800 px-4 py-3 border-b">Kriteria Penilaian</h2>
      <table class="min-w-full divide-y divide-gray-200">
        <thead class="bg-gray-50">
          <tr>
            <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Kriteria</th>
            <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Bobot (%)</th>
          </tr>
        </thead>
        <tbody class="divide-y divide-gray-200">
          <tr v-for="c in criteria" :key="c.id">
            <td class="px-4 py-3 text-sm text-gray-900">{{ c.name }}</td>
            <td class="px-4 py-3 text-sm text-gray-600">{{ c.weight }}%</td>
          </tr>
        </tbody>
      </table>
    </div>

    <!-- Per-Team Grading Forms -->
    <div v-for="team in (can.grade ? teams : [])" :key="team.id" class="mb-6 bg-white rounded-lg shadow p-4">
      <h2 class="font-semibold text-gray-800 mb-3">Nilai Tim: {{ team.name }}</h2>
      <p v-if="!team.deliverables.length" class="text-sm text-gray-500">Belum ada luaran untuk dinilai.</p>
      <form v-else @submit.prevent="submitGrade(team)">
        <div class="mb-3">
          <label class="block text-sm font-medium text-gray-700 mb-1">Luaran</label>
          <select v-model="gradeForm[team.id].deliverable_id" required
            class="border rounded px-3 py-1.5 text-sm w-full max-w-md" @change="resetScores(team)">
            <option value="" disabled>Pilih luaran...</option>
            <option v-for="d in team.deliverables" :key="d.id" :value="d.id">
              {{ d.milestone?.label }} — {{ d.title }}
            </option>
          </select>
          <p v-if="$page.props.errors.deliverable_id" class="text-xs text-red-600 mt-1">
            {{ $page.props.errors.deliverable_id }}
          </p>
        </div>
        <div v-for="c in criteria" :key="c.id" class="mb-3">
          <label class="block text-sm font-medium text-gray-700 mb-1">
            {{ c.name }} (bobot {{ c.weight }}%)
          </label>
          <select v-model="gradeForm[team.id].scores[c.id]"
            class="border rounded px-3 py-1.5 text-sm w-48">
            <option :value="undefined">Pilih skor...</option>
            <option v-for="l in c.levels" :key="l.score" :value="l.score">
              {{ l.score }} — {{ l.label }}
            </option>
          </select>
        </div>
        <div class="mb-3">
          <label class="block text-sm font-medium text-gray-700 mb-1">Umpan Balik</label>
          <textarea v-model="gradeForm[team.id].feedback" rows="2"
            class="w-full border rounded px-3 py-2 text-sm"></textarea>
        </div>
        <button type="submit"
          class="bg-indigo-600 text-white px-4 py-2 rounded text-sm hover:bg-indigo-700">
          Simpan Penilaian
        </button>
      </form>
    </div>
  </div>
</template>

<script setup>
import { reactive, computed } from 'vue'
import { router } from '@inertiajs/vue3'

const props = defineProps({ rubric: Object, teams: Array, can: Object })

const criteria = computed(() => props.rubric.definition?.criteria || [])

const gradeForm = reactive(
  Object.fromEntries(
    props.teams.map(t => [t.id, { deliverable_id: '', scores: {}, feedback: '' }])
  )
)

// Scores chosen for one deliverable must not carry over to another.
function resetScores(team) {
  Object.assign(gradeForm[team.id], { scores: {}, feedback: '' })
}

function submitGrade(team) {
  router.post(route('assessments.store', team.id), {
    rubric_id: props.rubric.id,
    deliverable_id: gradeForm[team.id].deliverable_id,
    scores:    gradeForm[team.id].scores,
    feedback:  gradeForm[team.id].feedback,
  })
}
</script>
