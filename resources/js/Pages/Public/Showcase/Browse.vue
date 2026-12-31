<template>
    <PublicLayout>
        <Head title="Browse Proyek PBL" />

        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-10">
            <h1 class="text-3xl font-bold text-gray-800 mb-8">Browse Proyek PBL</h1>

            <!-- Filters -->
            <div class="bg-white rounded-xl border border-gray-200 p-4 mb-8 flex flex-wrap gap-4 items-end">
                <div class="flex-1 min-w-48">
                    <label class="block text-xs font-medium text-gray-600 mb-1">Cari</label>
                    <input
                        v-model="form.search"
                        type="text"
                        placeholder="Nama proyek..."
                        class="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm focus:ring-2 focus:ring-indigo-500 focus:border-transparent"
                        @keydown.enter="applyFilters"
                    />
                </div>
                <div class="min-w-36">
                    <label class="block text-xs font-medium text-gray-600 mb-1">Program Studi</label>
                    <select
                        v-model="form.program_id"
                        class="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm"
                        @change="applyFilters"
                    >
                        <option value="">Semua</option>
                        <option v-for="p in programs" :key="p.id" :value="p.id">{{ p.code }}</option>
                    </select>
                </div>
                <div class="min-w-36">
                    <label class="block text-xs font-medium text-gray-600 mb-1">Urutkan</label>
                    <select
                        v-model="form.sort"
                        class="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm"
                        @change="applyFilters"
                    >
                        <option value="claps">Terpopuler</option>
                        <option value="views">Banyak Dilihat</option>
                        <option value="newest">Terbaru</option>
                    </select>
                </div>
                <button
                    @click="applyFilters"
                    class="bg-indigo-600 text-white px-4 py-2 rounded-lg text-sm hover:bg-indigo-700"
                >
                    Cari
                </button>
            </div>

            <!-- Results -->
            <div v-if="projects.data.length" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4 gap-6">
                <a
                    v-for="project in projects.data"
                    :key="project.id"
                    :href="route('showcase.show', project.slug)"
                    class="bg-white rounded-xl shadow-sm border border-gray-100 hover:shadow-md transition overflow-hidden block"
                >
                    <div class="h-36 bg-gradient-to-br from-indigo-50 to-purple-50 flex items-center justify-center overflow-hidden">
                        <img
                            v-if="safeHref(project.showcase?.cover_image_url)"
                            :src="safeHref(project.showcase.cover_image_url)"
                            class="w-full h-full object-cover"
                            :alt="project.title"
                        />
                        <span v-else class="text-3xl">🚀</span>
                    </div>
                    <div class="p-4">
                        <div class="flex items-center gap-2 mb-1">
                            <span v-if="project.visibility === 'featured'"
                                class="text-xs bg-yellow-100 text-yellow-700 px-2 py-0.5 rounded-full">Unggulan</span>
                            <span class="text-xs text-gray-400">{{ project.pbl_block?.study_program?.code }}</span>
                        </div>
                        <h3 class="font-semibold text-gray-800 text-sm line-clamp-2 mb-1">{{ project.title }}</h3>
                        <p v-if="project.showcase?.tagline" class="text-xs text-gray-500 line-clamp-2">
                            {{ project.showcase.tagline }}
                        </p>
                        <div class="flex gap-3 mt-3 text-xs text-gray-400">
                            <span>👏 {{ project.showcase?.clap_count ?? 0 }}</span>
                            <span>👁 {{ project.showcase?.view_count ?? 0 }}</span>
                        </div>
                    </div>
                </a>
            </div>

            <div v-else class="text-center py-20 text-gray-400">
                Tidak ada proyek yang ditemukan.
            </div>

            <!-- Pagination -->
            <div v-if="projects.last_page > 1" class="flex justify-center gap-2 mt-10">
                <a
                    v-for="link in projects.links"
                    :key="link.label"
                    :href="link.url"
                    :class="[
                        'px-3 py-1 rounded border text-sm',
                        link.active ? 'bg-indigo-600 text-white border-indigo-600' : 'text-gray-600 border-gray-300 hover:bg-gray-50',
                        !link.url ? 'opacity-40 pointer-events-none' : '',
                    ]">{{ paginationLabel(link.label) }}</a>
            </div>
        </div>
    </PublicLayout>
</template>

<script setup>
import { safeHref } from '@/lib/safeHref';
import { paginationLabel } from '@/lib/paginationLabel';
import { ref } from 'vue';
import { Head, router } from '@inertiajs/vue3';
import PublicLayout from '@/Layouts/PublicLayout.vue';

const props = defineProps({
    projects: Object,
    programs: Array,
    filters: Object,
});

const form = ref({
    search:     props.filters?.search ?? '',
    program_id: props.filters?.program_id ?? '',
    sort:       props.filters?.sort ?? 'claps',
});

function applyFilters() {
    router.get(route('showcase.browse'), form.value, { preserveState: true, replace: true });
}
</script>
