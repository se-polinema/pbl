<template>
    <PublicLayout>
        <Head title="PBL Showcase — Inovasi Mahasiswa JTI Polinema">
            <meta name="description" content="Temukan proyek-proyek PBL terbaik dari Teknik Informatika dan Sistem Informasi Bisnis Polinema." />
            <meta property="og:title" content="PBL Showcase — Inovasi Mahasiswa JTI Polinema" />
            <meta property="og:description" content="Temukan proyek-proyek PBL terbaik dari Teknik Informatika dan Sistem Informasi Bisnis Polinema." />
            <meta property="og:type" content="website" />
            <meta name="twitter:card" content="summary" />
            <meta name="twitter:title" content="PBL Showcase — Inovasi Mahasiswa JTI Polinema" />
            <meta name="twitter:description" content="Temukan proyek-proyek PBL terbaik dari Teknik Informatika dan Sistem Informasi Bisnis Polinema." />
        </Head>

        <!-- Hero -->
        <section class="bg-indigo-600 text-white py-20 px-4">
            <div class="max-w-4xl mx-auto text-center">
                <h1 class="text-4xl font-bold mb-4">Inovasi Mahasiswa Jurusan TI</h1>
                <p class="text-indigo-200 text-lg mb-8">
                    Temukan proyek-proyek PBL terbaik dari Teknik Informatika dan Sistem Informasi Bisnis.
                </p>
                <div class="flex justify-center gap-6 text-sm">
                    <div>
                        <div class="text-3xl font-bold">{{ stats.total_projects }}</div>
                        <div class="text-indigo-300">Proyek</div>
                    </div>
                    <div>
                        <div class="text-3xl font-bold">{{ stats.total_claps.toLocaleString() }}</div>
                        <div class="text-indigo-300">Apresiasi</div>
                    </div>
                    <div>
                        <div class="text-3xl font-bold">{{ stats.total_views.toLocaleString() }}</div>
                        <div class="text-indigo-300">Tayangan</div>
                    </div>
                </div>
            </div>
        </section>

        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-12">

            <!-- Featured Projects -->
            <section v-if="featured.length" class="mb-14">
                <h2 class="text-2xl font-bold text-gray-800 mb-6">Proyek Unggulan</h2>
                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-6">
                    <ProjectCard v-for="project in featured" :key="project.id" :project="project" />
                </div>
            </section>

            <!-- Trending Projects -->
            <section v-if="trending.length">
                <div class="flex items-center justify-between mb-6">
                    <h2 class="text-2xl font-bold text-gray-800">Trending</h2>
                    <Link :href="route('showcase.browse')" class="text-sm text-indigo-600 hover:underline">
                        Lihat semua &rarr;
                    </Link>
                </div>
                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-6">
                    <ProjectCard v-for="project in trending" :key="project.id" :project="project" />
                </div>
            </section>
        </div>
    </PublicLayout>
</template>

<script setup>
import { Head, Link } from '@inertiajs/vue3';
import PublicLayout from '@/Layouts/PublicLayout.vue';

const props = defineProps({
    featured: Array,
    trending: Array,
    stats: Object,
});

// Inline card component
const ProjectCard = {
    props: ['project'],
    template: `
        <a :href="'/showcase/' + project.slug"
           class="bg-white rounded-xl shadow-sm border border-gray-100 hover:shadow-md transition overflow-hidden block">
            <div v-if="project.showcase?.cover_image_url" class="h-40 bg-gray-200 overflow-hidden">
                <img :src="project.showcase.cover_image_url" class="w-full h-full object-cover" :alt="project.title" />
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
    `,
};
</script>
