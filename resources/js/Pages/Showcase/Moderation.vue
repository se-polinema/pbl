<template>
    <AuthenticatedLayout>
        <Head title="Moderasi Komentar Showcase" />

        <div class="max-w-4xl mx-auto px-4 py-8">
            <h1 class="text-2xl font-bold text-text mb-6">Moderasi Komentar</h1>

            <div v-if="comments.data.length" class="space-y-4">
                <div
                    v-for="comment in comments.data"
                    :key="comment.id"
                    class="bg-surface rounded-xl border border-border p-5"
                >
                    <div class="flex items-start justify-between gap-4">
                        <div class="flex-1">
                            <div class="flex items-center gap-3 mb-2">
                                <span class="font-medium text-text">
                                    {{ comment.visitor_name ?? comment.user?.name ?? 'Anonymous' }}
                                </span>
                                <span class="text-xs text-muted">
                                    {{ new Date(comment.created_at).toLocaleString('id-ID') }}
                                </span>
                            </div>
                            <p class="text-muted text-sm mb-2">{{ comment.body }}</p>
                            <p class="text-xs text-accent">
                                Proyek: {{ comment.project?.title }}
                            </p>
                        </div>
                        <div class="flex gap-2">
                            <button
                                @click="approve(comment.id)"
                                class="bg-success-subtle text-success-text px-3 py-1.5 rounded-lg text-sm hover:bg-success-subtle font-medium"
                            >
                                Setujui
                            </button>
                            <button
                                @click="reject(comment.id)"
                                class="bg-danger-subtle text-danger-text px-3 py-1.5 rounded-lg text-sm hover:bg-danger-subtle font-medium"
                            >
                                Tolak
                            </button>
                        </div>
                    </div>
                </div>
            </div>

            <div v-else class="text-center py-20 text-muted">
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
                        link.active ? 'bg-accent text-accent-contrast border-accent' : 'text-muted border-border-strong',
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
