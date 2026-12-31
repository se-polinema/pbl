# PRD-01: Baseline and bug fixes

Status: Draft
Date: 2026-12-31
Depends on: PRD-00b-conventions-and-glossary.md
Related: PRD-02-authorization.md, PRD-05-modular-monolith.md, PRD-12-demo-seed-data.md, docs/audit/2026-12-architecture.md, docs/audit/2026-12-security.md

## Problem

Before any restructuring, the project needs a trustworthy starting point. The audit found:

- **The test suite does not run on a fresh checkout.** `phpunit.xml` does not set `APP_KEY`, and there is no `.env`. On 2026-12-31, `php artisan test` produced 200 tests, 133 passed, 67 errors, all "No application encryption key has been specified" (confirmed by run). With a key supplied through the environment the result is 200 tests, 200 passed, 578 assertions, about 104 seconds (confirmed by run).
- **Documentation states wrong counts.** `CLAUDE.md` says 222 tests and 623 assertions, 59 models, about 80 migrations and 24 services; the code has 200 tests, 53 models, 58 migrations and 26 service files. It also describes Sprint 12 work that is not in the repository.
- **Bugs that tests do not catch:**

| # | Location | Defect | Evidence |
|---|---|---|---|
| B1 | `app/Http/Controllers/StudentImportController.php:39` | Calls `User::enrollments`, which does not exist; an import with `class_name` throws. | Method absence confirmed by run; crash confirmed by reading. |
| B2 | `app/Http/Controllers/StudentImportController.php:38-47` | With `class_name`, the logic targets every not-yet-enrolled SIAKAD student, not only the imported rows. | Confirmed by reading. |
| B3 | `app/Imports/StudentsImport.php` | Imported students get no role. | Confirmed by reading. |
| B4 | `app/Services/ObeReportService.php:24,41`, `app/Exports/GradeReportExport.php` | Read `->name` on CPMK and CPL; the tables have `code` and `description` only and the models have no `name` accessor, so names are blank. | Columns and accessor absence confirmed by run. |
| B5 | `app/Models/User.php:87` | `activeTeam()` filters `teams.status` on `['active', 'setup']`; the enum is `forming`, `active`, `completed`, so a student in a forming team sees no team. | Enum confirmed by run. |
| B6 | `app/Http/Controllers/TaskController.php:44,65-68` | Create and update set `assigned_to_id` directly and never call `TaskService::assign()`, skipping the team-membership check. | Confirmed by reading. |
| B7 | `app/Http/Controllers/ContributionController.php:20-39` | Recomputes and writes contributions on a GET request and duplicates `ContributionService::individualGrade`. | Confirmed by reading. |
| B8 | `resources/js/Pages/Public/Showcase/Home.vue:74-106` | `ProjectCard` is an inline component with a runtime `template:` string; `vite.config.js` has no alias to the Vue build that includes the template compiler, so cards render nothing. | Confirmed by reading the configuration; not yet seen in a browser. |
| B9 | `app/Services/ShowcaseService.php:168` | Uses `ilike`, which exists only in PostgreSQL; the SQLite test database cannot exercise showcase search. | Confirmed by reading. |
| B10 | `app/Http/Controllers/DeliverableController.php:41-56` | `store` never passes uploaded files to `DeliverableService::submit`. | Confirmed by reading. Fix belongs to PRD-11; listed here for completeness. |

- **Moving models will corrupt polymorphic data.** No morph map is registered. `activity_log` (subject and causer), `media`, `model_has_roles`, `model_has_permissions` and `notifications` store fully qualified class names such as `App\Models\User`. PRD-05 moves every model to a new namespace.

## Goals

- A green, reproducible test suite on a fresh checkout.
- Each known bug fixed with a regression test.
- Polymorphic references that do not depend on class namespaces.
- Documentation that matches the code.

## Non-goals

- Authorization (PRD-02) and security fixes (PRD-03, PRD-04).
- Completing unfinished features (PRD-11).
- The demo seeder restructure (PRD-12), although it lands in the same phase.

## Users and roles affected

- Developers: the suite runs without local setup.
- Students: dashboard shows the team while it is forming (B5).
- Coordinators: student import works (B1 to B3); OBE reports and grade exports show outcome names (B4).
- Public visitors: showcase cards render (B8).

## Requirements

- BASE-1: `php artisan test` passes on a fresh clone after `composer install` with no `.env` file present.
- BASE-2: `phpunit.xml` sets a fixed, test-only `APP_KEY`.
- BASE-3: The baseline (test count, assertion count, duration) is recorded in `docs/audit/2026-12-architecture.md` and `CLAUDE.md` states the same numbers.
- BASE-4: A student import with a class name creates the students, assigns each the `student` role, and enrolls exactly the imported students into the block.
- BASE-5: OBE report output and the grade export show the CPMK and CPL code and description for every outcome.
- BASE-6: `User::activeTeam()` returns the student's team when its status is `forming` or `active`.
- BASE-7: Creating or updating a task with an `assigned_to_id` that is not a member of the task's team fails validation.
- BASE-8: A GET request to the contributions page performs no database write; recomputation is a separate POST action.
- BASE-9: The showcase home page renders one card per featured and trending project.
- BASE-10: Showcase search returns case-insensitive matches on both PostgreSQL and SQLite.
- BASE-11: A morph map is enforced (`Relation::enforceMorphMap`) with a stable alias for every model that appears in a polymorphic column.
- BASE-12: A data migration rewrites existing class names in `activity_log.subject_type`, `activity_log.causer_type`, `media.model_type`, `model_has_roles.model_type`, `model_has_permissions.model_type` and `notifications.notifiable_type` to the aliases, and has a working `down()`.
- BASE-13: Notification class names stored in `notifications.type` keep resolving after notification classes move, through a stable type alias.
- BASE-14: A GitHub Actions workflow runs the suite on SQLite and on PostgreSQL for every pull request; locally SQLite stays the fast default and a `composer test:pgsql` script runs the PostgreSQL pass, which is required before merging anything that touches migrations or raw queries.
- BASE-15: `CLAUDE.md` and `docs/prd/README.md` state current counts and no longer claim Sprint 12 files exist; `docs/GAP-ANALYSIS.md` and `docs/architecture.md` are marked as superseded by `docs/audit/`.

## Acceptance criteria

- On a clean clone with no `.env`, `composer install && php artisan test` exits 0 (BASE-1, BASE-2).
- New tests exist and pass for BASE-4 to BASE-10; each fails when its fix is reverted.
- A test creates a user with a role, a media item, an activity row and a notification, then asserts the stored type columns contain aliases, not class names (BASE-11).
- A migration test seeds rows with old class names, runs the migration and asserts relations resolve; `migrate:rollback` restores the class names (BASE-12).
- A test resolves a stored database notification through its alias (BASE-13).
- The suite passes with `DB_CONNECTION=pgsql` (BASE-14).
- `grep -n "222\|59 Eloquent\|Sprint 12" CLAUDE.md` returns nothing outdated (BASE-15).

## Technical approach

1. **Test key.** Add `<env name="APP_KEY" value="base64:..."/>` to `phpunit.xml` with a key generated for tests only and a comment saying so.
2. **Bug fixes, test first.** For each of B1 to B9, write the failing test, then fix:
   - B1 to B3: move enrollment into `PblBlockService::enroll()` taking the list of imported user ids returned by `StudentsImport`; assign the role in the import.
   - B4: add `label` accessors (`code — description`) on `Cpl` and `Cpmk` and use them in `ObeReportService`, `GradeReportExport`, `CplSheet`, `CpmkSheet` and the PDF view.
   - B5: change the status list to `['forming', 'active']`.
   - B6: route both controller actions through `TaskService`, with an `exists` rule scoped to the team's members in a FormRequest.
   - B7: `ContributionController@show` reads only; add `ContributionController@recalculate` (POST) calling `ContributionService`.
   - B8: convert `ProjectCard` into a single-file component `resources/js/Components/Showcase/ProjectCard.vue`.
   - B9: replace `ilike` with `whereRaw('LOWER(col) LIKE ?', [mb_strtolower($term)])` through a small query scope, or use `whereLike()` with case-insensitive default.
3. **Morph map.** Register in `AppServiceProvider::boot()` (later `Platform` module) with snake_case aliases (`user`, `team`, `project`, `deliverable`, `deliverable_version`, and every model with `LogsActivity`). Models currently using morph-backed traits: `User`, `Team`, `Project`, `Deliverable`, `DeliverableVersion`; the activity log may reference more subjects, so the alias list covers all 53 models.
4. **Data migration.** One migration with a class-to-alias array; `UPDATE ... WHERE type = ?` per table and pair. Run inside a transaction.
5. **Notification aliases.** Override `databaseType()` on each notification (`LogbookVerified`, `ConsultationScheduled`) to return a stable string.
6. **PostgreSQL run.** A composer script `test:pgsql` using the `docker-compose.yml` database.
7. **Docs.** Update counts and state.

## Affected files

- `phpunit.xml`
- `app/Http/Controllers/StudentImportController.php`, `app/Imports/StudentsImport.php`, `app/Services/PblBlockService.php`
- `app/Services/ObeReportService.php`, `app/Exports/GradeReportExport.php`, `app/Exports/Sheets/*`, `resources/views/pdf/obe-report.blade.php`, `app/Models/Cpl.php`, `app/Models/Cpmk.php`
- `app/Models/User.php`
- `app/Http/Controllers/TaskController.php`, `app/Services/TaskService.php`
- `app/Http/Controllers/ContributionController.php`, `routes/web.php`
- `resources/js/Pages/Public/Showcase/Home.vue`, new `resources/js/Components/Showcase/ProjectCard.vue`
- `app/Services/ShowcaseService.php`
- `app/Providers/AppServiceProvider.php`, new migration `*_rewrite_morph_types_to_aliases.php`
- `app/Notifications/*.php`
- `composer.json` (scripts), `CLAUDE.md`, `docs/prd/README.md`, `docs/GAP-ANALYSIS.md`, `docs/architecture.md`
- New tests under `tests/Feature/`

## Risks and mitigations

| Risk | Mitigation |
|---|---|
| `enforceMorphMap` throws for a model missing from the map. | A test iterates every class in `app/Models` and asserts it has an alias. |
| The data migration misses a table added by a package. | Query `information_schema` for columns ending in `_type` in the migration test and assert none contains `App\`. |
| A committed test `APP_KEY` is mistaken for a real secret. | Comment in `phpunit.xml`; key never used outside the test environment. |
| Fixing B2 changes behavior someone relies on. | The current path throws (B1), so no working behavior exists to preserve. |

## Dependencies

- PRD-00b for naming of new tests and files.
- Must be complete before PRD-05 (the morph map is a hard prerequisite for moving models).

## Decisions

Taken by the owner on 2026-12-31 (see `DECISIONS.md` for the full list).

- The application is not in production and holds only development and demo data, so data migrations need to be correct for seed data, not for live rows.
- SQLite remains the default test database; a PostgreSQL run is added in a new GitHub Actions workflow.

## Open questions

1. (Decided: CI workflow runs both databases; see BASE-14.)
2. Preferred label format for CPMK and CPL in reports: code only, or code plus description?

## Out of scope

- Deliverable file upload (B10) and repository registration: PRD-11.
- Removing the fake originality provider: PRD-11.
