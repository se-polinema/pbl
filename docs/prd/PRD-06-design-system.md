# PRD-06: Design system

Status: Draft
Date: 2026-12-31
Depends on: PRD-02-authorization.md (only for `can` props consumed by components; tokens and components can start in parallel)
Related: PRD-07-navigation-and-shell.md, PRD-08-internationalization.md, PRD-09-page-migration.md, docs/audit/2026-12-frontend.md

## Problem

The frontend has no design system. Evidence from the frontend audit (confirmed by reading; counts are grep occurrences in `resources/js`):

- `tailwind.config.js` extends only `fontFamily.sans` (Figtree); `resources/css/app.css` contains only the three `@tailwind` directives. There are no CSS variables and no semantic color names.
- Raw palette classes are used directly in pages: gray 892 times, indigo 257 times in 53 files, plus green, red, blue, yellow, amber, orange, teal and purple.
- There are 45 distinct solid-button class strings across 61 instances, at least 10 input class variants, about 20 card variants, 18 raw `<table>` elements with no shared component, 8 hand-written pagination blocks, and status-pill color maps redefined per page.
- Breeze components (`PrimaryButton`, `TextInput`, `InputLabel`, `InputError`) are used only in auth and profile pages; no domain page uses them.
- Emoji and text glyphs are used as icons (for example `Pages/Public/Showcase/Home.vue:83,100-101`, `Pages/Dashboard.vue:75`, `Pages/PeerAssessment/Index.vue:94-96`).
- `font-bold` (700) is used widely but only weights 400, 500 and 600 are loaded (`resources/views/app.blade.php:11`).
- Accessibility: `focus-visible` is never used; `text-gray-400` body text (about 2.5:1 on white) appears on 58 lines; labels are not linked to inputs outside auth and profile; the dropdown trigger is a `<div @click>` (`Components/Dropdown.vue:51`).
- `lucide-vue-next` is deprecated upstream in favor of `@lucide/vue` (confirmed by run: `npm install` prints the deprecation notice).

The result looks like an unmodified starter kit, behaves inconsistently and cannot be restyled without editing every page.

## Goals

- One source of truth for color, type, spacing, radius and density, expressed as tokens.
- A small, owned component library that every page uses, built on accessible headless primitives.
- An institutional, dense visual direction suited to a data-heavy academic tool.
- Official Polinema branding can be applied later by editing token values only.

## Non-goals

- Migrating individual pages (PRD-09).
- Navigation and layout structure (PRD-07).
- Translation of component text (PRD-08); components only accept already-translated strings or translation keys.
- Adopting a third-party styled component kit.
- Moving to Tailwind v4.

## Users and roles affected

All roles and anonymous showcase visitors see the result. Developers are the direct users of the tokens and components.

## Requirements

### Tokens

- DS-1: `resources/css/app.css` defines the color tokens below as CSS variables on `:root` (light) and `.dark` (dark).
- DS-2: `tailwind.config.js` maps each token to a semantic color name so classes such as `bg-surface`, `text-muted`, `border-border` and `bg-accent` exist.
- DS-3: No file under `resources/js` uses a raw Tailwind palette class (`{bg,text,border,ring,from,to,via,divide,outline,fill,stroke}-{gray,slate,zinc,neutral,stone,red,orange,amber,yellow,lime,green,emerald,teal,cyan,sky,blue,indigo,violet,purple,fuchsia,pink,rose}-*`), except inside `resources/js/Components/ui/` where none are needed either.
- DS-4: Every text and background token pair used for body text meets WCAG AA contrast (4.5:1) in both light and dark sets; pairs used for large text and UI boundaries meet 3:1.

| Token | Role | Light (placeholder) | Dark (placeholder) |
|---|---|---|---|
| `--color-canvas` | Page background | cool gray 50 | near-black blue-gray |
| `--color-surface` | Panels, tables, form areas | white | one step above canvas |
| `--color-surface-raised` | Dialogs, menus, popovers | white | two steps above canvas |
| `--color-surface-sunken` | Table header, inset areas | cool gray 100 | one step below surface |
| `--color-border` | Default 1px borders | cool gray 200 | cool gray 700 |
| `--color-border-strong` | Input borders, dividers that must be seen | cool gray 400 | cool gray 500 |
| `--color-text` | Primary text | cool gray 900 | cool gray 50 |
| `--color-text-muted` | Secondary text, meets 4.5:1 | cool gray 600 | cool gray 300 |
| `--color-text-subtle` | Placeholders and disabled only, never body text | cool gray 500 | cool gray 400 |
| `--color-accent` | Primary action, active navigation, links | `#1e3a5f` | lightened navy that meets contrast on dark surface |
| `--color-accent-hover` | Hover and pressed state of accent | darker navy | lighter navy |
| `--color-accent-contrast` | Text on accent | white | near-black |
| `--color-accent-subtle` | Selected row, active tab background | navy at low tint | navy at low tint on dark |
| `--color-focus` | Focus ring | accent-derived, 3:1 against surface | same rule |
| `--color-success`, `-subtle`, `-text` | Positive status | green family | adjusted |
| `--color-warning`, `-subtle`, `-text` | Attention status | amber family | adjusted |
| `--color-danger`, `-subtle`, `-text` | Destructive action, error | red family | adjusted |
| `--color-info`, `-subtle`, `-text` | Neutral information | blue-gray family | adjusted |

The navy accent `#1e3a5f` is a placeholder taken from `resources/views/pdf/obe-report.blade.php`; exact light and dark values are fixed at implementation and replaced when official Polinema colors are supplied.

### Type

- DS-5: The UI font is a self-hosted variable font served from `public/` or bundled by Vite; `resources/views/app.blade.php` no longer loads from `fonts.bunny.net`.
- DS-6: The font face is chosen at implementation time and is neither Figtree nor Inter; every weight used in the codebase is actually loaded.
- DS-7: Numeric columns (grades, counts, percentages, dates in tables) use tabular numerals.
- DS-8: The type scale is limited to the steps below; no text is rendered below 12px.

| Step | Size / line height | Use |
|---|---|---|
| `text-xs` | 12 / 16 | Table meta, badges, hints |
| `text-sm` | 14 / 20 | Base body, form controls, table cells |
| `text-base` | 16 / 24 | Long-form reading (showcase story, feedback) |
| `text-lg` | 18 / 28 | Section headings |
| `text-xl` | 20 / 28 | Page title |
| `text-2xl` | 24 / 32 | Public showcase headings only |

### Spacing, radius, elevation, density

- DS-9: Radius is limited to `rounded-sm` (2px, badges), `rounded` (4px, controls) and `rounded-md` (6px, panels and dialogs); `rounded-full` is allowed only for avatars and status dots.
- DS-10: Panels are flat with a 1px `border-border`; box shadows are allowed only on `surface-raised` layers (dialog, menu, popover, toast).
- DS-11: Spacing uses the 4px Tailwind scale; panel padding is 16px, form field vertical gap is 16px, page gutter is 24px desktop and 16px mobile.
- DS-12: Table rows are 36px high in default density and 44px on touch viewports; interactive controls are 32px high (36px for primary page actions) and at least 44px touch target on mobile.

### Icons

- DS-13: Icons come only from `@lucide/vue`; `lucide-vue-next` is removed from `package.json` (same change as PRD-04 HARD-5; whichever PRD is implemented first makes it).
- DS-14: No emoji or text glyph (for example `★`, `✕`, `→`, `✅`) is used as an icon or control in any template.
- DS-15: Icon-only controls have an accessible name.

### Components

- DS-16: `resources/js/Components/ui/` contains the components listed in the table below, each exported from `resources/js/Components/ui/index.js`.
- DS-17: Components with focus management, dismissal or roving focus are built on `reka-ui` primitives.
- DS-18: Every interactive component shows a visible `focus-visible` ring using `--color-focus`.
- DS-19: Every component renders correctly in light and dark sets without per-page `dark:` classes.
- DS-20: A development-only route `/_ui` (local environment only) renders every component in every variant and state as a living reference.

| Component | Props and variants | States | Accessibility behavior |
|---|---|---|---|
| `Button` | `variant`: primary, secondary, ghost, danger; `size`: sm, md; `as` (button, Inertia `Link`, `a`); `loading`; `icon` slot | hover, active, focus, disabled, loading | Native `button`; `aria-busy` while loading; disabled links not focusable |
| `Field` | `label`, `hint`, `error`, `required`, `for` | default, error | Wires `label for`, `aria-describedby` for hint and error, `aria-invalid` on the control |
| `Input` | `type`, `modelValue`, `prefix`/`suffix` slots | default, focus, error, disabled, readonly | Native input; inherits ids from `Field` |
| `Textarea` | `rows`, `autosize`, `maxlength` with counter | same as Input | Counter announced politely |
| `Select` | `options`, `modelValue`, `placeholder` | open, focus, error, disabled | Reka `Select`: arrow keys, typeahead, Escape |
| `Combobox` | `options` or async `search`, `modelValue`, `multiple`, item slot | loading, empty, error | Reka `Combobox`; used for user, project and course pickers in place of numeric id inputs |
| `Checkbox` | `modelValue`, `indeterminate`, label slot | checked, focus, disabled | Reka `Checkbox`; label clickable |
| `RadioGroup` | `options`, `modelValue`, `orientation` | focus, disabled | Roving tabindex, arrow keys |
| `Rating` | `max` (default 5), `modelValue`, `labels` | hover, focus, readonly | Radio group semantics with text labels; replaces `★` buttons |
| `DataTable` | `columns` (key, label, align, sortable, numeric), `rows`, `sort`, row `actions` slot, `empty` slot, `loading` | loading skeleton, empty, sorted | Real `table` markup, `scope` on headers, `aria-sort`, horizontal scroll wrapper with visible focus |
| `Pagination` | Laravel paginator `links`/`meta` | current, disabled | `nav` with label; current page `aria-current`; labels rendered as text, not `v-html` |
| `StatusBadge` | `domain` (for example `deliverable`, `logbook`, `team`), `value` | tone per status | Text label always present; color is never the only signal |
| `Dialog` | `open`, `title`, `description`, `size`, footer slot | open, closing | Reka `Dialog`: focus trap, Escape, return focus, labelled by title |
| `ConfirmDialog` | `title`, `message`, `confirmLabel`, `tone` (default, danger), promise-based `useConfirm()` | pending | `alertdialog` role; default focus on cancel for danger tone |
| `DropdownMenu` | trigger slot, `items` or item slots | open | Reka `DropdownMenu`; trigger is a `button` with `aria-expanded` |
| `Tabs` | `tabs` (key, label, href, count), `modelValue` or route-driven | active, focus | Reka `Tabs` or `nav` with `aria-current` when tabs are links |
| `Toast` | `tone`, `title`, `message`, `duration`; `useToast()` | entering, leaving | Live region; error toasts do not auto-dismiss |
| `EmptyState` | `icon`, `title`, `description`, action slot | n/a | Heading level configurable |
| `PageHeader` | `title`, `breadcrumbs`, actions slot, `description` | n/a | Renders the page `h1` |
| `Breadcrumbs` | `items` (label, href) | n/a | `nav aria-label`, last item `aria-current="page"` |
| `Stepper` | `steps`, `current` | complete, current, upcoming, error | Ordered list; current step announced |
| `Skeleton` | `lines`, `shape` | n/a | `aria-hidden`, parent sets `aria-busy` |
| `Avatar` | `name`, `src`, `size` | image, initials fallback | `alt` from name |
| `Panel` | `title`, `description`, actions slot, `padding` (default, none for tables) | n/a | Optional heading with configurable level; the one flat bordered container, replacing about 20 card variants |
| `Alert` | `tone` (info, success, warning, danger), `title`, body slot, `dismissible` | n/a | `role="alert"` for danger, `status` otherwise; used for form-level error summaries (PRD-07 NAV-16) and the pending-obligations notice (PRD-13) |
| `FileInput` | `accept`, `maxSize`, `multiple`, `modelValue` | idle, drag-over, selected, uploading with progress, error | Native file input kept focusable; file list announced; used by student import and deliverable upload (PRD-11) |
| `DateInput` | `modelValue`, `type` (date, datetime), `min`, `max` | default, focus, error, disabled | Native `input type="date"` or `datetime-local`, formatted by locale (PRD-08); used for schedules, due dates and audit-log filters |
| `Switch` | `modelValue`, label slot | on, off, focus, disabled | Reka `Switch`; `role="switch"`; used for settings and block configuration |
| `Progress` | `value`, `max`, `label` | n/a | `progressbar` role with text value (for example "3 of 5"); used by the 360 form and completion rates |
| `Tooltip` | `content`, trigger slot | open | Reka `Tooltip`; opens on focus as well as hover; never the only place information appears |

### Banned patterns and enforcement

- DS-21: The following do not appear in `resources/js`: `bg-gradient-*`, `from-*`/`via-*`/`to-*` color stops, `backdrop-blur*`, any `shadow*` class outside `resources/js/Components/ui/` (pages get elevation only through `Dialog`, `DropdownMenu`, `Toast` and `Tooltip`), emoji icons, raw palette classes, native `confirm(`, `alert(` or `prompt(`, and `v-html` for paginator labels.
- DS-22: A script `npm run lint:ui` (grep-based or ESLint with a Tailwind rule) fails when any pattern in DS-3, DS-14 or DS-21 is found; it runs in CI and locally.
- DS-23: Breeze components (`PrimaryButton`, `SecondaryButton`, `DangerButton`, `TextInput`, `InputLabel`, `InputError`, `Checkbox`, `Modal`, `Dropdown`, `DropdownLink`, `NavLink`, `ResponsiveNavLink`) are deleted once their last use is migrated by PRD-09. The other existing shared components are not Breeze: `StatCard`, `ActionItem` and `DashboardSection` are deleted with the old dashboard (PRD-09 step 2); `Sidebar`, `NavItem`, `BottomNav`, `NotificationBell`, `SemesterSelector` and `ThemeToggle` are rebuilt on tokens as shell components (PRD-07).

## Acceptance criteria

- `npm run build` succeeds and `npm run lint:ui` exists; it passes for `resources/js/Components/ui/` immediately and for all of `resources/js` when PRD-09 completes (DS-3, DS-14, DS-21, DS-22).
- The `/_ui` page shows every component in the table in every listed variant and state, in light and dark (DS-16, DS-19, DS-20).
- An automated accessibility check (axe) on `/_ui` reports no serious or critical violations (DS-4, DS-15, DS-17, DS-18).
- Every component on `/_ui` is operable by keyboard alone (DS-17, DS-18).
- The network panel shows no request to `fonts.bunny.net`; all used weights render without synthetic bold (DS-5, DS-6).
- `package.json` lists `reka-ui` and `@lucide/vue` and no longer lists `lucide-vue-next` or `@tailwindcss/vite` (DS-13).
- Changing only the values of `--color-accent*` restyles primary actions and active navigation across `/_ui` with no other edit (DS-1, DS-2).

## Technical approach

1. Add tokens to `resources/css/app.css` under `@layer base`, as space-separated RGB channels so Tailwind opacity modifiers work (`rgb(var(--color-accent) / <alpha-value>)`).
2. Replace the color section of `tailwind.config.js` `theme.extend.colors` with the semantic map; keep `darkMode: 'class'`; keep `@tailwindcss/forms` with the class strategy so it does not restyle globally.
3. Choose and self-host the font using the `frontend-design` skill at implementation time; declare it with `@font-face` and `font-display: swap`.
4. Build components in the order: `Button`, `Panel`, `Field` and controls, `Alert`, `StatusBadge`, `DataTable`, `Pagination`, `PageHeader` and `Breadcrumbs`, `Dialog` and `ConfirmDialog`, `Toast`, `DropdownMenu`, `Tabs`, `Combobox`, the rest.
5. `StatusBadge` reads a single map `resources/js/lib/status.js` (domain, value, tone, translation key) so no page defines its own color map.
6. Add `lint:ui` to `package.json` scripts; the first version is a Node script using regular expressions over `.vue` and `.js` files, with an allow-list file that shrinks as PRD-09 migrates pages.

## Affected files

- `tailwind.config.js`, `resources/css/app.css`, `resources/views/app.blade.php`, `package.json`, `package-lock.json`
- New: `resources/js/Components/ui/*`, `resources/js/lib/status.js`, `resources/js/composables/useToast.js`, `resources/js/composables/useConfirm.js`, `resources/js/Pages/Dev/Ui.vue`, `scripts/lint-ui.mjs`, font files under `resources/fonts/` or `public/fonts/`
- Changed later by PRD-09: every file under `resources/js/Pages/` and `resources/js/Layouts/`
- Deleted at the end: Breeze components listed in DS-23

## Risks and mitigations

| Risk | Mitigation |
|---|---|
| Two visual systems coexist during migration | Shell and tokens land first (PRD-07), so old pages inherit canvas, font and navigation; `lint:ui` allow-list makes remaining work visible |
| Placeholder navy differs from official brand | Brand lives only in token values; requirement DS-1 and the last acceptance criterion guarantee a token-only swap |
| `@tailwindcss/forms` global styles fight the new controls | Use the plugin's `class` strategy or remove it once `Input`, `Select` and `Checkbox` cover all uses |
| Reka UI API changes | Wrap every primitive in a `ui/` component; pages never import `reka-ui` directly |
| Dense layout hurts touch use | DS-12 defines larger touch targets and row heights on mobile |

## Dependencies

- New packages: `reka-ui`, `@lucide/vue`. Removed: `lucide-vue-next`, `@tailwindcss/vite`.
- PRD-07 consumes the shell-level components; PRD-09 consumes all of them.

## Open questions

1. Official Polinema logo and color codes: when will they be supplied, and is a secondary brand color required?
2. Is a compact and comfortable density toggle wanted, or one fixed density?
3. Folder case: this PRD uses lowercase `Components/ui/` while feature component folders are PascalCase (`Components/Showcase/`). Keep `ui` lowercase as the one exception, or rename to `Components/Ui/`? (Assumed: keep `ui`.)
4. Should charts (analytics pages) get a chart library and a data-visualization palette in this PRD or a later one? Currently no chart library is installed.

## Out of scope

- Page layouts and navigation structure.
- Illustrations, marketing imagery and logo design.
- Email and PDF templates (`resources/views/pdf/obe-report.blade.php` keeps its own styles).
