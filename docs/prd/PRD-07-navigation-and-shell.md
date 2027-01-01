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
- NAV-3: The shell consists of a fixed sidebar (256px, collapsible to icons) on viewports of 1024px and wider, and a top bar containing the term selector, the notification bell with unread count (notifications and reminders, refreshed while the page is open; PRD-15), the locale switch, the theme toggle and the user menu.
- NAV-4: A "Skip to content" link is the first focusable element of the shell.

### Sidebar

- NAV-5: The sidebar is built from `resources/js/menu.js` and shows only the groups and items listed for the user's roles in the table below.
- NAV-6: A sidebar item is marked active when the current route name starts with the item's route prefix (for example `blocks.` activates Blocks on `blocks.show`), and pages inside a hub activate the hub's item.
- NAV-7: Sidebar items are additionally hidden when the corresponding policy ability shared by the server is false.

- NAV-5a: Items are ordered per role by how often the role uses them, most frequent first; the order is fixed per role and is not rearranged by an individual user's click history, so positions stay stable.
- NAV-5b: Items used daily sit at the top without a group heading, items used weekly follow, and rarely used items (reporting, curriculum, administration) sit in collapsed groups at the bottom.
- NAV-5c: A screen that a role uses daily but that lives inside a hub has its own sidebar item linking straight to the user's own context (for a student: the logbook and the task board of their team).
- NAV-5c-1: The student's Logbook item opens the current week with today's day expanded and the quick-add row focused; the week strip on the same page leads to other weeks.
- NAV-5c-2: The lecturer's Review queue is grouped by block, then by team, with a filter by type of item (logbook, deliverable, gate) and oldest items first inside each group.
- NAV-5d: An item shows a count badge when something is waiting behind it; the count is the same number as on the dashboard (NAV-12e).
- NAV-5e: A user holding several roles sees the union of their items in the order of their highest role's list, with the remaining items appended.
- NAV-5f: Route visits are counted in aggregate per role and route (no per-user history is kept or shown) so that the order can be reviewed after pilot use and corrected in a release.

| Role | Sidebar order, top to bottom |
|---|---|
| Student | Dashboard; Logbook (today, own team); Tasks (own team board); My team (hub: deliverables, milestones, consultations, assessment, closing); Pending obligations (PRD-13); Projects; Notifications |
| Lecturer | Dashboard; Review queue (weekly logbooks, deliverables and gates awaiting review across own blocks); Blocks; Teams; Consultations; Pending obligations; Projects; Notifications; collapsed: Reporting (reports and exports, own lecturer activity, survey results) |
| Program coordinator | Dashboard; Approvals (with its count); Blocks; Classes; Teams; Projects; Notifications; Moderation. Bottom bar: Home, Approvals, Blocks, Classes. A block's coordinator lecturer has Approvals after the Review queue. Later, with their PRDs: waiver requests and blocked teams in Approvals, Partners (PRD-11), collapsed Reporting (analytics, reports and exports, OBE reports, lecturer activity, survey results), Curriculum (PRD-10), Student import |
| Kaprodi, kajur | Dashboard; Analytics (program or department); Blocks; OBE reports; Lecturer activity; Survey results; Notifications; collapsed: Projects, Teams, Reports and exports, Curriculum (kaprodi), Showcase moderation |
| Admin | Dashboard; Users (staff accounts); Settings; Student import; Audit log; Notifications; collapsed: Reference data, Curriculum, Partners, Showcase moderation, read-only Blocks, Teams and Projects |
| Partner (active) | Dashboard; My briefs; Teams on my briefs; Notifications |

Route targets are unchanged from the existing routes (`dashboard`, `blocks.index`, `projects.index`, `teams.index`, `notifications.index`, `reports.index`, `showcase.moderation`, `admin.settings`, `audit-log.index`); Review queue and Approvals are pages that list the same items as the corresponding dashboard sections in full, with filters by type and class (D71).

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
- NAV-11a: For program coordinator, kaprodi and kajur the dashboard is the class-grouped overview of PRD-16, placed below their "To complete" list.
- NAV-12: Each dashboard's first section is a "To complete" list; every row links to the exact item that needs action, never to a generic list.
- NAV-12a: Each row has one primary action button that opens the form or item directly (for example "Fill today's logbook", "Fill survey", "Review"), the due date and an overdue mark.
- NAV-12b: Rows are sorted with blocking items first (pending survey or 360), then overdue items, then by due date.
- NAV-12c: Below the list, a "Quick actions" row offers the two or three actions the role performs most often and that are always available (student: add activity, mark today as no PBL activity, open task board; lecturer: open review queue; coordinator: open current block).
- NAV-12d: When nothing is outstanding, the list shows one line saying so with the next upcoming due date, and no illustration.
- NAV-12e: Dashboard rows, sidebar count badges and reminders read the same set of outstanding items (PRD-15 REM-2).
- NAV-13: Dashboards contain no decorative stat-card grid and no greeting copy; counts appear only as queue section headers or in a compact summary table.
- NAV-14: A user with no role sees an explanatory page with a contact instruction, and an admin never sees it.

| Role | "To complete" items |
|---|---|
| Student | Today's logbook not filled (fill or mark no PBL activity); unaccounted days this week; week not submitted; week needing revision; pending survey and 360 per milestone; deliverables due or in revision; submission blocked by a teammate's pending form (names shown); tasks assigned to me and due; consultation to confirm, upcoming, or below the block minimum; team invitations (self-formation); grades released |
| Lecturer | Own pending survey; weekly logbooks I have not reviewed (oldest first, those past 7 days marked as missed); resubmitted weeks whose revision I requested; deliverables awaiting review; assessments to grade for my courses; milestone gates awaiting decision; consultation requests and consultations today; defense or expo scoring assigned to me; items escalated from students (PRD-15) |
| Coordinator | Proposals awaiting approval; milestones due to open or close; waiver requests; teams blocked by pending obligations; lecturers blocked by a pending survey; lecturers with missed logbook reviews; students not yet in a team; stale revision requests; verdicts to set; blocks in setup with missing configuration; partner data to enter; items escalated from lecturers |
| Kaprodi, kajur | Kaprodi: projects to approve, OBE reports to finalize. Kajur has nothing to complete and the page opens on the overview. Both: program or department overview by block (progress, attainment); lecturer activity outliers; survey trend summary |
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

- NAV-25: Below 1024px the whole menu is a bottom sheet opened from the bottom bar; it traps focus, closes on Escape, on a tap outside and on navigation, and its open and close buttons have accessible names. It also holds the text size and theme settings (D67).
- NAV-26: Hub tabs scroll horizontally with the active tab kept in view.
- NAV-27: Below 1024px a bottom bar shows Home, three destinations chosen by role, and Menu. There is no other menu button (D67).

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
| Fixed order does not match real use | Aggregate visit counts per role and route (NAV-5f); order corrected in a release |
| Direct sidebar items duplicate hub tabs and confuse | They open the same URL as the tab and highlight both the item and the hub tab |
| Dashboard queries become slow | Per-role query classes with eager loading and counts; pagination of queue sections; measured against the demo seed of PRD-12 |
| Route renames break notifications and bookmarks | Keep existing route names; add redirects for any URL that changes |
| Users confused by forced light theme | Toggle remains visible; "System" option returns after full migration |

## Dependencies

- PRD-02 for policies and abilities; PRD-06 for `Tabs`, `Toast`, `Breadcrumbs`, `PageHeader`, `DropdownMenu`.
- PRD-14 for logbook items and PRD-15 for the shared outstanding-items source, the bell and the manual reminder action on queue rows (a lecturer or coordinator can send a reminder from a row; a link to reminder preferences is in the user menu).
- PRD-13 for the obligations page and counts; PRD-11 for partner, lecturer-activity and repository entries; PRD-10 for Curriculum entries. Menu items for unbuilt features are added with those PRDs, not before.

## Decisions

Taken by the owner on 2026-12-31 (see `DECISIONS.md`).

- The menu is ordered by frequency of use, fixed per role and not adaptive per user.
- The student's Logbook item opens the current week with today expanded; the lecturer's review queue is grouped by block and team with a type filter.
- The dashboard gives shortcuts to what the user still has to complete.

## Open questions

1. Should the mobile bottom bar be kept (decided at mock review)?
2. For a user holding several roles (for example lecturer and program_coordinator), is the dashboard chosen by highest role or is a role switch needed?
3. Should students see the Projects list of other blocks or only their own?
4. Does kajur need a distinct dashboard from kaprodi, or the same page scoped to department?
5. (Decided: fixed per role.)
6. (Decided: the current week with today expanded, NAV-5c-1.)
7. (Decided: by block, then team, with a type filter, NAV-5c-2.)
8. (Decided: the per-role orders stand as estimates and are corrected from measured use, NAV-5f.)

## Implementation status

As of 2027-01-01, for lecturers and students:

- Done: role-ordered sidebar and bottom bar with the Review queue count (NAV-5, NAV-5a, NAV-5d); Logbook, Tasks and My team shortcuts (NAV-5c); the Review queue with a type filter (NAV-5c-2); the team hub with tabs (NAV-9, NAV-26); dashboard rows that open the filtered queue or the team's own page.
- Partly done: the Logbook item opens the logbook, not today's entry (NAV-5c-1 waits for PRD-14).
- Not done: block hub, breadcrumbs, flash toasts, per-role dashboard pages and "To complete" lists, menu items of unbuilt features, and links to the analytics, reports, rubrics, student import and teaching evaluation pages.

## Out of scope

- Global search and command palette.
- Real-time updates of queues and notifications (polling or websockets).
- Customizable dashboards.
