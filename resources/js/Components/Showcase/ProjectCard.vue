<script setup>
import { safeHref } from '@/lib/safeHref';
defineProps({
    project: { type: Object, required: true },
});
</script>

<template>
    <a :href="'/showcase/' + project.slug"
       class="bg-surface rounded-xl shadow-sm border border-border hover:shadow-md transition overflow-hidden block">
        <div v-if="safeHref(project.showcase?.cover_image_url)" class="h-40 bg-surface-sunken overflow-hidden">
            <img :src="safeHref(project.showcase?.cover_image_url)" class="w-full h-full object-cover" :alt="project.title" />
        </div>
        <div v-else class="h-40 bg-accent-subtle flex items-center justify-center">
            <span class="text-4xl">🚀</span>
        </div>
        <div class="p-4">
            <div class="flex items-center gap-2 mb-1">
                <span v-if="project.visibility === 'featured'"
                    class="text-xs bg-warning-subtle text-warning-text px-2 py-0.5 rounded-full font-medium">
                    Unggulan
                </span>
                <span class="text-xs text-muted">
                    {{ project.pbl_block?.study_program?.code }}
                </span>
            </div>
            <h3 class="font-semibold text-text mb-1 line-clamp-2">{{ project.title }}</h3>
            <p v-if="project.showcase?.tagline" class="text-sm text-muted line-clamp-2">
                {{ project.showcase.tagline }}
            </p>
            <div class="flex items-center gap-4 mt-3 text-xs text-muted">
                <span>👏 {{ project.showcase?.clap_count ?? 0 }}</span>
                <span>👁 {{ project.showcase?.view_count ?? 0 }}</span>
            </div>
        </div>
    </a>
</template>
