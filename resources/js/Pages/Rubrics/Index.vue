<template>
  <div class="min-h-screen bg-gray-100 p-6">
    <div class="mb-6 flex items-center justify-between">
      <h1 class="text-2xl font-bold text-gray-900">Rubrik — {{ block.name }}</h1>
      <button v-if="can.create" @click="showCreateForm = !showCreateForm"
        class="bg-indigo-600 text-white px-4 py-2 rounded text-sm hover:bg-indigo-700">
        + Tambah Rubrik
      </button>
    </div>

    <div v-if="showCreateForm" class="mb-6 bg-white rounded-lg shadow p-4">
      <h2 class="font-semibold mb-3">Buat Rubrik Baru</h2>
      <form @submit.prevent="createRubric">
        <div class="mb-3">
          <label class="block text-sm font-medium text-gray-700 mb-1">Mata Kuliah</label>
          <select v-model="createForm.course_id" class="w-full border rounded px-3 py-2 text-sm" required>
            <option value="">Pilih mata kuliah...</option>
            <option v-for="c in block.block_courses" :key="c.course.id" :value="c.course.id">
              {{ c.course.name }}
            </option>
          </select>
        </div>
        <div class="mb-3">
          <label class="block text-sm font-medium text-gray-700 mb-1">Nama Rubrik</label>
          <input v-model="createForm.name" type="text" class="w-full border rounded px-3 py-2 text-sm" required />
        </div>
        <div class="mb-3">
          <label class="block text-sm font-medium text-gray-700 mb-1">Definisi (JSON)</label>
          <textarea v-model="definitionJson" rows="6" class="w-full border rounded px-3 py-2 text-sm font-mono text-xs"></textarea>
          <p v-if="jsonError" class="text-xs text-red-600 mt-1">{{ jsonError }}</p>
          <p v-for="(message, field) in createForm.errors" :key="field" class="text-xs text-red-600 mt-1">{{ message }}</p>
        </div>
        <button type="submit" :disabled="createForm.processing"
          class="bg-indigo-600 text-white px-4 py-2 rounded text-sm disabled:opacity-50">
          Simpan
        </button>
      </form>
    </div>

    <div class="bg-white rounded-lg shadow overflow-hidden">
      <table class="min-w-full divide-y divide-gray-200">
        <thead class="bg-gray-50">
          <tr>
            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Nama Rubrik</th>
            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Mata Kuliah</th>
            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Status</th>
            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Aksi</th>
          </tr>
        </thead>
        <tbody class="divide-y divide-gray-200">
          <tr v-if="!rubrics.length">
            <td colspan="4" class="px-6 py-4 text-sm text-gray-500 text-center">Belum ada rubrik.</td>
          </tr>
          <tr v-for="r in rubrics" :key="r.id">
            <td class="px-6 py-4 font-medium text-gray-900 text-sm">{{ r.name }}</td>
            <td class="px-6 py-4 text-sm text-gray-600">{{ r.course?.name }}</td>
            <td class="px-6 py-4">
              <span :class="r.is_active ? 'bg-green-100 text-green-700' : 'bg-gray-100 text-gray-600'"
                class="inline-flex items-center px-2 py-0.5 rounded text-xs font-medium">
                {{ r.is_active ? 'Aktif' : 'Tidak Aktif' }}
              </span>
            </td>
            <td class="px-6 py-4">
              <Link :href="route('rubrics.show', r.id)"
                class="text-indigo-600 hover:text-indigo-900 text-sm">Lihat</Link>
            </td>
          </tr>
        </tbody>
      </table>
    </div>
  </div>
</template>

<script setup>
import { ref } from 'vue'
import { Link, useForm } from '@inertiajs/vue3'

const props = defineProps({ block: Object, rubrics: Array, can: Object })

const showCreateForm = ref(false)
const jsonError      = ref('')
const definitionJson = ref(JSON.stringify({ criteria: [] }, null, 2))

const createForm = useForm({ course_id: '', name: '', definition: {} })

function createRubric() {
  jsonError.value = ''
  try {
    createForm.definition = JSON.parse(definitionJson.value)
  } catch (e) {
    jsonError.value = 'JSON tidak valid: ' + e.message
    return
  }
  createForm.post(route('rubrics.store', props.block.id), {
    onSuccess: () => { showCreateForm.value = false },
  })
}
</script>
