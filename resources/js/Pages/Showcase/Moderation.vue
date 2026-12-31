<template>
    <AuthenticatedLayout>
        <Head title="Moderasi Komentar Showcase" />

        <div class="max-w-4xl mx-auto px-4 py-8">
            <h1 class="text-2xl font-bold text-gray-800 mb-6">Moderasi Komentar</h1>

            <div v-if="comments.data.length" class="space-y-4">
                <div
                    v-for="comment in comments.data"
                    :key="comment.id"
                    class="bg-white rounded-xl border border-gray-200 p-5"
                >
                    <div class="flex items-start justify-between gap-4">
                        <div class="flex-1">
                            <div class="flex items-center gap-3 mb-2">
                                <span class="font-medium text-gray-800">
                                    {{ comment.visitor_name ?? comment.user?.name ?? 'Anonymous' }}
                                </span>
                                <span class="text-xs text-gray-400">
                                    {{ new Date(comment.created_at).toLocaleString('id-ID') }}
                                </span>
                            </div>
                            <p class="text-gray-600 text-sm mb-2">{{ comment.body }}</p>
                            <p class="text-xs text-indigo-600">
                                Proyek: {{ comment.project?.title }}
                            </p>
                        </div>
                        <div class="flex gap-2">
                            <button
                                @click="approve(comment.id)"
                                class="bg-green-100 text-green-700 px-3 py-1.5 rounded-lg text-sm hover:bg-green-200 font-medium"
                            >
                                Setujui
                            </button>
                            <button
                                @click="reject(comment.id)"
                                class="bg-red-100 text-red-700 px-3 py-1.5 rounded-lg text-sm hover:bg-red-200 font-medium"
                            >
                                Tolak
                            </button>
                        </div>
                    </div>
                </div>
            </div>

            <div v-else class="text-center py-20 text-gray-400">
                Tidak ada komentar yang menunggu moderasi.
            </div>

            <!-- Pagination -->
            <div v-if="comments.last_page > 1" class="flex justify-center gap-2 mt-8">
                <a
                    v-for="link in comments.links"
                    :key="link.label"
                    :href="link.url"
                    :class="[
                        'px-3 py-1 rounded border text-sm',
                        link.active ? 'bg-indigo-600 text-white border-indigo-600' : 'text-gray-600 border-gray-300',
                        !link.url ? 'opacity-40 pointer-events-none' : '',
                    ]">{{ paginationLabel(link.label) }}</a>
            </div>
        </div>
    </AuthenticatedLayout>
</template>

<script setup>
import { paginationLabel } from '@/lib/paginationLabel';
import { Head, router } from '@inertiajs/vue3';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';

const props = defineProps({
    comments: Object,
});

function approve(id) {
    router.post(route('showcase.comments.approve', id), {}, { preserveScroll: true });
}

function reject(id) {
    router.post(route('showcase.comments.reject', id), {}, { preserveScroll: true });
}
</script>
