# PBL Polinema — Project-Based Learning Platform

Laravel 13 + Inertia.js v2 + Vue 3 + Tailwind CSS v3 web app for managing PBL cycles at Politeknik Negeri Malang.

## Stack
- **Backend:** Laravel 13, PHP 8.4, PostgreSQL (SQLite for tests)
- **Frontend:** Inertia.js v2, Vue 3, Vite 8, Tailwind CSS v3
- **Auth:** Breeze (email), Google OAuth (lecturers), SKKM/SIAKAD (students)
- **RBAC:** Spatie laravel-permission — roles: student, lecturer, program_coordinator, kaprodi, kajur, admin
- **Testing:** Pest PHP (222 tests, 623 assertions)
- **Dev env:** `nix-shell shell.nix`

## Key directories
- `app/Models/` — 59 Eloquent models
- `app/Services/` — 24 domain service classes
- `app/Http/Controllers/` — feature controllers (Admin/, Auth/, Showcase/ subgroups)
- `app/Contracts/` — interfaces (GitProvider, OriginalityProvider, SiakadClient)
- `resources/js/Pages/` — Inertia page components (Vue 3)
- `resources/js/Components/` — reusable Vue components
- `resources/js/Layouts/` — AuthenticatedLayout, GuestLayout, PublicLayout
- `database/migrations/` — ~80 migrations
- `tests/` — Pest tests (Feature/ + Unit/)
- `docs/` — architecture.md, domain-model.md, erd.md, sequences.md, GAP-ANALYSIS.md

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
- Sprint-based development; feature tests named `SprintNTest.php`

## Current state
Sprints 0-11 complete. Sprint 12 (upper OBE curriculum: CurriculumVersion, ProfilLulusan, BahanKajian, SubCpmk, Rps, RpsSession) is in progress with untracked files.
