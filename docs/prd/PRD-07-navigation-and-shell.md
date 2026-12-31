# PRD-07: Navigation and application shell

Status: Draft
Date: 2026-12-31
Depends on: PRD-02-authorization.md, PRD-06-design-system.md
Related: PRD-00-pbl-process.md, PRD-03-account-security-and-data-exposure.md, PRD-08-internationalization.md, PRD-09-page-migration.md, PRD-13-milestone-surveys-and-360.md, docs/audit/2026-12-frontend.md

## Problem

Much of the product cannot be reached or gives no feedback. Evidence from the frontend audit (confirmed by reading unless marked):

- 22 of 47 rendered pages have no inbound link from any menu, page or notification: Tasks/Board, Milestones/Show, Deliverables Index and Show, Logbook, Consultations, Rubrics Index and Show, Assessments Show and Attainments, PeerAssessment, Contributions, Defense, Expo, Originality, TeachingEvaluation, Analytics Block, Program and Department, Reports, ObeReport, Students/Import.
- 8 pages render with no layout (no sidebar, top bar or way back): Tasks/Board, Milestones/Show, Deliverables Index and Show, Rubrics Index and Show, Assessments Show and Attainments.
- `app/Http/Middleware/HandleInertiaRequests.php:34-56` does not share `flash`, so about 60 success messages set by controllers are never displayed.
- 16 pages with inputs never reference `errors.`, so validation failures are silent.
- The sidebar active state requires an exact route match (`resources/js/Components/NavItem.vue:11`), so detail pages highlight nothing.
- `resources/js/Pages/Dashboard.vue` is one 453-line file branching by role; it has no admin branch, so an admin-only user sees "No role assigned" (`Dashboard.vue:27,439-449`); its action queues link to generic lists (`Dashboard.vue:287-294`).
- Dark mode exists on 1 of 47 pages yet is switched on automatically from the OS preference by the inline script in `resources/views/app.blade.php:14-22`.
- There are no breadcrumbs; only two pages have a back link.
- Action buttons are shown to every user regardless of permission (for example lecturer-only forms in `resources/js/Pages/Teams/Show.vue:162-219`).
- The whole `User` model is shared as `auth.user` (email, NIM, NIP, phone, `google_id`).

## Goals

- Every rendered page is reachable through navigation and has a layout.
- Navigation mirrors the agreed PBL process: a block is the hub for staff, a team is the hub for students.
- Dashboards tell each role what needs their action now and link to the exact item.
- Every server response that carries a message or an error is visible to the user.
- What a user can see and click matches what the policies of PRD-02 allow.

## Non-goals

- Visual design of components (PRD-06).
- Redesign of the content of each page (PRD-09).
- Translation (PRD-08).
- New business features; hubs only host existing pages plus those added by PRD-10, PRD-11 and PRD-13.

## Users and roles affected

Student, lecturer, program_coordinator, kaprodi, kajur, admin, industry partner (active, added by PRD-11) and anonymous showcase visitors (public header only).

## Requirements

### Layout

- NAV-1: `resources/js/app.js` assigns `AuthenticatedLayout` by default to every page under `Pages/` except auth pages (`GuestLayout`; `Pages/Auth/` today, `Pages/Identity/Auth/` after PRD-09 PAGE-3a), public showcase pages (`PublicLayout`; `Pages/Public/` today, `Pages/Showcase/Public/` after the move) and pages that set `layout` explicitly.
- NAV-2: No page component wraps itself in a layout component in its template; pages pass title, breadcrumbs and actions through `PageHeader`.
- NAV-3: The shell consists of a fixed sidebar (256px, collapsible to icons) on viewports of 1024px and wider, and a top bar containing the term selector, the notification bell with unread count, the locale switch, the theme toggle and the user menu.
- NAV-4: A "Skip to content" link is the first focusable element of the shell.

### Sidebar

- NAV-5: The sidebar is built from `resources/js/menu.js` and shows only the groups and items listed for the user's roles in the table below.
- NAV-6: A sidebar item is marked active when the current route name starts with the item's route prefix (for example `blocks.` activates Blocks on `blocks.show`), and pages inside a hub activate the hub's item.
- NAV-7: Sidebar items are additionally hidden when the corresponding policy ability shared by the server is false.

| Group | Item | Target | Roles |
|---|---|---|---|
| Main | Dashboard | `dashboard` | all |
| Main | My team | the student's active team hub | student |
| Main | Blocks | `blocks.index` | lecturer, program_coordinator, kaprodi, kajur, admin |
| Main | Projects | `projects.index` | all (students see their block's projects) |
| Main | Teams | `teams.index` | lecturer, program_coordinator, kaprodi, kajur, admin |
| Main | Pending obligations | obligations page (PRD-13), with count | student, lecturer |
| Main | Notifications | `notifications.index` | all |
| Reporting | Analytics | program or department analytics according to role | program_coordinator, kaprodi, kajur |
| Reporting | Reports and exports | `reports.index` | lecturer, program_coordinator, kaprodi, kajur |
| Reporting | OBE reports | OBE report index | program_coordinator, kaprodi, kajur |
| Reporting | Lecturer activity | lecturer activity report (PRD-11) | program_coordinator, kaprodi, kajur; lecturer sees own |
| Reporting | Survey results | survey results (PRD-13) | lecturer (own block), program_coordinator, kaprodi, kajur |
| Curriculum | Curriculum, courses, CPL and CPMK, RPS | Curriculum screens (PRD-10) | program_coordinator, kaprodi, admin |
| Showcase | Moderation and curation | `showcase.moderation` | program_coordinator, kaprodi, kajur, admin |
| Administration | Settings | `admin.settings` | admin |
| Administration | Audit log | `audit-log.index` | admin |
| Administration | Student import | student import page | program_coordinator, admin |
| Administration | Partners | partner management (PRD-11) | program_coordinator, admin |
| Partner | My briefs, Teams on my briefs | partner pages (PRD-11) | industry partner (active) |

### Hubs

- NAV-8: `Blocks/Show` is a hub with route-driven tabs; each tab is its own URL and Inertia page sharing a `BlockHubLayout` that renders the block header and tabs.
- NAV-9: `Teams/Show` is a hub with route-driven tabs sharing a `TeamHubLayout` that renders the team header (name, block, project, members) and tabs.
- NAV-10: Each of the 22 orphan pages is hosted by the tab or menu item named in the tables below, and a tab is hidden when its policy ability is false or the block configuration disables the feature (for example Defense when the block closes with expo only).

Block hub (`/blocks/{block}/...`):

| Tab | Hosts |
|---|---|
| Overview | Block summary, milestone timeline, configuration (formation mode, closing events) |
| Enrollment | Enrollment list; link to Students/Import |
| Teams | Teams of the block (links into the team hub) |
| Projects | Proposals and approved projects of the block |
| Milestones | Milestone schedule, open and close actions |
| Rubrics | Rubrics Index, Rubrics Show |
| Surveys | Milestone survey setup and completion (PRD-13) |
| Analytics | Analytics/Block |
| Reports | Reports (grade and logbook exports) for the block |
| OBE | ObeReport |
| Evaluation | TeachingEvaluation |

Team hub (`/teams/{team}/...`):

| Tab | Hosts |
|---|---|
| Overview | Team summary, members, project, progress, repository link (PRD-11) |
| Tasks | Tasks/Board |
| Milestones | Milestones/Show (checklist, gate, feedback) |
| Deliverables | Deliverables Index, Deliverables Show, Originality |
| Logbook | Logbook |
| Consultations | Consultations |
| Assessment | Assessments Show, Assessments Attainments, PeerAssessment (360), Contributions |
| Closing | Defense, Expo (each shown only if enabled for the block) |

Analytics/Program and Analytics/Department are reached from the Reporting sidebar group.

### Dashboards

- NAV-11: `Pages/Dashboard.vue` is replaced by `Pages/Dashboard/Student.vue`, `Lecturer.vue`, `Coordinator.vue`, `Head.vue` (kaprodi and kajur), `Admin.vue` and `Partner.vue`; the controller selects one by the user's highest role.
- NAV-12: Each dashboard's first section is a work queue; every row links to the exact item that needs action, never to a generic list.
- NAV-13: Dashboards contain no decorative stat-card grid and no greeting copy; counts appear only as queue section headers or in a compact summary table.
- NAV-14: A user with no role sees an explanatory page with a contact instruction, and an admin never sees it.

| Role | Work queue items |
|---|---|
| Student | Pending obligations (survey, 360) per milestone; logbook due this week or rejected; deliverables due, in revision or rejected; tasks assigned to me; upcoming consultations; team invitations (self-formation); grades released |
| Lecturer | Pending obligations (survey); logbooks awaiting verification; deliverables awaiting review for my courses; milestone gates awaiting decision; assessments to grade for my courses; consultations today and upcoming; defense panels I sit on |
| Coordinator | Proposals awaiting approval; blocks in setup with missing configuration; students not yet in a team; milestones due to open or close; obligation completion and waiver requests; partner data to enter; OBE reports to finalize |
| Kaprodi, kajur | Program or department overview by block (progress, attainment); lecturer activity outliers; OBE reports awaiting finalization; survey trend summary |
| Admin | Staff accounts to create or complete (missing program or department, PRD-03); system settings status; failed jobs and import errors; recent audit-log events |
| Partner (active) | Briefs awaiting coordinator decision; deliverables awaiting my feedback; scoring sessions (defense, expo) assigned to me |

### Feedback

- NAV-15: `HandleInertiaRequests` shares `flash.success`, `flash.error`, `flash.warning` and `flash.info`, and the shell shows each as a `Toast` exactly once per response.
- NAV-16: Every form displays field-level validation errors through `Field`, and a form-level summary when the error is not tied to a field.
- NAV-17: A 403 response renders a page inside the shell that says what is not permitted and links back; when the cause is a pending obligation, the user is redirected to the obligations page instead (PRD-13).
- NAV-18: The Inertia progress bar uses `--color-accent`.

### Wayfinding

- NAV-19: Every authenticated page except dashboards renders `Breadcrumbs` reflecting the hub hierarchy (for example Blocks, block name, Teams, team name, Logbook).
- NAV-20: Breadcrumbs are provided by the server as a `breadcrumbs` prop or derived from a single route-to-trail map; pages do not hand-write them.

### Permissions in the UI

- NAV-21: Each page receives a `can` object with the boolean result of every policy ability it needs, and renders an action only when its ability is true.
- NAV-22: `auth.user` shared with every page contains only `id`, `name`, `email`, `avatar` and `locale` (PRD-03 SEC-18); roles stay in `auth.roles`.

### Dark mode

- NAV-23: The default theme is light for every new visitor; the theme changes only when the user uses the toggle, and the choice persists (local storage, and on the user record when logged in).
- NAV-24: The OS preference is not applied automatically until all pages are migrated to tokens (PRD-09 complete); after that it may be offered as a third "System" option.

### Mobile

- NAV-25: Below 1024px the sidebar becomes a drawer opened from the top bar; the drawer traps focus, closes on Escape and on navigation, and its open and close buttons have accessible names.
- NAV-26: Hub tabs scroll horizontally with the active tab kept in view.
- NAV-27: The bottom navigation bar is removed unless the mock review (PRD-09) keeps it; if kept, it shows at most four role-specific destinations plus More.

### Public shell

- NAV-28: `PublicLayout` shows the product wordmark, Browse, the locale switch and Login, and uses the same tokens as the application shell.

## Acceptance criteria

- A test enumerates every Inertia page component rendered by a controller and asserts each is reachable from a sidebar item, a hub tab or a link on its parent page (NAV-5, NAV-8, NAV-9, NAV-10).
- No file under `resources/js/Pages/` imports a layout into its template (NAV-1, NAV-2).
- Visiting a detail page inside a hub highlights the correct sidebar item and tab (NAV-6).
- A feature test posts a successful and a failing request for at least one action per module and asserts the Inertia response contains `flash` or `errors`; a browser check shows the toast (NAV-15, NAV-16).
- For each seeded role (PRD-12), the dashboard lists at least one queue row and each row opens the exact item (NAV-11, NAV-12).
- An admin-only user sees the admin dashboard (NAV-14).
- A student does not see lecturer-only actions on any hub tab; a direct request to those actions returns 403 (NAV-21, with PRD-02).
- The page source for any authenticated page contains no email, NIM, NIP, phone or `google_id` of the current user (NAV-22).
- With an OS set to dark and no stored preference, the app renders light (NAV-23).
- At 375px width, navigation, hub tabs and the drawer are fully usable by touch and by keyboard (NAV-25, NAV-26).

## Technical approach

- Layout resolver in `resources/js/app.js`: in `resolve`, set `page.default.layout ??=` by path prefix; hub pages set `layout: [AuthenticatedLayout, BlockHubLayout]` (persistent nested layouts).
- Hub routes: keep existing route names where they exist (they are already nested under `teams/{team}` and `blocks/{block}`); add `scopeBindings()` per PRD-02.
- `menu.js` items gain `match` (route-name prefix), `roles` and `ability` keys; `NavItem.vue` uses `route().current(match + '*')`.
- A `SharesPageAbilities` helper on controllers builds the `can` prop from policies so pages never re-implement rules.
- Dashboard: one `DashboardController` delegating to a per-role query class in the Platform module that depends on read contracts of other modules (PRD-05), not on their models.
- Flash: share as a lazy closure reading `session('success')` and friends; a `useFlash` composable watches `page.props.flash` and calls `useToast`.
- Theme: `resources/js/composables/useTheme.js` drops the `prefers-color-scheme` default; the inline script in `app.blade.php` reads only the stored choice (and gets a CSP nonce per PRD-04).

## Affected files

- `resources/js/app.js`, `resources/js/ssr.js`, `resources/js/menu.js`
- `resources/js/Layouts/AuthenticatedLayout.vue`, `GuestLayout.vue`, `PublicLayout.vue`; new `BlockHubLayout.vue`, `TeamHubLayout.vue`
- `resources/js/Components/Sidebar.vue`, `NavItem.vue`, `BottomNav.vue`, `Dropdown.vue` (replaced by `ui/DropdownMenu`)
- `resources/js/Pages/Dashboard.vue` (split into `Pages/Dashboard/*`)
- `resources/js/composables/useTheme.js`, new `useFlash.js`
- `resources/views/app.blade.php`
- `app/Http/Middleware/HandleInertiaRequests.php`, `app/Http/Controllers/DashboardController.php`, `routes/web.php`
- New error pages `resources/js/Pages/Error/Forbidden.vue`, `NotFound.vue`

## Risks and mitigations

| Risk | Mitigation |
|---|---|
| Hub tabs become too many on small screens | Horizontal scroll (NAV-26); hide disabled features; group Assessment and Closing as sub-navigation inside one tab |
| `can` props drift from policies | Built only from policy calls on the server; authorization tests of PRD-02 are the source of truth |
| Dashboard queries become slow | Per-role query classes with eager loading and counts; pagination of queue sections; measured against the demo seed of PRD-12 |
| Route renames break notifications and bookmarks | Keep existing route names; add redirects for any URL that changes |
| Users confused by forced light theme | Toggle remains visible; "System" option returns after full migration |

## Dependencies

- PRD-02 for policies and abilities; PRD-06 for `Tabs`, `Toast`, `Breadcrumbs`, `PageHeader`, `DropdownMenu`.
- PRD-13 for the obligations page and counts; PRD-11 for partner, lecturer-activity and repository entries; PRD-10 for Curriculum entries. Menu items for unbuilt features are added with those PRDs, not before.

## Open questions

1. Should the mobile bottom bar be kept (decided at mock review)?
2. For a user holding several roles (for example lecturer and program_coordinator), is the dashboard chosen by highest role or is a role switch needed?
3. Should students see the Projects list of other blocks or only their own?
4. Does kajur need a distinct dashboard from kaprodi, or the same page scoped to department?

## Out of scope

- Global search and command palette.
- Real-time updates of queues and notifications (polling or websockets).
- Customizable dashboards.
