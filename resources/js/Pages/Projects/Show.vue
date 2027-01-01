<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head, Link, useForm } from '@inertiajs/vue3';
import { Alert, Button, Panel } from '@/Components/ui';

defineProps({
    project: Object,
    can: Object,
    revisions: { type: Array, default: () => [] },
});

const reviewForm = useForm({ reviewer_notes: '' });

function approve(proposalId) {
    reviewForm.post(route('proposals.approve', proposalId), {
        onSuccess: () => reviewForm.reset(),
    });
}

function reject(proposalId) {
    reviewForm.post(route('proposals.reject', proposalId), {
        onSuccess: () => reviewForm.reset(),
    });
}
</script>

<template>
    <Head :title="project.title" />

    <AuthenticatedLayout>
        <template #header>
            <div class="flex items-center gap-4">
                <Link :href="route('projects.index')" class="text-sm text-muted hover:text-text">← Projects</Link>
                <h2 class="text-xl font-semibold leading-tight text-text">{{ project.title }}</h2>
                <span class="rounded-full px-2 py-0.5 text-xs font-medium"
                    :class="{
                        'bg-info-subtle text-info-text': project.status === 'proposed',
                        'bg-success-subtle text-success-text': project.status === 'approved' || project.status === 'active',
                        'bg-danger-subtle text-danger-text': project.status === 'rejected',
                        'bg-surface-sunken text-text': ['draft', 'completed'].includes(project.status),
                        'bg-warning-subtle text-warning-text': project.status === 'reviewing',
                    }"
                >
                    {{ project.status }}
                </span>
            </div>
        </template>

        <div class="py-12">
            <div class="mx-auto max-w-4xl space-y-6 sm:px-6 lg:px-8">

                <Alert v-if="can.revise" tone="warning" title="A revision was requested">
                    <p class="whitespace-pre-line break-words">{{ project.latest_proposal.reviewer_notes }}</p>
                    <Button :as="Link" :href="route('projects.revise', project.id)" variant="primary" class="mt-2">Edit and resubmit</Button>
                </Alert>

                <Panel v-if="revisions.length" title="Revision asked for before">
                    <ul class="space-y-2 text-sm">
                        <li v-for="(revision, i) in revisions" :key="i">
                            <p class="text-xs text-muted">{{ revision.date }}</p>
                            <p class="whitespace-pre-line break-words text-text">{{ revision.notes }}</p>
                        </li>
                    </ul>
                </Panel>

                <!-- Project Info -->
                <div class="overflow-hidden bg-surface shadow-sm sm:rounded-lg">
                    <div class="p-6">
                        <dl class="grid grid-cols-2 gap-4 text-sm md:grid-cols-3">
                            <div><dt class="font-medium text-muted">Block</dt><dd>{{ project.pbl_block?.name }}</dd></div>
                            <div><dt class="font-medium text-muted">Type</dt><dd>{{ project.type }}</dd></div>
                            <div><dt class="font-medium text-muted">Sharing</dt><dd>{{ project.sharing_mode }}</dd></div>
                            <div><dt class="font-medium text-muted">Max Team Size</dt><dd>{{ project.max_team_size }}</dd></div>
                            <div><dt class="font-medium text-muted">Proposed By</dt><dd>{{ project.proposed_by?.name }}</dd></div>
                            <div v-if="project.mentor"><dt class="font-medium text-muted">Mentor</dt><dd>{{ project.mentor?.name }}</dd></div>
                        </dl>
                        <p v-if="project.description" class="mt-4 text-sm text-text">{{ project.description }}</p>
                    </div>
                </div>

                <!-- Bundled Courses -->
                <div class="overflow-hidden bg-surface shadow-sm sm:rounded-lg">
                    <div class="border-b px-6 py-4">
                        <h3 class="font-medium">Bundled Courses</h3>
                    </div>
                    <ul class="divide-y">
                        <li v-for="pc in project.project_courses" :key="pc.id" class="px-6 py-3 text-sm">
                            {{ pc.course?.code }} – {{ pc.course?.name }}
                        </li>
                    </ul>
                </div>

                <!-- Latest Proposal -->
                <div v-if="project.latest_proposal" class="overflow-hidden bg-surface shadow-sm sm:rounded-lg">
                    <div class="border-b px-6 py-4">
                        <h3 class="font-medium">Proposal</h3>
                    </div>
                    <div class="p-6 space-y-4">
                        <div class="text-sm">
                            <span class="font-medium">Status: </span>
                            <span class="rounded-full px-2"
                                :class="{
                                    'bg-success-subtle text-success-text': project.latest_proposal.status === 'approved',
                                    'bg-danger-subtle text-danger-text': project.latest_proposal.status === 'rejected',
                                    'bg-warning-subtle text-warning-text': project.latest_proposal.status === 'under_review',
                                    'bg-info-subtle text-info-text': project.latest_proposal.status === 'submitted',
                                }"
                            >
                                {{ project.latest_proposal.status }}
                            </span>
                        </div>
                        <div v-if="project.latest_proposal.problem_statement">
                            <p class="text-xs font-medium uppercase text-muted">Problem Statement</p>
                            <p class="mt-1 text-sm text-text">{{ project.latest_proposal.problem_statement }}</p>
                        </div>
                        <div v-if="project.latest_proposal.expected_outcome">
                            <p class="text-xs font-medium uppercase text-muted">Expected Outcome</p>
                            <p class="mt-1 text-sm text-text">{{ project.latest_proposal.expected_outcome }}</p>
                        </div>
                        <div v-if="project.latest_proposal.reviewer_notes" class="rounded bg-surface-sunken p-3">
                            <p class="text-xs font-medium uppercase text-muted">Reviewer Notes</p>
                            <p class="mt-1 text-sm">{{ project.latest_proposal.reviewer_notes }}</p>
                        </div>

                        <p v-if="$page.props.errors?.proposal" role="alert" class="text-sm font-semibold text-danger-text">{{ $page.props.errors.proposal }}</p>

                        <!-- Review Actions (shown for submitted/under_review proposals) -->
                        <div v-if="can.review && ['submitted', 'under_review'].includes(project.latest_proposal.status)" class="space-y-3 pt-2 border-t">
                            <div>
                                <label class="block text-sm font-medium text-text">Review Notes (optional)</label>
                                <textarea v-model="reviewForm.reviewer_notes" rows="2" class="mt-1 block w-full rounded-md border-border-strong text-sm shadow-sm"></textarea>
                            </div>
                            <div class="flex gap-3">
                                <button @click="approve(project.latest_proposal.id)"
                                    :disabled="reviewForm.processing"
                                    class="rounded-md bg-success px-4 py-2 text-sm text-accent-contrast hover:bg-success/90 disabled:opacity-50">
                                    Approve
                                </button>
                                <button @click="reject(project.latest_proposal.id)"
                                    :disabled="reviewForm.processing"
                                    class="rounded-md bg-danger px-4 py-2 text-sm text-danger-contrast hover:bg-danger/90 disabled:opacity-50">
                                    Reject
                                </button>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- All Proposals History -->
                <div v-if="project.proposals?.length > 1" class="overflow-hidden bg-surface shadow-sm sm:rounded-lg">
                    <div class="border-b px-6 py-4">
                        <h3 class="font-medium">Proposal History</h3>
                    </div>
                    <ul class="divide-y">
                        <li v-for="p in project.proposals" :key="p.id" class="px-6 py-3 text-sm">
                            <div class="flex items-center justify-between">
                                <span>{{ p.proposer?.name }} · {{ p.status }}</span>
                                <span class="text-xs text-muted">{{ p.submitted_at }}</span>
                            </div>
                        </li>
                    </ul>
                </div>
            </div>
        </div>
    </AuthenticatedLayout>
</template>
