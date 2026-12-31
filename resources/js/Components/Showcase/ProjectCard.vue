<script setup>
import { safeHref } from '@/lib/safeHref';
defineProps({
    project: { type: Object, required: true },
});
</script>

<template>
    <a :href="'/showcase/' + project.slug"
       class="bg-white rounded-xl shadow-sm border border-gray-100 hover:shadow-md transition overflow-hidden block">
        <div v-if="safeHref(project.showcase?.cover_image_url)" class="h-40 bg-gray-200 overflow-hidden">
            <img :src="safeHref(project.showcase?.cover_image_url)" class="w-full h-full object-cover" :alt="project.title" />
        </div>
        <div v-else class="h-40 bg-gradient-to-br from-indigo-100 to-purple-100 flex items-center justify-center">
            <span class="text-4xl">🚀</span>
        </div>
        <div class="p-4">
            <div class="flex items-center gap-2 mb-1">
                <span v-if="project.visibility === 'featured'"
                    class="text-xs bg-yellow-100 text-yellow-700 px-2 py-0.5 rounded-full font-medium">
                    Unggulan
                </span>
                <span class="text-xs text-gray-500">
                    {{ project.pbl_block?.study_program?.code }}
                </span>
            </div>
            <h3 class="font-semibold text-gray-800 mb-1 line-clamp-2">{{ project.title }}</h3>
            <p v-if="project.showcase?.tagline" class="text-sm text-gray-500 line-clamp-2">
                {{ project.showcase.tagline }}
            </p>
            <div class="flex items-center gap-4 mt-3 text-xs text-gray-400">
                <span>👏 {{ project.showcase?.clap_count ?? 0 }}</span>
                <span>👁 {{ project.showcase?.view_count ?? 0 }}</span>
            </div>
        </div>
    </a>
</template>
