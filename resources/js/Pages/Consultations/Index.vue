<template>
  <Head title="Consultations" />
  <AuthenticatedLayout>
    <template #header>
      <h2 class="text-xl font-semibold text-gray-800">Bimbingan — {{ team.name }}</h2>
    </template>

    <div class="py-8 max-w-4xl mx-auto px-4 space-y-6">
      <!-- Schedule Form -->
      <div v-if="can.create" class="bg-white rounded-lg shadow p-6">
        <h3 class="font-semibold text-gray-700 mb-4">Schedule Consultation</h3>
        <form @submit.prevent="schedule" class="grid grid-cols-2 gap-4">
          <div>
            <label class="block text-sm font-medium text-gray-700">Milestone</label>
            <select v-model="form.milestone_id" class="mt-1 block w-full border-gray-300 rounded-md shadow-sm" required>
              <option value="">Select milestone</option>
              <option v-for="m in milestones" :key="m.id" :value="m.id">{{ m.label }}</option>
            </select>
          </div>
          <div>
            <label class="block text-sm font-medium text-gray-700">Scheduled At</label>
            <input v-model="form.scheduled_at" type="datetime-local" class="mt-1 block w-full border-gray-300 rounded-md shadow-sm" required />
          </div>
          <div v-if="lecturers.length" class="col-span-2">
            <label class="block text-sm font-medium text-gray-700">Lecturer</label>
            <select v-model="form.lecturer_id" class="mt-1 block w-full border-gray-300 rounded-md shadow-sm" required>
              <option value="">Select lecturer</option>
              <option v-for="l in lecturers" :key="l.id" :value="l.id">{{ l.name }}</option>
            </select>
            <p v-if="form.errors.lecturer_id" class="mt-1 text-sm text-red-600">{{ form.errors.lecturer_id }}</p>
          </div>
          <div class="col-span-2">
            <label class="block text-sm font-medium text-gray-700">Topic</label>
            <input v-model="form.topic" type="text" class="mt-1 block w-full border-gray-300 rounded-md shadow-sm" required />
          </div>
          <div class="col-span-2">
            <button type="submit" :disabled="form.processing" class="bg-blue-600 text-white px-4 py-2 rounded-md hover:bg-blue-700">
              Schedule
            </button>
          </div>
        </form>
      </div>

      <!-- Consultation List -->
      <div v-for="group in grouped" :key="group.status" class="bg-white rounded-lg shadow">
        <div class="px-4 py-3 border-b bg-gray-50">
          <h3 class="font-semibold text-gray-700 capitalize">{{ group.status }}</h3>
        </div>
        <div v-if="group.items.length === 0" class="p-4 text-sm text-gray-500">No consultations.</div>
        <div v-for="c in group.items" :key="c.id" class="p-4 border-b last:border-0">
          <div class="flex justify-between items-start">
            <div>
              <p class="font-medium text-gray-800">{{ c.topic }}</p>
              <p class="text-sm text-gray-500">{{ c.lecturer?.name }} · {{ formatDate(c.scheduled_at) }}</p>
              <p v-if="c.notes" class="mt-1 text-sm text-gray-600">{{ c.notes }}</p>
            </div>
            <div class="flex gap-2 ml-4">
              <button v-if="c.status === 'scheduled' && c.can.hold" @click="hold(c.id)"
                class="text-sm bg-green-600 text-white px-3 py-1 rounded hover:bg-green-700">Mark Held</button>
              <button v-if="c.status === 'scheduled' && c.can.cancel" @click="cancel(c.id)"
                class="text-sm bg-red-600 text-white px-3 py-1 rounded hover:bg-red-700">Cancel</button>
            </div>
          </div>
        </div>
      </div>
    </div>
  </AuthenticatedLayout>
</template>

<script setup>
import { computed } from 'vue'
import { Head, useForm, router } from '@inertiajs/vue3'
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue'

const props = defineProps({
  team: Object,
  consultations: Array,
  milestones: Array,
  lecturers: Array,
  can: Object,
})

const form = useForm({ milestone_id: '', scheduled_at: '', topic: '', lecturer_id: '' })

const schedule = () => {
  form.post(route('consultations.store', props.team.id), { onSuccess: () => form.reset() })
}

const hold = (id) => router.post(route('consultations.hold', id), { held_at: new Date().toISOString() })
const cancel = (id) => router.post(route('consultations.cancel', id))

const grouped = computed(() => {
  const groups = [
    { status: 'scheduled', items: [] },
    { status: 'held', items: [] },
    { status: 'cancelled', items: [] },
  ]
  for (const c of props.consultations) {
    const g = groups.find(g => g.status === c.status)
    if (g) g.items.push(c)
  }
  return groups
})

const formatDate = (d) => d ? new Date(d).toLocaleString('id-ID') : '—'
</script>
