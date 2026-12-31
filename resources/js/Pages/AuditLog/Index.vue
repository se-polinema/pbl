<template>
    <Head title="Audit Log" />
    <AuthenticatedLayout>
        <template #header>
            <h2 class="text-xl font-semibold text-gray-800">Audit Log</h2>
        </template>

        <div class="py-8 max-w-5xl mx-auto px-4 sm:px-6 lg:px-8">

            <!-- Filters -->
            <form @submit.prevent="applyFilters"
                class="bg-white rounded-xl shadow p-4 mb-6 grid grid-cols-2 sm:grid-cols-4 gap-3">
                <div>
                    <label class="text-xs text-gray-500 block mb-1">Causer ID</label>
                    <input v-model="form.causer_id" type="number"
                        class="w-full border border-gray-300 rounded-md px-3 py-1.5 text-sm focus:ring-2 focus:ring-indigo-500 focus:outline-none"
                        placeholder="User ID" />
                </div>
                <div>
                    <label class="text-xs text-gray-500 block mb-1">Tipe Model</label>
                    <input v-model="form.subject_type"
                        class="w-full border border-gray-300 rounded-md px-3 py-1.5 text-sm focus:ring-2 focus:ring-indigo-500 focus:outline-none"
                        placeholder="cth: Project, Team" />
                </div>
                <div>
                    <label class="text-xs text-gray-500 block mb-1">Dari Tanggal</label>
                    <input v-model="form.date_from" type="date"
                        class="w-full border border-gray-300 rounded-md px-3 py-1.5 text-sm focus:ring-2 focus:ring-indigo-500 focus:outline-none" />
                </div>
                <div>
                    <label class="text-xs text-gray-500 block mb-1">Sampai Tanggal</label>
                    <input v-model="form.date_to" type="date"
                        class="w-full border border-gray-300 rounded-md px-3 py-1.5 text-sm focus:ring-2 focus:ring-indigo-500 focus:outline-none" />
                </div>
                <div class="col-span-2 sm:col-span-4 flex gap-2 justify-end">
                    <button type="button" @click="clearFilters"
                        class="text-sm text-gray-500 px-3 py-1.5 border border-gray-300 rounded-md hover:bg-gray-50">
                        Reset
                    </button>
                    <button type="submit"
                        class="text-sm bg-indigo-600 text-white px-4 py-1.5 rounded-md hover:bg-indigo-700">
                        Filter
                    </button>
                </div>
            </form>

            <!-- Log table -->
            <div class="bg-white rounded-xl shadow overflow-hidden">
                <div v-if="logs.data.length === 0" class="text-center text-gray-400 py-12 text-sm">
                    Tidak ada log ditemukan.
                </div>
                <table v-else class="min-w-full divide-y divide-gray-200 text-sm">
                    <thead class="bg-gray-50">
                        <tr>
                            <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Waktu</th>
                            <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Pelaku</th>
                            <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Aksi</th>
                            <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Model</th>
                            <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">ID</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100">
                        <tr v-for="log in logs.data" :key="log.id" class="hover:bg-gray-50">
                            <td class="px-4 py-3 text-gray-500 whitespace-nowrap">{{ formatDate(log.created_at) }}</td>
                            <td class="px-4 py-3 font-medium text-gray-800">{{ log.causer?.name ?? '—' }}</td>
                            <td class="px-4 py-3 text-gray-700">{{ log.description }}</td>
                            <td class="px-4 py-3 text-gray-500">{{ shortType(log.subject_type) }}</td>
                            <td class="px-4 py-3 text-gray-400">{{ log.subject_id ?? '—' }}</td>
                        </tr>
                    </tbody>
                </table>
            </div>

            <!-- Pagination -->
            <div v-if="logs.links?.length > 3" class="flex flex-wrap gap-1 mt-4">
                <Link v-for="link in logs.links" :key="link.label"
                    :href="link.url || '#'"
                    class="px-3 py-1 border rounded text-sm"
                    :class="link.active ? 'bg-indigo-600 text-white border-indigo-600' : 'text-gray-600 hover:bg-gray-50'">{{ paginationLabel(link.label) }}</Link>
            </div>

        </div>
    </AuthenticatedLayout>
</template>

<script setup>
import { paginationLabel } from '@/lib/paginationLabel';
import { ref } from 'vue'
import { Head, Link, router } from '@inertiajs/vue3'
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue'

const props = defineProps({
    logs:    Object,
    filters: Object,
})

const form = ref({ ...props.filters })

const applyFilters = () => {
    router.get(route('audit-log.index'), form.value, { preserveScroll: true })
}

const clearFilters = () => {
    form.value = { causer_id: '', subject_type: '', date_from: '', date_to: '' }
    applyFilters()
}

const formatDate = (d) => new Date(d).toLocaleString('id-ID', { dateStyle: 'short', timeStyle: 'short' })
const shortType  = (t) => t ? t.split('\\').pop() : '—'
</script>
