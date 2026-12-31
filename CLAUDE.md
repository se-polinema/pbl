# PBL Polinema — Project-Based Learning Platform

Laravel 13 + Inertia.js v2 + Vue 3 + Tailwind CSS v3 web app for managing PBL cycles at Politeknik Negeri Malang.

## Stack
- **Backend:** Laravel 13, PHP 8.4, PostgreSQL (SQLite for tests)
- **Frontend:** Inertia.js v2, Vue 3, Vite 8, Tailwind CSS v3
- **Auth:** SKKM/SIAKAD (students), Google OAuth to admin-created accounts (staff), email and password only for invited partners and one break-glass admin; no self-registration. Local stand-ins: `SIAKAD_DRIVER=demo`, `DEMO_STAFF_LOGIN`, `DEMO_GOOGLE_LOGIN` (see `README.md`)
- **RBAC:** Spatie laravel-permission — roles: student, lecturer, program_coordinator, kaprodi, kajur, admin
- **Testing:** Pest PHP (591 tests, 6492 assertions as of 2026-12-31; no `.env` needed; `composer test:pgsql` runs the PostgreSQL pass, required before merging migration or raw query changes)
- **Dev env:** `nix-shell shell.nix`

## Key directories
- `app/Models/` — 53 Eloquent models
- `app/Services/` — 31 service files (24 top-level, 7 provider/client files in subfolders)
- `app/Http/Controllers/` — feature controllers (Admin/, Auth/, Showcase/ subgroups)
- `app/Contracts/` — interfaces (GitProvider, OriginalityProvider, SiakadClient)
- `app/Enums/` — backed enums for every status, type, role and mode value
- `app/Support/MorphMap.php` — stable aliases for polymorphic columns; add every new model
- `resources/js/Pages/` — Inertia page components (Vue 3)
- `resources/js/Components/` — reusable Vue components
- `resources/js/Layouts/` — AuthenticatedLayout, GuestLayout, PublicLayout
- `database/migrations/` — 63 migrations
- `tests/` — Pest tests (Feature/ + Unit/)
- `docs/audit/` — December 2026 audit (architecture, security, frontend, conventions); current source of truth
- `docs/prd/` — change plans (start at `docs/prd/README.md`)
- `docs/` — architecture.md and GAP-ANALYSIS.md are superseded by the audit; domain-model.md, erd.md, sequences.md

## Commands
```bash
nix-shell shell.nix            # enter dev shell
composer install               # PHP deps
npm install                    # JS deps
php artisan serve              # dev server
npm run dev                    # Vite HMR
php artisan test               # run tests
php artisan migrate:fresh --seed  # reset DB
```

## Conventions
- Controllers are thin; business logic lives in Services
- Swappable dependencies via Contracts (interfaces) + AppServiceProvider binding
- Spatie packages: laravel-permission (roles), laravel-activitylog (audit), laravel-medialibrary (files)
- maatwebsite/excel for exports, barryvdh/laravel-dompdf for PDFs
- `tightenco/ziggy` for JS-side route generation (`route('name', params)`)
- Dark mode via Tailwind `class` strategy
- Feature tests are currently named `SprintNTest.php`; new tests are named by context and behavior (see `docs/prd/PRD-00b-conventions-and-glossary.md`)
- Code, comments, commits and docs in English; Indonesian only in user-facing translation files and seed content
- Status, type, role and mode values are enum cases, never string literals
- `users` and domain tables use UUIDv7 primary keys (`HasUuids`, `foreignUuid`). A pivot table with its own id needs `->using(UuidPivot::class)`. Validate ids as `bail|uuid|exists` and pass any other request id through `App\Support\Uuid`. Do not use `latestOfMany()`/`ofMany()` (PostgreSQL has no `MAX(uuid)`). Address media by `media.uuid`
- Domain terms: see the glossary in `docs/prd/PRD-00b-conventions-and-glossary.md`

## Current state
Sprints 0-11 are in the repository. Sprint 12 (upper OBE curriculum) is not: no code for it exists in this checkout or its history, and it is planned fresh in `docs/prd/PRD-10-curriculum-obe.md`.

A December 2026 audit found no authorization layer, an account-takeover path through open `/register` plus Google linking, and password hashes in the activity log (`docs/audit/2026-12-security.md`). Phases 0 and 1 of `docs/prd/` (PRD-00b, 01, 02, 03, 04, and PRD-12 for existing features) fix these and are implemented on branch `feat/phase-0-1`. Deployment settings are in `README.md` and `.env.production.example`.

Still open: deliverable upload limits (PRD-04 HARD-24, waits for the upload feature in PRD-11); real Google and SIAKAD sign-in have not been exercised.

Planned direction (drafts, not committed work; see `docs/prd/DECISIONS.md`): a modular monolith under `app/Modules/<Context>`, a UI rebuild on design tokens and Reka UI, then the new process features (PRD-10, 11, 13, 14, 15).
