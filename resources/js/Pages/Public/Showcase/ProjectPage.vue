<template>
    <PublicLayout>
        <Head :title="project.title">
            <meta name="description" :content="project.showcase?.tagline ?? project.title" />
            <meta property="og:title" :content="project.title" />
            <meta property="og:description" :content="project.showcase?.tagline ?? project.title" />
            <meta property="og:type" content="article" />
            <meta v-if="project.showcase?.cover_image_url" property="og:image" :content="project.showcase.cover_image_url" />
            <meta name="twitter:card" content="summary_large_image" />
            <meta name="twitter:title" :content="project.title" />
            <meta name="twitter:description" :content="project.showcase?.tagline ?? project.title" />
        </Head>

        <div class="max-w-4xl mx-auto px-4 sm:px-6 lg:px-8 py-10">
            <!-- Cover -->
            <div v-if="project.showcase?.cover_image_url" class="rounded-2xl overflow-hidden mb-8 h-64">
                <img :src="project.showcase.cover_image_url" class="w-full h-full object-cover" :alt="project.title" />
            </div>

            <!-- Header -->
            <div class="flex items-start justify-between mb-4">
                <div>
                    <div class="flex items-center gap-2 mb-2">
                        <span v-if="project.visibility === 'featured'"
                            class="text-xs bg-yellow-100 text-yellow-700 px-2 py-0.5 rounded-full font-medium">
                            ⭐ Unggulan
                        </span>
                        <span class="text-xs text-gray-500">
                            {{ project.pbl_block?.study_program?.name }}
                            &middot;
                            {{ project.pbl_block?.academic_term?.name }}
                        </span>
                    </div>
                    <h1 class="text-3xl font-bold text-gray-900 mb-2">{{ project.title }}</h1>
                    <p v-if="project.showcase?.tagline" class="text-lg text-gray-500">
                        {{ project.showcase.tagline }}
                    </p>
                </div>
            </div>

            <!-- Stats & Clap button -->
            <div class="flex items-center gap-6 mb-8 pb-6 border-b border-gray-200">
                <div class="flex items-center gap-2 text-gray-600">
                    <span>👁</span>
                    <span class="text-sm">{{ project.showcase?.view_count ?? 0 }} tayangan</span>
                </div>
                <div class="flex items-center gap-2 text-gray-600">
                    <span>👏</span>
                    <span class="text-sm">{{ localClapTotal }} apresiasi</span>
                </div>
                <button
                    @click="clap"
                    :disabled="clapBusy"
                    class="ml-auto flex items-center gap-2 bg-indigo-600 text-white px-5 py-2 rounded-full font-medium hover:bg-indigo-700 disabled:opacity-50 transition"
                >
                    👏 Apresiasi {{ myClaps > 0 ? `(${myClaps})` : '' }}
                </button>
            </div>

            <!-- Story -->
            <div v-if="project.showcase?.story" class="prose max-w-none mb-10">
                <section v-if="project.showcase.story.problem" class="mb-6">
                    <h2 class="text-xl font-bold text-gray-800 mb-2">Masalah</h2>
                    <p class="text-gray-600">{{ project.showcase.story.problem }}</p>
                </section>
                <section v-if="project.showcase.story.solution" class="mb-6">
                    <h2 class="text-xl font-bold text-gray-800 mb-2">Solusi</h2>
                    <p class="text-gray-600">{{ project.showcase.story.solution }}</p>
                </section>
                <section v-if="project.showcase.story.impact" class="mb-6">
                    <h2 class="text-xl font-bold text-gray-800 mb-2">Dampak</h2>
                    <p class="text-gray-600">{{ project.showcase.story.impact }}</p>
                </section>
                <section v-if="project.showcase.story.tech_stack?.length" class="mb-6">
                    <h2 class="text-xl font-bold text-gray-800 mb-2">Teknologi</h2>
                    <div class="flex flex-wrap gap-2">
                        <span
                            v-for="tech in project.showcase.story.tech_stack"
                            :key="tech"
                            class="bg-gray-100 text-gray-700 text-sm px-3 py-1 rounded-full"
                        >{{ tech }}</span>
                    </div>
                </section>
            </div>

            <!-- Team -->
            <div v-if="project.teams?.length" class="mb-10">
                <h2 class="text-xl font-bold text-gray-800 mb-4">Tim</h2>
                <div class="flex flex-wrap gap-3">
                    <div
                        v-for="user in project.teams[0]?.users ?? []"
                        :key="user.id"
                        class="flex items-center gap-2 bg-white border border-gray-200 rounded-full px-4 py-2"
                    >
                        <div class="w-7 h-7 rounded-full bg-indigo-100 text-indigo-700 flex items-center justify-center text-xs font-bold">
                            {{ user.name.charAt(0).toUpperCase() }}
                        </div>
                        <span class="text-sm text-gray-700">{{ user.name }}</span>
                    </div>
                </div>
            </div>

            <!-- Follow (auth only) -->
            <div v-if="$page.props.auth?.user" class="mb-10">
                <form :action="route('projects.follow', project.id)" method="POST" @submit.prevent="toggleFollow">
                    <button
                        type="submit"
                        class="border border-indigo-600 text-indigo-600 px-5 py-2 rounded-full text-sm hover:bg-indigo-50 transition"
                    >
                        {{ isFollowing ? 'Berhenti Mengikuti' : '+ Ikuti Proyek Ini' }}
                    </button>
                </form>
            </div>

            <!-- Comments / Guestbook -->
            <div class="border-t border-gray-200 pt-8">
                <h2 class="text-xl font-bold text-gray-800 mb-6">Buku Tamu</h2>

                <!-- Comment form -->
                <form @submit.prevent="submitComment" class="mb-8 bg-white border border-gray-200 rounded-xl p-5">
                    <div v-if="!$page.props.auth?.user" class="mb-3">
                        <input
                            v-model="commentForm.visitor_name"
                            type="text"
                            placeholder="Nama Anda (opsional)"
                            class="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm"
                        />
                    </div>
                    <textarea
                        v-model="commentForm.body"
                        rows="3"
                        placeholder="Tulis komentar atau apresiasi..."
                        class="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm resize-none"
                        required
                    ></textarea>
                    <div class="flex justify-between items-center mt-3">
                        <p class="text-xs text-gray-400">Komentar akan muncul setelah dimoderasi.</p>
                        <button type="submit" class="bg-indigo-600 text-white px-4 py-2 rounded-lg text-sm hover:bg-indigo-700">
                            Kirim
                        </button>
                    </div>
                    <p v-if="commentSuccess" class="text-green-600 text-sm mt-2">{{ commentSuccess }}</p>
                </form>

                <!-- Approved comments -->
                <div v-if="comments.length" class="space-y-4">
                    <div
                        v-for="comment in comments"
                        :key="comment.id"
                        class="bg-white border border-gray-100 rounded-xl p-4"
                    >
                        <div class="flex items-center gap-2 mb-2">
                            <div class="w-7 h-7 rounded-full bg-gray-200 flex items-center justify-center text-xs font-bold text-gray-600">
                                {{ (comment.visitor_name ?? comment.user?.name ?? 'A').charAt(0).toUpperCase() }}
                            </div>
                            <span class="text-sm font-medium text-gray-700">
                                {{ comment.visitor_name ?? comment.user?.name ?? 'Anonymous' }}
                            </span>
                            <span class="text-xs text-gray-400 ml-auto">
                                {{ new Date(comment.created_at).toLocaleDateString('id-ID') }}
                            </span>
                        </div>
                        <p class="text-sm text-gray-600">{{ comment.body }}</p>
                    </div>
                </div>
                <div v-else class="text-center py-10 text-gray-400 text-sm">
                    Belum ada komentar. Jadilah yang pertama!
                </div>
            </div>
        </div>
    </PublicLayout>
</template>

<script setup>
import { ref } from 'vue';
import { Head, router, usePage } from '@inertiajs/vue3';
import PublicLayout from '@/Layouts/PublicLayout.vue';
import axios from 'axios';

const props = defineProps({
    project: Object,
    comments: Array,
    myClaps: { type: Number, default: 0 },
});

const page = usePage();

const localClapTotal = ref(props.project.showcase?.clap_count ?? 0);
const myClaps        = ref(props.myClaps ?? 0);
const clapBusy       = ref(false);
const isFollowing    = ref(false);

const commentForm    = ref({ body: '', visitor_name: '' });
const commentSuccess = ref('');

async function clap() {
    if (clapBusy.value) return;
    clapBusy.value = true;
    try {
        const res = await axios.post(route('showcase.clap', props.project.id), {}, {
            headers: { 'X-CSRF-TOKEN': page.props.csrf_token ?? document.querySelector('meta[name=csrf-token]')?.content },
        });
        localClapTotal.value = res.data.total ?? localClapTotal.value + 1;
        myClaps.value        = res.data.clap_count ?? myClaps.value + 1;
    } catch {
        // silent
    } finally {
        clapBusy.value = false;
    }
}

function toggleFollow() {
    if (isFollowing.value) {
        router.delete(route('projects.unfollow', props.project.id), { preserveState: true });
        isFollowing.value = false;
    } else {
        router.post(route('projects.follow', props.project.id), {}, { preserveState: true });
        isFollowing.value = true;
    }
}

function submitComment() {
    router.post(
        route('showcase.comments.store', props.project.id),
        { body: commentForm.value.body, visitor_name: commentForm.value.visitor_name },
        {
            preserveState: true,
            onSuccess: () => {
                commentForm.value.body         = '';
                commentForm.value.visitor_name = '';
                commentSuccess.value = 'Terima kasih! Komentar Anda sedang menunggu moderasi.';
                setTimeout(() => { commentSuccess.value = ''; }, 5000);
            },
        }
    );
}
</script>
