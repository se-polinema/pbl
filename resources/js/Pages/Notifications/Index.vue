<template>
  <Head title="Notifications" />
  <AuthenticatedLayout>
    <template #header>
      <div class="flex items-center justify-between">
        <h2 class="text-xl font-semibold text-gray-800">Notifications</h2>
        <button v-if="unread_count > 0" @click="markAll"
          class="text-sm text-blue-600 hover:underline">Mark all as read</button>
      </div>
    </template>

    <div class="py-8 max-w-3xl mx-auto px-4 space-y-2">
      <div v-if="notifications.data.length === 0" class="text-center text-gray-500 py-12">
        No notifications.
      </div>

      <div v-for="n in notifications.data" :key="n.id"
        :class="n.read_at ? 'bg-white' : 'bg-blue-50 border-l-4 border-blue-500'"
        class="rounded-lg shadow p-4 flex items-start justify-between gap-4">
        <div>
          <p class="text-sm font-medium text-gray-800">{{ n.data.message }}</p>
          <p class="text-xs text-gray-400 mt-1">{{ formatDate(n.created_at) }}</p>
          <Link v-if="n.data.href" :href="n.data.href" class="focus-ring mt-1 inline-flex items-center rounded text-sm font-semibold text-accent underline-offset-2 hover:underline touch:min-h-11">Open</Link>
        </div>
        <button v-if="!n.read_at" @click="markRead(n.id)"
          class="text-xs text-blue-600 hover:underline whitespace-nowrap">Mark read</button>
      </div>

      <!-- Pagination -->
      <div v-if="notifications.links?.length > 3" class="flex gap-1 pt-2">
        <Link v-for="link in notifications.links" :key="link.label" :href="link.url || '#'"
          class="px-3 py-1 border rounded text-sm" :class="link.active ? 'bg-blue-600 text-white' : 'text-gray-600'">{{ paginationLabel(link.label) }}</Link>
      </div>
    </div>
  </AuthenticatedLayout>
</template>

<script setup>
import { paginationLabel } from '@/lib/paginationLabel';
import { Head, Link, router } from '@inertiajs/vue3'
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue'

defineProps({
  notifications: Object,
  unread_count: Number,
})

const markRead = (id) => router.post(route('notifications.read', id))
const markAll = () => router.post(route('notifications.read-all'))
const formatDate = (d) => new Date(d).toLocaleString('id-ID')
</script>
