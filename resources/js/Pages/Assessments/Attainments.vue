<template>
  <TeamHubLayout :hub="hub">
  <div class="rounded-md bg-gray-100 p-4 text-gray-900 [color-scheme:light]">
    <div class="mb-6">
      <h2 class="text-2xl font-bold text-gray-900">Capaian OBE</h2>
      <p class="text-sm text-gray-600 mt-1">CPMK dan CPL yang dicapai berdasarkan penilaian.</p>
    </div>

    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
      <!-- CPMK Attainments -->
      <div class="bg-white rounded-lg shadow p-4">
        <h2 class="font-semibold text-gray-800 mb-4">Capaian CPMK</h2>
        <div v-if="!cpmkAttainments.length" class="text-sm text-gray-500">Belum ada data.</div>
        <div v-for="a in cpmkAttainments" :key="a.id" class="mb-3">
          <div class="flex items-center justify-between mb-1">
            <span class="text-sm font-medium text-gray-700">{{ a.cpmk?.code || 'CPMK' }}</span>
            <span class="text-sm font-bold text-indigo-700">{{ a.score }}%</span>
          </div>
          <div class="w-full bg-gray-200 rounded-full h-2">
            <div class="h-2 rounded-full transition-all"
              :class="progressColor(a.score)"
              :style="{ width: Math.min(a.score, 100) + '%' }">
            </div>
          </div>
          <p class="text-xs text-gray-500 mt-0.5">{{ a.cpmk?.description }}</p>
        </div>
      </div>

      <!-- CPL Attainments -->
      <div class="bg-white rounded-lg shadow p-4">
        <h2 class="font-semibold text-gray-800 mb-4">Capaian CPL</h2>
        <div v-if="!cplAttainments.length" class="text-sm text-gray-500">Belum ada data.</div>
        <div v-for="a in cplAttainments" :key="a.id" class="mb-3">
          <div class="flex items-center justify-between mb-1">
            <span class="text-sm font-medium text-gray-700">{{ a.cpl?.code || 'CPL' }}</span>
            <span class="text-sm font-bold text-green-700">{{ a.score }}%</span>
          </div>
          <div class="w-full bg-gray-200 rounded-full h-2">
            <div class="h-2 rounded-full transition-all"
              :class="progressColor(a.score)"
              :style="{ width: Math.min(a.score, 100) + '%' }">
            </div>
          </div>
          <p class="text-xs text-gray-500 mt-0.5">{{ a.cpl?.description }}</p>
        </div>
      </div>
    </div>
  </div>
  </TeamHubLayout>
</template>

<script setup>
import TeamHubLayout from '@/Layouts/TeamHubLayout.vue'
defineProps({ hub: Object,  team: Object, cpmkAttainments: Array, cplAttainments: Array })

function progressColor(score) {
  if (score >= 75) return 'bg-green-500'
  if (score >= 50) return 'bg-yellow-500'
  return 'bg-red-500'
}
</script>
