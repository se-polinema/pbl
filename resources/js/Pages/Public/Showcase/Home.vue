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
        <section class="bg-accent text-accent-contrast dark:bg-accent-subtle dark:text-text py-20 px-4">
            <div class="max-w-4xl mx-auto text-center">
                <h1 class="text-4xl font-bold mb-4">Inovasi Mahasiswa Jurusan TI</h1>
                <p class="text-lg mb-8">
                    Temukan proyek-proyek PBL terbaik dari Teknik Informatika dan Sistem Informasi Bisnis.
                </p>
                <div class="flex justify-center gap-6 text-sm">
                    <div>
                        <div class="text-3xl font-bold">{{ stats.total_projects }}</div>
                        <div>Proyek</div>
                    </div>
                    <div>
                        <div class="text-3xl font-bold">{{ stats.total_claps.toLocaleString() }}</div>
                        <div>Apresiasi</div>
                    </div>
                    <div>
                        <div class="text-3xl font-bold">{{ stats.total_views.toLocaleString() }}</div>
                        <div>Tayangan</div>
                    </div>
                </div>
            </div>
        </section>

        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-12">

            <!-- Featured Projects -->
            <section v-if="featured.length" class="mb-14">
                <h2 class="text-2xl font-bold text-text mb-6">Proyek Unggulan</h2>
                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-6">
                    <ProjectCard v-for="project in featured" :key="project.id" :project="project" />
                </div>
            </section>

            <!-- Trending Projects -->
            <section v-if="trending.length">
                <div class="flex items-center justify-between mb-6">
                    <h2 class="text-2xl font-bold text-text">Trending</h2>
                    <Link :href="route('showcase.browse')" class="text-sm text-accent hover:underline">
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
import ProjectCard from '@/Components/Showcase/ProjectCard.vue';

const props = defineProps({
    featured: Array,
    trending: Array,
    stats: Object,
});
</script>
