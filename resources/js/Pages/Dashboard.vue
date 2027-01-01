<script setup>
import { computed } from 'vue';
import { Head, Link, usePage } from '@inertiajs/vue3';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import RecentNotifications from '@/Components/Dashboard/RecentNotifications.vue';
import StaffDashboard from '@/Components/Dashboard/StaffDashboard.vue';
import StudentDashboard from '@/Components/Dashboard/StudentDashboard.vue';
import { Alert, PageHeader } from '@/Components/ui';

defineProps({
    unreadCount:         { type: Number, default: 0 },
    recentNotifications: { type: Array,  default: () => [] },
    student:             { type: Object, default: null },
    approver:            { type: Object, default: null },
    staff:               { type: Object, default: null },
    oversight:           { type: Object, default: null },
    proposalsToRevise:   { type: Array,  default: () => [] },
});

const page = usePage();
const roles = computed(() => page.props.auth?.roles ?? []);

const LABELS = { lecturer: 'Lecturer', program_coordinator: 'Program Coordinator', kaprodi: 'Head of Program', kajur: 'Head of Department', admin: 'Administrator', industry_partner: 'Industry Partner' };

const isStudent  = computed(() => roles.value.includes('student'));
const isApprover = computed(() => ['lecturer', 'program_coordinator', 'kaprodi', 'kajur'].some((role) => roles.value.includes(role)));
const roleLabel  = computed(() => roles.value.map((role) => LABELS[role] ?? role).join(', ') || 'User');
const subtitle   = computed(() => [page.props.auth?.user?.name, roleLabel.value].filter(Boolean).join(', '));
</script>

<template>
    <Head title="Dashboard" />

    <AuthenticatedLayout>
        <div v-if="proposalsToRevise.length" class="px-4 pt-4 lg:px-6 lg:pt-6">
            <Alert tone="warning" title="A revision was requested">
                <p v-for="proposal in proposalsToRevise" :key="proposal.projectId">
                    <Link :href="route('projects.revise', proposal.projectId)" class="focus-ring inline-flex items-center rounded font-semibold underline underline-offset-2 touch:min-h-11">Edit and resubmit {{ proposal.title }}</Link>
                </p>
            </Alert>
        </div>
        <StudentDashboard
            v-if="isStudent"
            :student="student"
            :unread-count="unreadCount"
            :recent-notifications="recentNotifications"
        />
        <StaffDashboard
            v-else-if="isApprover"
            :role-label="roleLabel"
            :recent-notifications="recentNotifications"
            :approver="approver"
            :staff="staff"
            :oversight="oversight"
        />
        <div v-else class="space-y-4 px-4 py-4 lg:px-6 lg:py-6">
            <PageHeader title="Dashboard" :description="subtitle" />
            <Alert v-if="!roles.length" tone="warning" title="No role assigned">
                Your account has no role yet. Contact your administrator.
            </Alert>
            <RecentNotifications :notifications="recentNotifications" />
        </div>
    </AuthenticatedLayout>
</template>
