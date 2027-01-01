<template>
  <TeamHubLayout :hub="hub">
  <div class="rounded-md p-4 text-text">
    <div class="mb-6 flex items-center justify-between">
      <div>
        <h2 class="text-2xl font-bold text-text">Penilaian</h2>
        <p class="text-sm text-muted mt-1">{{ team.project?.title }}</p>
      </div>
      <div class="text-right">
        <p class="text-xs text-muted">Nilai Terintegrasi</p>
        <p class="text-3xl font-bold text-accent">{{ integratedScore.toFixed(2) }}</p>
      </div>
    </div>

    <div v-if="!groupedAssessments.length" class="bg-surface rounded-lg shadow p-6 text-center text-muted">
      Belum ada penilaian.
    </div>

    <div v-for="group in groupedAssessments" :key="group.courseId" class="mb-6 bg-surface rounded-lg shadow p-4">
      <h2 class="font-semibold text-text mb-3">{{ group.courseName }}</h2>
      <div v-for="a in group.assessments" :key="a.id" class="border rounded p-3 mb-2 last:mb-0">
        <div class="flex items-center justify-between mb-2">
          <span class="text-sm text-muted">Penilai: {{ a.evaluator?.name }}</span>
          <span class="text-xl font-bold text-accent">{{ a.total_score ?? '—' }}</span>
        </div>
        <p class="text-xs text-muted mb-2">
          Luaran: {{ a.deliverable?.milestone?.label }} — {{ a.deliverable?.title }}
        </p>
        <div class="grid grid-cols-2 gap-2">
          <div v-for="(score, criterionId) in a.scores" :key="criterionId"
            class="text-xs text-muted">
            <span class="font-medium">{{ criterionId }}:</span> {{ score }}/4
          </div>
        </div>
        <p v-if="a.feedback" class="text-xs text-muted mt-2 italic">{{ a.feedback }}</p>
        <p class="text-xs text-muted mt-1">{{ a.graded_at }}</p>
      </div>
    </div>
  </div>
  </TeamHubLayout>
</template>

<script setup>
import TeamHubLayout from '@/Layouts/TeamHubLayout.vue'
import { computed } from 'vue'

const props = defineProps({ hub: Object,  team: Object, assessments: Array, integratedScore: Number })

const groupedAssessments = computed(() => {
  const groups = {}
  for (const a of props.assessments) {
    const courseId   = a.rubric?.course?.id ?? 0
    const courseName = a.rubric?.course?.name ?? 'Mata Kuliah'
    if (!groups[courseId]) groups[courseId] = { courseId, courseName, assessments: [] }
    groups[courseId].assessments.push(a)
  }
  return Object.values(groups)
})
</script>
