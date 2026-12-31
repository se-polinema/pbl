# Frontend and UX audit, December 2026

Scope: `resources/js`, `resources/css`, `resources/views`, Tailwind and Vite configuration at commit `f7ef201`. Method: reading and grep counts; a production build was run and succeeds. Nothing was viewed in a browser, so rendering claims are marked.

The redesign that follows from this audit is specified in `docs/prd/PRD-06-design-system.md` to `PRD-09-page-migration.md`.

## Summary

1. The generic look is unmodified Laravel Breeze: Figtree, gray plus indigo, white shadowed cards. There are few flashy effects to remove (2 gradients, no animations); what is missing is any design decision.
2. 22 of the 47 rendered pages cannot be reached from the interface.
3. 8 rendered pages have no layout: no sidebar, no top bar, no way back.
4. Success messages are almost never shown: controllers set about 60, the flash data is not shared with the frontend.
5. Dark mode covers 1 page of 47, yet switches on from the operating-system preference.
6. English and Indonesian are mixed page by page; there is no translation layer.
7. The showcase home cards cannot render (build configuration; not yet seen in a browser).

## Inventory

- Plain JavaScript, `<script setup>` throughout. About 7,075 lines. No `ui/` folder, no stores.

| Folder | Files |
|---|---|
| root (`app.js`, `ssr.js`, `bootstrap.js`, `menu.js`) | 4 |
| `Components/` (flat) | 22 |
| `Layouts/` (Authenticated, Guest, Public) | 3 |
| `composables/` (`useTheme.js`) | 1 |
| `Pages/` | 51: 47 rendered by controllers, 3 profile partials, 1 dead `Welcome.vue` |

Rendered pages by area:

| Area | Pages |
|---|---|
| Public (3) | Showcase Home, Browse, ProjectPage |
| Auth (7) | Login, Register, ForgotPassword, ResetPassword, VerifyEmail, ConfirmPassword, SiakadLogin |
| Shell and account (3) | Dashboard, Notifications, Profile/Edit |
| Blocks and projects (6) | Blocks Index, Show, Create; Projects Index, Show, Create |
| Teams and work (9) | Teams Index, Show, Create; Tasks/Board; Milestones/Show; Deliverables Index, Show; Logbook; Consultations |
| Assessment (9) | Assessments Show, Attainments; Rubrics Index, Show; PeerAssessment; Contributions; Defense; Expo; Originality |
| Reporting (6) | Analytics Block, Program, Department; ObeReport; Reports; TeachingEvaluation |
| Admin and staff (4) | Admin/Settings, AuditLog, Showcase/Moderation, Students/Import |

## Design system state

There are no design tokens: no CSS variables, no custom colors, no `@layer`, no `@apply`.

- `tailwind.config.js`: `darkMode: 'class'`; the only extension is `fontFamily.sans: ['Figtree', ...]`; the only plugin is `@tailwindcss/forms`.
- `resources/css/app.css`: the three `@tailwind` directives and nothing else.
- `resources/views/app.blade.php`: loads Figtree 400, 500, 600 from fonts.bunny.net (line 11). Weight 700 is used widely and not loaded. Inline script applies the dark class before paint (14-22).
- `package.json`: runtime dependencies are `axios` and `lucide-vue-next` only. No headless component library, chart library or i18n library. `@tailwindcss/vite ^4` is listed and unused. `lucide-vue-next` is deprecated upstream in favor of `@lucide/vue`.
- `ProjectPage.vue:61` uses `prose`; the typography plugin is not installed.

Raw palette usage (occurrences): gray 892, indigo 257 in 53 files, green 122, red 110, blue 54, yellow 50, amber 46, orange 20, teal 9, purple 4.

Shape usage: `rounded-lg` 135, `rounded-md` 75, `rounded-full` 63, `rounded-xl` 20, `shadow-sm` 58, `shadow-md` 5.

## Template patterns

| Pattern | Count | Examples |
|---|---|---|
| `bg-gradient-to` | 2 | `Public/Showcase/Browse.vue:59`, `Home.vue:82` (indigo to purple) |
| indigo classes | 257 | `Defense/Show.vue:103`, `TeachingEvaluation/Index.vue:107`, `Home.vue:14` |
| `backdrop-blur` | 2 | `Layouts/AuthenticatedLayout.vue:65`, `Components/BottomNav.vue:16` |
| `shadow-xl` | 2 | `Deliverables/Index.vue:49`, `Components/Modal.vue:115` |
| `hover:shadow-md` cards | 4 | `Teams/Index.vue:36`, `StatCard.vue:26`, `Browse.vue:57`, `Home.vue:78` |
| `animate-`, hover scale | 0 | none |

Emoji and glyphs used as icons:

- Rocket as missing-cover placeholder: `Home.vue:83`, `Browse.vue:66`
- Clap and eye as metrics: `Home.vue:100-101`, `Browse.vue:79-80`, `ProjectPage.vue:44-56`
- Star `ProjectPage.vue:26`; graduation cap `Login.vue:124`; folder `Students/Import.vue:61`; waving hand `Dashboard.vue:75`
- Check and empty box as table status: `PeerAssessment/Index.vue:94-96`
- Star glyph as rating buttons: `Expo/Show.vue:72,97`, `TeachingEvaluation/Index.vue:72,100`
- Cross and arrow glyphs as controls: `Blocks/Create.vue:134,171`

Layout and copy:

- Hero: solid indigo band, centered headline, one sentence, three large numbers (`Home.vue:14-35`).
- Dashboard: four stat cards with tinted icon squares for students (`Dashboard.vue:92-121`), again for lecturers (271-280), and a third set of tinted number tiles (356-375).
- Stock copy: "Welcome back, X / Here's what's happening in your PBL workspace." (`Dashboard.vue:75-78`), "All caught up!" (323).

## Key screens

**Landing.** `/` renders `Public/Showcase/Home`: hero, featured grid, trending grid. `ProjectCard` is defined with a runtime `template:` string (`Home.vue:74-106`) and `vite.config.js` has no alias to the Vue build that includes the template compiler, so the cards render nothing. Evidence: build configuration read; confirm in a browser.

**Browse and project page.** Filter bar, card grid, pagination. On the project page `isFollowing` always starts false (`ProjectPage.vue:191`) and clap failures are swallowed (205-207).

**Login.** Breeze card, divider, Google button, optional SIAKAD button. English and Indonesian side by side. `SiakadLogin.vue` uses different input and button styles and shows the NIM error twice (26-28 and 37).

**Authenticated layout.** Fixed 256px sidebar on desktop; drawer plus five-slot bottom bar on mobile. Menus come from `menu.js`, filtered by role: Main (Dashboard, Blocks, Projects, Teams, Notifications), Staff (Moderation, Audit Log), Admin (Settings). The active state needs an exact route match (`NavItem.vue:11`), so detail pages highlight nothing.

**Dashboard.** One 453-line file branching by role. Admins have no branch and see "No role assigned... contact your administrator" (`Dashboard.vue:27,439-449`). Action queues link to generic lists: "Logbooks to Verify" goes to the teams index (287-294). `StatCard.vue:22` uses a plain anchor and causes a full page reload.

**Typical index (`Blocks/Index.vue`).** One white card, five-column table, raw status values, hand-written pagination. No search, filter or sort.

**Typical forms.** `Projects/Create.vue` is one long column; `Blocks/Create.vue` is a three-step wizard. Field markup is repeated by hand on every page.

## Pages with no inbound link (22)

Checked by searching every route name in `resources/js` and URL generation in notifications, services and listeners.

- Tasks/Board, Milestones/Show, Deliverables Index and Show, Logbook, Consultations
- Rubrics Index and Show, Assessments Show and Attainments, PeerAssessment, Contributions
- Defense, Expo, Originality, TeachingEvaluation
- Analytics Block, Program and Department; Reports; ObeReport; Students/Import

`Teams/Show.vue` and `Blocks/Show.vue` are the natural hubs and link to none of them.

## Pages with no layout (8)

Tasks/Board, Milestones/Show, Deliverables Index and Show, Rubrics Index and Show, Assessments Show and Attainments.

## Broken or placeholder interface

- `Teams/Show.vue:162-219` asks users to type numeric user and project ids, and shows the lecturer-only form, the remove buttons and the leadership transfer to everyone.
- `Blocks/Show.vue:152-158` says to enter student ids but has only a class-name input.

## Consistency

| Element | State |
|---|---|
| Solid buttons | 45 distinct class strings across 61 instances |
| Breeze buttons | `PrimaryButton` in 8 files; `SecondaryButton`, `DangerButton` in 1. Uppercase dark gray, unlike the indigo buttons elsewhere |
| Breeze inputs | `TextInput`, `InputLabel`, `InputError` in auth and profile only; no domain page uses them |
| Raw input styles | At least 10 class variants |
| Tables | 18 raw tables in 16 files, no shared component |
| Modals | `Modal.vue` used once; one hand-rolled overlay (`Deliverables/Index.vue:48`); 5 native `confirm()` calls (`Teams/Show.vue:25,31,49`, `Milestones/Show.vue:150,155`) |
| Cards | About 20 variants |
| Status pills | Color maps redefined per page |
| Pagination | 8 hand-written copies; active color indigo in some, blue in others |
| Empty states | About 25 plain text lines |
| Loading | `form.processing` with opacity or text swap; no skeletons |
| Toasts | None |
| Unused components | `NavLink`, `ResponsiveNavLink` |

Flash messages: `HandleInertiaRequests` shares `auth`, `terms`, `activeTermId` and `ziggy`, not `flash`. The one page that reads it (`Students/Import.vue:50`) never receives a value.

## UX gaps

**Dark mode.** `dark:` appears 176 times in 12 files (Dashboard, AuthenticatedLayout, 10 components). 46 of 47 pages have none. Page titles use dark gray text on a dark top bar.

**Responsive.** Navigation is handled. 5 of 18 tables have a horizontal scroll wrapper. The task board is a fixed four-column grid with no breakpoint (`Tasks/Board.vue:40`).

**Accessibility.**

- `aria-*` in 2 files.
- Labels are tied to inputs with `for` only in auth and profile forms.
- Mobile menu and drawer close buttons have no accessible name (`AuthenticatedLayout.vue:67`, `Sidebar.vue:33`).
- Dropdown trigger is a clickable `div` with no expanded state (`Dropdown.vue:51`).
- `focus-visible` is never used.
- `text-gray-400` on 58 lines of body text, about 2.5:1 on white; text sizes go down to 10px.

**Language.** No i18n library, no `lang/` folder, page declares `lang="en"`. Mostly English: Dashboard, Blocks, Projects, Logbook, Notifications, Admin, auth, profile. Mostly Indonesian: Teams, Deliverables, Tasks, Defense, Analytics, Reports, Moderation, showcase. Raw enum values such as `under_review` are shown to users.

**Validation errors.** No error display on: Logbook, Consultations, Defense, Deliverables (both), Expo, Milestones, ObeReport, PeerAssessment, Rubrics (both), Tasks, TeachingEvaluation, Projects/Show, Blocks/Show, project page comments.

**Wayfinding.** No breadcrumbs. Two pages have a back link. Search exists only on public Browse; filters only there and in the audit log.

## Brand assets

- `public/favicon.ico` is a 0-byte file. No other images in `public/` or `resources/`.
- The logo is the default three-square SVG (`Components/ApplicationLogo.vue`). The public site says "PBL Showcase", so the product has two names.
- No Polinema logo or colors anywhere. The only non-default color is navy `#1e3a5f` in `resources/views/pdf/obe-report.blade.php`.
