<script setup>
/* Every component in Components/ui, in every variant and state (DS-20). Local only. */
import { ref } from 'vue';
import { Head } from '@inertiajs/vue3';
import { Inbox, Plus, Search } from '@lucide/vue';
import {
    Alert, Avatar, Breadcrumbs, Button, Checkbox, Combobox, ConfirmDialog, DataTable, DateInput, Dialog,
    DropdownMenu, EmptyState, Field, FileInput, Input, PageHeader, Pagination, Panel, Progress, RadioGroup,
    Rating, Select, Skeleton, StatusBadge, Stepper, Switch, Tabs, Textarea, Tooltip,
} from '@/Components/ui';
import { useConfirm } from '@/composables/useConfirm';
import { useToast } from '@/composables/useToast';
import { useTheme } from '@/composables/useTheme';
import { STATUS_DOMAINS } from '@/lib/status';

const { theme, toggleTheme } = useTheme();
const toast = useToast();
const ask = useConfirm();

const text = ref('Ana Wijaya');
const empty = ref('');
const note = ref('Weekly progress.');
const date = ref('2026-12-31');
const when = ref('2026-12-31T09:00');
const program = ref('ti');
const none = ref(undefined);
const person = ref(undefined);
const people = ref(['ana']);
const found = ref(undefined);
const checked = ref(true);
const unchecked = ref(false);
const choice = ref('open');
const stars = ref(3);
const on = ref(true);
const off = ref(false);
const files = ref([]);
const dialog = ref(false);
const sizedDialog = ref('');
const controlled = ref('');
const tab = ref('teams');
const sort = ref({ key: 'name', direction: 'asc' });
const answer = ref('');

const programs = [{ value: 'ti', label: 'Informatics Engineering' }, { value: 'sib', label: 'Business Information Systems' }, { value: 'x', label: 'Closed program', disabled: true }];
const students = [{ value: 'ana', label: 'Ana Wijaya' }, { value: 'budi', label: 'Budi Santoso' }, { value: 'citra', label: 'Citra Dewi' }];
const searchStudents = async (term) => {
    await new Promise((done) => setTimeout(done, 400));
    if (term === 'error') throw new Error('offline');

    return students.filter((s) => s.label.toLowerCase().includes(term.toLowerCase()));
};

const columns = [
    { key: 'name', label: 'Team', sortable: true },
    { key: 'members', label: 'Members', numeric: true, sortable: true },
    { key: 'status', label: 'Status' },
];
const teams = [{ id: 1, name: 'Sigap', members: 5, status: 'active' }, { id: 2, name: 'Rintis', members: 4, status: 'forming' }];
const links = [
    { url: null, label: '&laquo; Previous', active: false },
    { url: '/_ui?page=1', label: '1', active: true },
    { url: '/_ui?page=2', label: '2', active: false },
    { url: '/_ui?page=2', label: 'Next &raquo;', active: false },
];
const menu = [
    { label: 'Rename', onSelect: () => toast({ title: 'Rename chosen' }) },
    { label: 'Open dashboard', href: '/dashboard' },
    { label: 'Archive', disabled: true },
    { label: 'Delete', tone: 'danger', onSelect: () => remove() },
];
const steps = [{ key: 'a', label: 'Basics' }, { key: 'b', label: 'Schedule', error: true }, { key: 'c', label: 'Lecturers' }, { key: 'd', label: 'Review' }];

async function remove() {
    answer.value = (await ask({
        title: 'Delete team Sigap?',
        message: 'Its tasks and logbooks are deleted too.',
        confirmLabel: 'Delete team',
        tone: 'danger',
        action: () => new Promise((done) => setTimeout(done, 600)),
    })) ? 'Deleted' : 'Kept';
}

const row = 'flex flex-wrap items-center gap-3';
</script>

<template>
    <Head title="UI reference" />

    <main class="mx-auto max-w-5xl space-y-4 px-4 py-4 lg:px-6">
        <PageHeader title="UI reference" description="Components/ui, local only." :breadcrumbs="[{ label: 'Dashboard', href: '/dashboard' }, { label: 'UI reference' }]">
            <template #actions>
                <Button @click="toggleTheme">{{ theme === 'dark' ? 'Use light colors' : 'Use dark colors' }}</Button>
            </template>
        </PageHeader>

        <Panel title="Button">
            <div class="space-y-3">
                <div v-for="size in ['sm', 'md']" :key="size" :class="row">
                    <Button v-for="variant in ['primary', 'secondary', 'ghost', 'danger']" :key="variant" :variant="variant" :size="size">{{ variant }} {{ size }}</Button>
                </div>
                <div :class="row">
                    <Button variant="primary"><template #icon><Plus :size="16" aria-hidden="true" /></template>With icon</Button>
                    <Button loading>Loading</Button>
                    <Button disabled>Disabled</Button>
                    <Button as="link" href="/dashboard">Inertia link</Button>
                    <Button as="a" href="#top">Anchor</Button>
                    <Button as="link" href="/dashboard" disabled>Disabled link</Button>
                    <Tooltip content="Adds a team to this block"><Button aria-label="Add team"><Plus :size="16" aria-hidden="true" /></Button></Tooltip>
                </div>
            </div>
        </Panel>

        <Panel title="Field, Input, Textarea, DateInput">
            <div class="grid gap-4 sm:grid-cols-2">
                <Field label="Name" hint="As on the student card." required><Input v-model="text" /></Field>
                <Field label="Code" error="The code is already in use."><Input v-model="empty" placeholder="PBL-01" /></Field>
                <Field label="Weight"><Input v-model="empty" type="number"><template #prefix>about</template><template #suffix>%</template></Input></Field>
                <Field label="Search"><Input v-model="empty" type="search"><template #prefix><Search :size="16" aria-hidden="true" /></template></Input></Field>
                <Field label="Disabled"><Input v-model="text" disabled /></Field>
                <Field label="Read only"><Input v-model="text" readonly /></Field>
                <Field label="Note"><Textarea v-model="note" :maxlength="200" autosize /></Field>
                <Field label="Reason" error="Write a reason."><Textarea v-model="empty" :rows="2" /></Field>
                <Field label="Disabled text"><Textarea v-model="note" disabled /></Field>
                <Field label="Read only text"><Textarea v-model="note" readonly /></Field>
                <Field label="Due date"><DateInput v-model="date" min="2026-01-01" /></Field>
                <Field label="Defense time"><DateInput v-model="when" type="datetime" /></Field>
                <Field label="Date with error" error="Choose a date in this term."><DateInput v-model="empty" /></Field>
                <Field label="Disabled date"><DateInput v-model="date" disabled /></Field>
            </div>
        </Panel>

        <Panel title="Select and Combobox">
            <div class="grid gap-4 sm:grid-cols-2">
                <Field label="Program"><Select v-model="program" :options="programs" /></Field>
                <Field label="Program, none chosen" error="Choose a program."><Select v-model="none" :options="programs" placeholder="Choose a program" /></Field>
                <Field label="Disabled select"><Select v-model="program" :options="programs" disabled /></Field>
                <Field label="Student"><Combobox v-model="person" :options="students" /></Field>
                <Field label="Students"><Combobox v-model="people" :options="students" multiple /></Field>
                <Field label="Search students" hint="Asynchronous. Type error to see the failure."><Combobox v-model="found" :search="searchStudents" /></Field>
                <Field label="Disabled picker"><Combobox v-model="person" :options="students" disabled /></Field>
            </div>
        </Panel>

        <Panel title="Checkbox, RadioGroup, Switch, Rating">
            <div class="space-y-3">
                <div :class="row">
                    <Checkbox v-model="checked">Checked</Checkbox>
                    <Checkbox v-model="unchecked">Unchecked</Checkbox>
                    <Checkbox indeterminate>Some selected</Checkbox>
                    <Checkbox disabled>Disabled</Checkbox>
                </div>
                <RadioGroup v-model="choice" label="Join mode" :options="[{ value: 'open', label: 'Open to students' }, { value: 'assign', label: 'Lecturer assigns' }, { value: 'closed', label: 'Closed', disabled: true }]" />
                <RadioGroup v-model="choice" label="Join mode, in a row" orientation="horizontal" :options="[{ value: 'open', label: 'Open' }, { value: 'assign', label: 'Assigned' }]" />
                <RadioGroup v-model="choice" label="Join mode, disabled" orientation="horizontal" disabled :options="[{ value: 'open', label: 'Open' }, { value: 'assign', label: 'Assigned' }]" />
                <div :class="row">
                    <Switch v-model="on">Peer assessment on</Switch>
                    <Switch v-model="off">Expo off</Switch>
                    <Switch disabled>Disabled</Switch>
                </div>
                <Rating v-model="stars" label="Teamwork" :labels="['Poor', 'Weak', 'Fair', 'Good', 'Excellent']" />
                <Rating :model-value="4" label="Teamwork, read only" :labels="['Poor', 'Weak', 'Fair', 'Good', 'Excellent']" readonly />
            </div>
        </Panel>

        <Panel title="FileInput">
            <div class="grid gap-4 sm:grid-cols-2">
                <Field label="Report" hint="One PDF."><FileInput v-model="files" accept=".pdf" :max-size="5242880" /></Field>
                <Field label="Uploading"><FileInput :model-value="[{ name: 'report.pdf', size: 1843200 }]" :progress="60" /></Field>
                <Field label="Upload with error" error="The upload failed."><FileInput multiple /></Field>
                <Field label="Disabled upload"><FileInput disabled /></Field>
            </div>
        </Panel>

        <Panel title="Alert and Toast">
            <div class="space-y-2">
                <Alert tone="info" title="Term 2026 odd">Figures follow the term in the header.</Alert>
                <Alert tone="success">Class saved.</Alert>
                <Alert tone="warning" dismissible>Two peer assessments are due.</Alert>
                <Alert tone="danger" title="The block was not saved">Fix the two fields marked below.</Alert>
                <div :class="row">
                    <Button v-for="tone in ['info', 'success', 'warning', 'danger']" :key="tone" @click="toast({ tone, title: `Message: ${tone}`, message: tone === 'danger' ? 'Stays until dismissed.' : '' })">Show {{ tone }} toast</Button>
                </div>
            </div>
        </Panel>

        <Panel title="StatusBadge">
            <dl class="space-y-2">
                <div v-for="(values, domain) in STATUS_DOMAINS" :key="domain" :class="row">
                    <dt class="w-40 text-sm text-muted">{{ domain }}</dt>
                    <dd v-for="(tone, value) in values" :key="value"><StatusBadge :domain="domain" :value="value" /></dd>
                </div>
            </dl>
        </Panel>

        <Panel title="DataTable" description="Sorted, with row actions." padding="none">
            <DataTable v-model:sort="sort" label="Teams" :columns="columns" :rows="sort.direction === 'asc' ? [...teams].sort((a, b) => a[sort.key] > b[sort.key] ? 1 : -1) : [...teams].sort((a, b) => a[sort.key] < b[sort.key] ? 1 : -1)">
                <template #cell-status="{ value }"><StatusBadge domain="team" :value="value" /></template>
                <template #actions="{ row: team }">
                    <DropdownMenu :items="menu"><template #trigger><Button variant="ghost" :aria-label="`Actions for ${team.name}`">Actions</Button></template></DropdownMenu>
                </template>
            </DataTable>
        </Panel>
        <Panel title="DataTable, loading" padding="none"><DataTable label="Teams loading" :columns="columns" :rows="[]" loading /></Panel>
        <Panel title="DataTable, empty" padding="none">
            <DataTable label="Teams, none" :columns="columns" :rows="[]"><template #empty>No teams in this block yet.</template></DataTable>
        </Panel>

        <Panel title="Pagination, Tabs, Stepper, Breadcrumbs">
            <div class="space-y-4">
                <Pagination :links="links" />
                <Tabs v-model="tab" label="Block sections" :tabs="[{ key: 'teams', label: 'Teams', count: 6 }, { key: 'students', label: 'Students', count: 30 }]">
                    <template #teams>Six teams.</template>
                    <template #students>Thirty students.</template>
                </Tabs>
                <Tabs label="Pages" :tabs="[{ key: 'ui', label: 'Reference', href: '/_ui' }, { key: 'dash', label: 'Dashboard', href: '/dashboard' }]" />
                <Stepper :steps="steps" :current="2" />
                <Breadcrumbs aria-label="Breadcrumb example" :items="[{ label: 'Blocks', href: '/blocks' }, { label: 'PBL 3A' }]" />
            </div>
        </Panel>

        <Panel title="Dialog, ConfirmDialog, DropdownMenu, Tooltip">
            <div :class="row">
                <Button @click="dialog = true">Open dialog</Button>
                <Button v-for="size in ['sm', 'lg']" :key="size" @click="sizedDialog = size">Open {{ size }} dialog</Button>
                <Button variant="danger" @click="remove">Delete team</Button>
                <Button @click="controlled = 'default'">Confirm, default</Button>
                <Button @click="controlled = 'pending'">Confirm, pending</Button>
                <DropdownMenu :items="menu"><template #trigger><Button>Menu</Button></template></DropdownMenu>
                <Tooltip content="Opens on focus and on hover"><Button>Tooltip</Button></Tooltip>
                <span role="status" class="text-sm text-muted">{{ answer }}</span>
            </div>
            <Dialog v-model:open="dialog" title="Rename class" description="Students keep their enrolment.">
                <Field label="Class name"><Input v-model="text" /></Field>
                <template #footer>
                    <Button @click="dialog = false">Cancel</Button>
                    <Button variant="primary" @click="dialog = false">Rename class</Button>
                </template>
            </Dialog>
            <Dialog :open="!!sizedDialog" :size="sizedDialog || 'md'" :title="`A ${sizedDialog} dialog`" @update:open="sizedDialog = ''">Without a description or footer.</Dialog>
            <ConfirmDialog :open="controlled === 'default'" title="Open the milestone?" message="Teams can hand in from now on." confirm-label="Open milestone" @confirm="controlled = ''" @cancel="controlled = ''" />
            <ConfirmDialog :open="controlled === 'pending'" title="Saving" message="Shown while the action runs. This example closes itself." pending @vue:updated="() => setTimeout(() => (controlled = ''), 1500)" />
        </Panel>

        <Panel title="Panel" description="With a description and actions.">
            <template #actions><Button>Action</Button></template>
            <Panel title="Nested, level 3" :level="3">Flat, one border.</Panel>
        </Panel>

        <Panel title="Progress, Skeleton, Avatar, EmptyState">
            <div class="space-y-4">
                <Progress label="Assessments done" :value="3" :max="5" />
                <div aria-busy="true" class="space-y-2"><Skeleton :lines="3" /><Skeleton shape="block" /><Skeleton shape="circle" /></div>
                <div :class="row">
                    <Avatar name="Ana Wijaya" size="sm" />
                    <Avatar name="Budi Santoso" />
                    <Avatar name="Citra Dewi" size="lg" />
                    <Avatar name="Project image" src="data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='8' height='8'%3E%3Crect width='8' height='8' fill='%237b8493'/%3E%3C/svg%3E" />
                </div>
                <EmptyState :icon="Inbox" title="No proposals yet" description="Proposals appear here once students submit them."><Button>Add project</Button></EmptyState>
            </div>
        </Panel>
    </main>
</template>
