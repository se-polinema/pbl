# PRD-09: Page migration and redesign

Status: Draft
Date: 2026-12-31
Depends on: PRD-02-authorization.md, PRD-05-modular-monolith.md (module names only), PRD-06-design-system.md, PRD-07-navigation-and-shell.md, PRD-08-internationalization.md
Related: PRD-01-baseline-and-bug-fixes.md, PRD-11-feature-completion.md, PRD-13-milestone-surveys-and-360.md, docs/audit/2026-12-frontend.md

## Problem

All 47 rendered pages are built from ad-hoc markup with raw palette classes, and many are functionally incomplete (confirmed by reading unless marked):

- 16 pages with forms show no validation errors: Logbook, Consultations, Defense, Deliverables Index and Show, Expo, Milestones, ObeReport, PeerAssessment, Rubrics Index and Show, Tasks, TeachingEvaluation, Projects/Show, Blocks/Show and the comment form on the public project page.
- Only 5 of 18 tables can scroll horizontally; `Tasks/Board.vue:40` is a fixed four-column grid with no breakpoint.
- `Teams/Show.vue:162-219` asks users to type numeric user and project ids; `Blocks/Show.vue:152-158` asks for student ids but offers only a class-name input.
- 5 native `confirm()` calls (`Teams/Show.vue:25,31,49`, `Milestones/Show.vue:150,155`) and one hand-rolled modal (`Deliverables/Index.vue:48`).
- 8 paginators render labels with `v-html`.
- `Auth/SiakadLogin.vue` shows the NIM error twice (lines 26-28 and 37).
- Public showcase: the home page `ProjectCard` is defined with a runtime `template:` string (`Pages/Public/Showcase/Home.vue:74-106`) while `vite.config.js` has no alias to the compiler-included Vue build, so featured and trending cards cannot render (confirmed by reading the build configuration; to be reproduced in a browser). `ProjectPage.vue:191` always starts `isFollowing` as false; clap failures are swallowed (`ProjectPage.vue:205-207`); `prose` is used without the typography plugin (`ProjectPage.vue:61`).
- The showcase hero is a solid indigo band with a centered headline and three large numbers, and uses emoji as placeholders and metrics.
- `StatCard.vue:22` uses a plain `<a>`, causing full page reloads.

## Goals

- Every page uses the tokens and `ui/` components of PRD-06 inside the shell of PRD-07, in both locales of PRD-08.
- Every form reports errors; every table works on a phone; every destructive action is confirmed through `ConfirmDialog`.
- The owner approves the visual direction on a mock before any page is migrated.
- Known page-level bugs are fixed during migration.

## Non-goals

- New features; pages for new features are specified in PRD-10, PRD-11 and PRD-13 and follow the same definition of done.
- Backend restructuring (PRD-05). Controllers change only to supply `can`, `breadcrumbs`, translated labels and whitelisted data.
- Charts beyond what exists today.

## Users and roles affected

All roles and anonymous visitors.

## Requirements

### Gate

- PAGE-1: Before any page is migrated, a static mock of three screens (lecturer dashboard, team hub on the Logbook tab, block index table) in light and dark, desktop and 375px, is published for the owner, and migration starts only after the owner approves the direction.
- PAGE-2: The mock uses only tokens and components specified in PRD-06 and realistic Indonesian content from the demo seed (PRD-12).

### Definition of done for a page

- PAGE-3: A page is done only when all of the following hold:
  1. It lives under `resources/js/Pages/<Module>/` matching the module names of PRD-05.
  2. It has no layout wrapper in its template and renders `PageHeader` with title, breadcrumbs and actions.
  3. It contains no raw palette class, gradient, emoji or glyph icon, native `confirm()`, or `v-html` (`npm run lint:ui` passes with the page removed from the allow-list).
  4. Every button, input, table, badge, dialog, tab, pagination and empty state is a `ui/` component.
  5. Every form field is wrapped in `Field` and shows its validation error; non-field errors are shown at form level; submit buttons show a loading state and are disabled while processing.
  6. Entity pickers use `Combobox` or `Select`; no field asks for a numeric id.
  7. Every table is a `DataTable` that scrolls horizontally or collapses to a stacked list below 640px.
  8. Lists have an empty state with a next action where one exists, and a loading state for deferred data.
  9. Actions are rendered only when the matching `can` ability is true.
  10. All text comes from translation keys and is present in `id` and `en`; statuses use `StatusBadge`.
  11. It is fully operable by keyboard, has one `h1`, and an axe scan reports no serious or critical violation.
  12. It renders correctly in light and dark, at 375px, 768px and 1280px.
  13. Internal links use Inertia `Link`.
  14. Its Inertia feature test (page component name and required props) passes for an allowed role and returns 403 for a disallowed one.

### Page folders

- PAGE-3a: Pages move to these folders, which follow the module names of PRD-05; the Inertia component name changes with the move.

| Current folder under `Pages/` | New folder |
|---|---|
| `Auth`, `Profile`, `Students` | `Identity/Auth`, `Identity/Profile`, `Identity/StudentImport` |
| `Blocks` | `PblCycle/Blocks` |
| `Projects`, `Teams` | `Teams/Projects`, `Teams/Teams` |
| `Tasks`, `Milestones`, `Consultations` | `Workspace/Tasks`, `Workspace/Milestones`, `Workspace/Consultations` |
| `Logbook` | `Logbook` |
| `Deliverables`, `Originality` | `Submissions/Deliverables`, `Submissions/Originality` |
| `Rubrics`, `Assessments`, `PeerAssessment`, `Contributions`, `Defense`, `Expo` | `Assessment/Rubrics`, `Assessment/Grades`, `Assessment/Peer360`, `Assessment/Contributions`, `Assessment/Defense`, `Assessment/Expo` |
| `Analytics`, `Reports`, `ObeReport`, `TeachingEvaluation` | `Reporting/Analytics`, `Reporting/Exports`, `Reporting/ObeReport`, `Reporting/TeachingEvaluation` |
| `Showcase` (moderation), `Public/Showcase` | `Showcase/Moderation`, `Showcase/Public` |
| `Dashboard.vue`, `Notifications`, `Admin`, `AuditLog` | `Platform/Dashboard`, `Platform/Notifications`, `Platform/Settings`, `Platform/AuditLog` |

The layout resolver of PRD-07 NAV-1 keys on `Identity/Auth/` and `Showcase/Public/` after the move. The checklist below uses the current names.

### Order and per-area checklist

- PAGE-4: Pages are migrated in the order of the steps below; a step is merged only when every page in it meets PAGE-3.
- PAGE-5: A Breeze component or legacy shared component is deleted in the step that removes its last use.

**Step 1: Shell, auth, profile, notifications**

- [ ] `Layouts/AuthenticatedLayout`, `GuestLayout`, `PublicLayout`, `Sidebar`, `NavItem`, top bar (PRD-07)
- [ ] `Auth/Login` (single language, Google and SIAKAD buttons from `ui/Button`)
- [ ] `Auth/SiakadLogin` (fix duplicated NIM error)
- [ ] `Auth/ForgotPassword`, `ResetPassword`, `ConfirmPassword`, `VerifyEmail`
- [ ] `Auth/Register` removed together with its route (PRD-03)
- [ ] `Profile/Edit` and its three partials; `DeleteUserForm` uses `ConfirmDialog`
- [ ] `Notifications/Index`
- [ ] Error pages (403, 404, 419, 500, 503)
- [ ] Delete `Welcome.vue`, `NavLink`, `ResponsiveNavLink`, `ApplicationLogo` (replaced by wordmark)

**Step 2: Dashboards**

- [ ] `Dashboard/Student`, `Lecturer`, `Coordinator`, `Head`, `Admin` (PRD-07 "To complete" list with action shortcuts and quick actions); `Dashboard/Partner` arrives with PRD-11
- [ ] Delete `Dashboard.vue` and `StatCard.vue`

**Step 3: Blocks and projects**

- [ ] `Blocks/Index` (search, status filter, sortable columns)
- [ ] `Blocks/Show` as hub Overview; Enrollment tab with a working student picker
- [ ] `Blocks/Create` wizard with `Stepper`; errors shown on the step that owns the field
- [ ] `Projects/Index`, `Projects/Show`, `Projects/Create`
- [ ] `Students/Import` (file field, result summary from flash)

**Step 4: Team hub**

- [ ] `Teams/Index`, `Teams/Create`
- [ ] `Teams/Show` as hub Overview; member and project pickers replace id inputs; remove, transfer and assign actions gated by `can` and confirmed by `ConfirmDialog`
- [ ] `Tasks/Board` (columns stack or scroll on mobile; keyboard-accessible move actions; assignee `Combobox` limited to team members)
- [ ] `Milestones/Show` (checklist, gate decision, feedback)
- [ ] `Consultations/Index`

**Step 5: Evidence and submissions**

- [ ] `Logbook/Index` (week strip with status and late marks; day-grouped activities with quick-add and one-click "no PBL activity"; evidence per activity; review thread with reviewer names and versions; PRD-14)
- [ ] `Deliverables/Index`, `Deliverables/Show` (version history, revision request, accept and reject dialogs)
- [ ] `Originality/Show` (`report_url` rendered only when it is an `https:` URL, per PRD-04)

**Step 6: Assessment**

- [ ] `Rubrics/Index`, `Rubrics/Show` (criterion editor with CPMK picker)
- [ ] `Assessments/Show`, `Assessments/Attainments`
- [ ] `PeerAssessment/Index` rebuilt as the guided 360 form (PRD-13)
- [ ] `Contributions/Index`
- [ ] `Defense/Show`, `Expo/Show` (`Rating` replaces star glyph buttons)

**Step 7: Reporting**

- [ ] `Analytics/Block`, `Analytics/Program`, `Analytics/Department`
- [ ] `Reports/Index`, `ObeReport/Show`
- [ ] `TeachingEvaluation/Index`

**Step 8: Administration**

- [ ] `Admin/Settings`, `AuditLog/Index` (filters as `Field` controls), `Showcase/Moderation`

**Step 9: Public showcase**

- [ ] `Public/Showcase/Home`, `Browse`, `ProjectPage` per the showcase requirements below

### Public showcase redesign

- PAGE-6: `ProjectCard` is the single-file component `resources/js/Components/Showcase/ProjectCard.vue` (extracted by PRD-01 BASE-9 to fix the blank cards), rebuilt here on tokens, used by Home and Browse, and the featured and trending grids render cards in a production build.
- PAGE-7: The home page has no full-width colored hero band, no centered headline with a three-number strip, and no emoji; it opens with the wordmark, one sentence of purpose, and the featured projects.
- PAGE-8: A project without a cover image shows a typographic placeholder (title initial or program code on `surface-sunken`), not an emoji.
- PAGE-9: Clap and view counts are shown with `@lucide/vue` icons and text labels.
- PAGE-10: The project page initializes the follow state from a server prop for logged-in users.
- PAGE-11: A failed clap, follow or comment request shows an error toast and reverts the optimistic state.
- PAGE-12: The project story (problem, solution, impact) uses the `text-base` reading scale with a measure of 60 to 75 characters; the unused `prose` class is removed or the typography plugin is added and themed by tokens.
- PAGE-13: The public payload for a project contains, for each team member, only display name and avatar (enforced by PRD-03; verified here in the page test).
- PAGE-14: Browse keeps search, program filter and sort; filters are reflected in the URL and work without JavaScript-only state.
- PAGE-15: Public pages set a meaningful title and description per project and an `og:image` only from an `https:` cover URL.

## Acceptance criteria

- The owner's approval of the mock is recorded in the pull request that starts Step 1 (PAGE-1).
- `scripts/lint-ui` allow-list is empty at the end of Step 9 and `npm run lint:ui` passes for all of `resources/js` (PAGE-3.3).
- `grep -R "confirm(" resources/js` and `grep -R "v-html" resources/js` return nothing (PAGE-3.3).
- For each seeded role, a browser walk at 375px and 1280px, light and dark, `id` and `en`, completes that role's main flow with no layout break (PAGE-3.12).
- Submitting each form with invalid data shows the field errors (one feature test per form asserting `errors`, plus the browser walk) (PAGE-3.5).
- An axe run on one page per step reports no serious or critical violation (PAGE-3.11).
- In a production build, the showcase home renders featured and trending cards (PAGE-6); a logged-in follower sees "Following" on load (PAGE-10).
- No Breeze component file remains in `resources/js/Components/` (PAGE-5).
- `php artisan test` and `npm run build` pass after every step.

## Technical approach

- One branch and pull request per step; within a step, one commit per page so review is by page.
- Page moves use `git mv` first, then edits, so history follows the file. Controller `Inertia::render()` names change in the same commit as the move.
- Each step extends the demo seed where a page needs data it lacks (PRD-12).
- Pages keep their current props contract unless PRD-03 requires whitelisting; prop changes are covered by updating the page's Inertia test.
- The mock is a static HTML artifact built from the real token CSS, so approved values transfer directly to `resources/css/app.css`.
- Use the `frontend-design` skill when building the mock and the first page of each step.

## Affected files

- Every file under `resources/js/Pages/`, `resources/js/Layouts/` and `resources/js/Components/`
- Controllers that render pages (component names, `can`, `breadcrumbs`)
- `tests/Feature/<Module>/*PageTest.php` (new or updated)
- `scripts/lint-ui` allow-list

## Risks and mitigations

| Risk | Mitigation |
|---|---|
| Long period with mixed old and new pages | Shell and tokens first so old pages inherit canvas, font and navigation; steps ordered by daily use |
| Regressions in flows with little HTTP test coverage (Sprint 2 to 8 tests are service-level) | PAGE-3.14 adds an Inertia test per page; PRD-02 adds authorization tests before migration |
| Scope creep into new features | Missing behavior is logged against PRD-11; only bugs listed in this PRD are fixed here |
| Module folder names change after pages move | Page moves wait for the corresponding module extraction of PRD-05, or use the final module names from PRD-05's table |
| Mock approved but real data looks different | Mock uses demo-seed content (PAGE-2) |

## Dependencies

- PRD-06 components, PRD-07 shell and hubs, PRD-08 translation mechanism and term table, PRD-02 abilities, PRD-12 demo data for review.

## Open questions

1. Should Analytics pages gain charts in Step 7, or stay tabular until a chart library is chosen (PRD-06 open question 3)?
2. Does the task board need drag and drop, or are keyboard-accessible move actions sufficient?
3. Is the folder mapping of PAGE-3a acceptable, in particular `Assessments` becoming `Assessment/Grades` and `PeerAssessment` becoming `Assessment/Peer360`?
4. Should the showcase home show program-level statistics at all, and if so where?

## Out of scope

- Email templates and the OBE PDF layout.
- Native mobile application.
- Offline support.
