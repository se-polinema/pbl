<template>
    <PublicLayout>
        <Head :title="project.title">
            <meta name="description" :content="project.showcase?.tagline ?? project.title" />
            <meta property="og:title" :content="project.title" />
            <meta property="og:description" :content="project.showcase?.tagline ?? project.title" />
            <meta property="og:type" content="article" />
            <meta v-if="coverImage" property="og:image" :content="coverImage" />
            <meta name="twitter:card" content="summary_large_image" />
            <meta name="twitter:title" :content="project.title" />
            <meta name="twitter:description" :content="project.showcase?.tagline ?? project.title" />
        </Head>

        <div class="max-w-4xl mx-auto px-4 sm:px-6 lg:px-8 py-10">
            <!-- Cover -->
            <div v-if="coverImage" class="rounded-2xl overflow-hidden mb-8 h-64">
                <img :src="coverImage" class="w-full h-full object-cover" :alt="project.title" />
            </div>

            <!-- Header -->
            <div class="flex items-start justify-between mb-4">
                <div>
                    <div class="flex items-center gap-2 mb-2">
                        <span v-if="project.visibility === 'featured'"
                            class="text-xs bg-warning-subtle text-warning-text px-2 py-0.5 rounded-full font-medium">
                            ⭐ Unggulan
                        </span>
                        <span class="text-xs text-muted">
                            {{ project.pbl_block?.study_program?.name }}
                            &middot;
                            {{ project.pbl_block?.academic_term?.name }}
                        </span>
                    </div>
                    <h1 class="text-3xl font-bold text-text mb-2">{{ project.title }}</h1>
                    <p v-if="project.showcase?.tagline" class="text-lg text-muted">
                        {{ project.showcase.tagline }}
                    </p>
                </div>
            </div>

            <!-- Stats & Clap button -->
            <div class="flex items-center gap-6 mb-8 pb-6 border-b border-border">
                <div class="flex items-center gap-2 text-muted">
                    <span>👁</span>
                    <span class="text-sm">{{ project.showcase?.view_count ?? 0 }} tayangan</span>
                </div>
                <div class="flex items-center gap-2 text-muted">
                    <span>👏</span>
                    <span class="text-sm">{{ localClapTotal }} apresiasi</span>
                </div>
                <button
                    @click="clap"
                    :disabled="clapBusy"
                    class="ml-auto flex items-center gap-2 bg-accent text-accent-contrast px-5 py-2 rounded-full font-medium hover:bg-accent-hover disabled:opacity-50 transition"
                >
                    👏 Apresiasi {{ myClaps > 0 ? `(${myClaps})` : '' }}
                </button>
            </div>

            <!-- Story -->
            <div v-if="project.showcase?.story" class="prose max-w-none mb-10">
                <section v-if="project.showcase.story.problem" class="mb-6">
                    <h2 class="text-xl font-bold text-text mb-2">Masalah</h2>
                    <p class="text-muted">{{ project.showcase.story.problem }}</p>
                </section>
                <section v-if="project.showcase.story.solution" class="mb-6">
                    <h2 class="text-xl font-bold text-text mb-2">Solusi</h2>
                    <p class="text-muted">{{ project.showcase.story.solution }}</p>
                </section>
                <section v-if="project.showcase.story.impact" class="mb-6">
                    <h2 class="text-xl font-bold text-text mb-2">Dampak</h2>
                    <p class="text-muted">{{ project.showcase.story.impact }}</p>
                </section>
                <section v-if="project.showcase.story.tech_stack?.length" class="mb-6">
                    <h2 class="text-xl font-bold text-text mb-2">Teknologi</h2>
                    <div class="flex flex-wrap gap-2">
                        <span
                            v-for="tech in project.showcase.story.tech_stack"
                            :key="tech"
                            class="bg-surface-sunken text-text text-sm px-3 py-1 rounded-full"
                        >{{ tech }}</span>
                    </div>
                </section>
            </div>

            <!-- Team -->
            <div v-if="project.teams?.length" class="mb-10">
                <h2 class="text-xl font-bold text-text mb-4">Tim</h2>
                <div class="flex flex-wrap gap-3">
                    <div
                        v-for="user in project.teams[0]?.users ?? []"
                        :key="user.id"
                        class="flex items-center gap-2 bg-surface border border-border rounded-full px-4 py-2"
                    >
                        <div class="w-7 h-7 rounded-full bg-accent-subtle text-accent flex items-center justify-center text-xs font-bold">
                            {{ user.name.charAt(0).toUpperCase() }}
                        </div>
                        <span class="text-sm text-text">{{ user.name }}</span>
                    </div>
                </div>
            </div>

            <!-- Follow (auth only) -->
            <div v-if="$page.props.auth?.user" class="mb-10">
                <form :action="route('projects.follow', project.id)" method="POST" @submit.prevent="toggleFollow">
                    <button
                        type="submit"
                        class="border border-accent text-accent px-5 py-2 rounded-full text-sm hover:bg-accent-subtle transition"
                    >
                        {{ isFollowing ? 'Berhenti Mengikuti' : '+ Ikuti Proyek Ini' }}
                    </button>
                </form>
            </div>

            <!-- Comments / Guestbook -->
            <div class="border-t border-border pt-8">
                <h2 class="text-xl font-bold text-text mb-6">Buku Tamu</h2>

                <!-- Comment form -->
                <form v-if="$page.props.auth?.user" @submit.prevent="submitComment" class="mb-8 bg-surface border border-border rounded-xl p-5">
                    <textarea
                        v-model="commentForm.body"
                        rows="3"
                        placeholder="Tulis komentar atau apresiasi..."
                        class="w-full border border-border-strong rounded-lg px-3 py-2 text-sm resize-none"
                        required
                    ></textarea>
                    <div class="flex justify-between items-center mt-3">
                        <p class="text-xs text-muted">Komentar akan muncul setelah dimoderasi.</p>
                        <button type="submit" class="bg-accent text-accent-contrast px-4 py-2 rounded-lg text-sm hover:bg-accent-hover">
                            Kirim
                        </button>
                    </div>
                    <p v-if="commentSuccess" class="text-success-text text-sm mt-2">{{ commentSuccess }}</p>
                </form>

                <p v-else class="mb-8 text-sm text-muted">
                    <Link :href="route('login')" class="text-accent hover:underline">Masuk</Link> untuk menulis komentar.
                </p>

                <!-- Approved comments -->
                <div v-if="comments.length" class="space-y-4">
                    <div
                        v-for="comment in comments"
                        :key="comment.id"
                        class="bg-surface border border-border rounded-xl p-4"
                    >
                        <div class="flex items-center gap-2 mb-2">
                            <div class="w-7 h-7 rounded-full bg-surface-sunken flex items-center justify-center text-xs font-bold text-muted">
                                {{ (comment.visitor_name ?? comment.user?.name ?? 'A').charAt(0).toUpperCase() }}
                            </div>
                            <span class="text-sm font-medium text-text">
                                {{ comment.visitor_name ?? comment.user?.name ?? 'Anonymous' }}
                            </span>
                            <span class="text-xs text-muted ml-auto">
                                {{ new Date(comment.created_at).toLocaleDateString('id-ID') }}
                            </span>
                        </div>
                        <p class="text-sm text-muted">{{ comment.body }}</p>
                    </div>
                </div>
                <div v-else class="text-center py-10 text-muted text-sm">
                    Belum ada komentar. Jadilah yang pertama!
                </div>
            </div>
        </div>
    </PublicLayout>
</template>

<script setup>
import { safeHref } from '@/lib/safeHref';
import { ref } from 'vue';
import { Head, Link, router, usePage } from '@inertiajs/vue3';
import PublicLayout from '@/Layouts/PublicLayout.vue';
import axios from 'axios';

const props = defineProps({
    project: Object,
    comments: Array,
    myClaps: { type: Number, default: 0 },
});

const page       = usePage();
const coverImage = safeHref(props.project.showcase?.cover_image_url);

const localClapTotal = ref(props.project.showcase?.clap_count ?? 0);
const myClaps        = ref(props.myClaps ?? 0);
const clapBusy       = ref(false);
const isFollowing    = ref(false);

const commentForm    = ref({ body: '' });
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
        { body: commentForm.value.body },
        {
            preserveState: true,
            onSuccess: () => {
                commentForm.value.body = '';
                commentSuccess.value = 'Terima kasih! Komentar Anda sedang menunggu moderasi.';
                setTimeout(() => { commentSuccess.value = ''; }, 5000);
            },
        }
    );
}
</script>
