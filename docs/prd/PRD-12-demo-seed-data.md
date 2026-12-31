# PRD-12: Demo seed data

Status: Draft
Date: 2026-12-31
Depends on: PRD-01-baseline-and-bug-fixes.md (first delivery lands with it); extended by every later PRD
Related: PRD-00-pbl-process.md, PRD-04-platform-hardening.md, PRD-05-modular-monolith.md, PRD-10-curriculum-obe.md, PRD-11-feature-completion.md, PRD-13-milestone-surveys-and-360.md, docs/audit/2026-12-architecture.md, docs/audit/2026-12-security.md

## Problem

The seed data cannot be used to demonstrate, review or manually test the product.

- `database/seeders/DatabaseSeeder.php` is one 740-line file organized by sprint, not by feature or process stage (confirmed by reading).
- It creates demo accounts for kajur, kaprodi, lecturer, student and `admin@polinema.ac.id` with hard-coded literal passwords and no environment gate (`DatabaseSeeder.php:202-228`), so running it in production creates known-password accounts.
- Only 23 factories exist for 53 models.
- Several features have no seeded data path that a user can reach, and many status values never appear, so pages render empty and reviewers cannot see states such as "revision requested" or "rejected".
- Academic and Curriculum data exists only because the seeder inserts it; there is no other way to create it today.
- There is no test that the seeder runs.

## Goals

- After `php artisan migrate:fresh --seed` in a local environment, every feature and every stage of the agreed process is visible with realistic data for every role, with no manual setup.
- Reference data needed in all environments is separated from demo data that must never reach production.
- The seed is the shared dataset for manual verification of PRD-02 to PRD-13 and for the design mock.
- The seed keeps working because a test runs it.

## Non-goals

- Production data migration or import of real student data.
- Performance or load-test datasets.
- Anonymized copies of production data.

## Users and roles affected

Developers, reviewers and the owner during demos. No production user is affected, except that production no longer receives demo accounts.

## Requirements

### Structure

- SEED-1: `DatabaseSeeder` is a thin orchestrator that calls `ReferenceSeeder` in every environment and `Demo\DemoSeeder` only when the environment is `local` or `testing`.
- SEED-2: `ReferenceSeeder` creates roles and permissions and default settings, creates no user accounts, and is idempotent.
- SEED-3: `Demo\DemoSeeder` calls one seeder per module in dependency order: `IdentityDemoSeeder`, `AcademicDemoSeeder`, `CurriculumDemoSeeder`, `PblCycleDemoSeeder`, `TeamsDemoSeeder`, `WorkspaceDemoSeeder`, `LogbookDemoSeeder`, `SubmissionsDemoSeeder`, `AssessmentDemoSeeder`, `SurveyDemoSeeder`, `ReportingDemoSeeder`, `ShowcaseDemoSeeder`.
- SEED-4: Running any demo seeder outside `local` and `testing` throws before writing anything, including when invoked directly with `--class`.
- SEED-5: Demo seeders create and change domain state by calling the same services that controllers call; direct model inserts are used only for reference rows and for backdating timestamps.
- SEED-6: Every model has a factory, and factories of moved models resolve after the module extraction of PRD-05.
- SEED-7: The seed is deterministic: a fixed faker seed and fixed reference dates relative to "today" produce the same structure on every run.
- SEED-8: A full `migrate:fresh --seed` completes in under 60 seconds on a developer machine against PostgreSQL.

### Scenario

- SEED-9: The seed contains one department, at least two study programs, a previous and a current academic term, and three blocks in one program as described in SEED-10 to SEED-12, plus one minimal block in the second program so that program and department analytics compare more than one row.
- SEED-10: **Finished block** (previous term): all milestones closed; all required deliverables accepted; grades, CPMK and CPL attainment computed; contribution factors computed; defense and expo held with scores; OBE report finalized; reflections and teaching evaluations submitted; at least three projects published to the showcase, one featured, with claps, approved comments, one pending comment and followers.
- SEED-11: **Running block** (current term, mid-way, closing configured as defense plus expo): at least four teams at different progress; milestone 1 closed, milestone 2 open, later milestones not started; tasks in every board column; weekly logbooks in every derived status (`draft`, `submitted`, `needs_revision`, `verified`) built from daily activities, including late activities, days marked `full_class_day` and `sick`, a week never submitted by the weak student, a week reviewed by two of three lecturers (one approval, one comment only), a week approved by all three (`verified`), a submitted week with no review whose hours still count, one lecturer with missed reviews and one with late reviews and a resubmitted week with two versions (PRD-14); deliverables in every status including revision requested with a second version; consultations held, scheduled and cancelled; one team with a linked repository and synchronized commits and one team without; originality checks in pending and completed states; peer and self assessments complete for some members and missing for others; items waiting in each lecturer's queue.
- SEED-12: **New block** (current term, setup, formation mode `self`, closing configured as expo only): students enrolled; some teams forming with pending invitations; some students with no team; proposals from a lecturer, from a student team and from an industry partner in pending, approved and rejected states.
- SEED-13: The running block is a clone source: a fourth block is not required, but the finished block can be cloned through the UI without error.

### Coverage

- SEED-14: Every value of every status enum in the schema appears in at least one seeded row (for example team `forming`, `active`, `completed`; logbook draft, submitted, verified, rejected; deliverable and proposal statuses; defense verdicts; survey and obligation states).
- SEED-15: Each role (student, lecturer, program_coordinator, kaprodi, kajur, admin, industry_partner) has at least one demo account whose dashboard work queue is non-empty.
- SEED-16: There is one active partner with a login and a linked project, and one passive partner whose brief, feedback and score were entered by the coordinator with `entered_by` attribution (after PRD-11).
- SEED-17: Lecturer activity is deliberately uneven across the lecturers of the running block (one highly active, one average, one nearly inactive), so the lecturer activity report is meaningful (after PRD-11).
- SEED-18: One student in the running block has weak contribution (missing logbooks, low peer ratings, few tasks and commits) so that the individual grade adjustment is visible; one student has strong contribution.
- SEED-19: Each demo account has unread and read notifications, including reminders with their `reminder_logs` rows, and at least one outstanding item of each type in its dashboard "To complete" list (PRD-07, PRD-15).
- SEED-20: Milestone surveys (after PRD-13): default student and lecturer templates exist; all obligations complete in the finished block; in the running block milestone 1 has mixed completion including one blocked student, one blocked lecturer and one waiver with a reason.
- SEED-21: Curriculum: courses bundled in each block, CPL and CPMK with codes and descriptions, rubrics whose criteria each map to a CPMK and whose weights sum to 100; after PRD-10, an active curriculum version with graduate profiles, study materials, Sub-CPMK and one approved RPS with sessions per bundled course, plus a draft version.
- SEED-22: Activity log entries exist for representative actions so the audit log page has content, and no seeded activity row contains a password hash.

### Accounts

- SEED-23: Demo accounts use predictable addresses under a reserved domain (for example `student1@demo.test`, `lecturer1@demo.test`, `coordinator@demo.test`, `kaprodi@demo.test`, `kajur@demo.test`, `admin@demo.test`, `partner@demo.test`); no demo account uses a `polinema.ac.id` address.
- SEED-24: All demo accounts share a password read from `DEMO_PASSWORD`; when unset, the seeder generates a random password; the seeder prints the account list and password once at the end of the run.
- SEED-25: No password literal appears in any seeder or factory.
- SEED-26: Demo students have NIM values in a reserved fake range and the fake SIAKAD client accepts them, so the SIAKAD login path can be demonstrated locally.

### Content

- SEED-27: User-visible seed content (names, project titles, problem statements, logbook entries, feedback, survey answers, comments) is realistic Indonesian text as real users would write it; seeder code, comments and identifiers are English.
- SEED-28: Dates are relative to the run date so that "this week", "overdue" and "upcoming" states are always present.
- SEED-29: Seeded files (deliverable attachments, covers) are small generated placeholders stored on the correct disks; no external network request is made during seeding.

### Verification

- SEED-30: `tests/Feature/DemoSeedTest.php` runs the full seed on the test database and asserts that it completes without exception.
- SEED-31: The same test asserts, for each demo role, that the dashboard and every index page that role may open return 200 with non-empty primary data.
- SEED-32: The same test asserts SEED-14 by enumerating status enums and checking each value exists.
- SEED-33: A test asserts that running `DemoSeeder` with `APP_ENV=production` throws and creates no user.
- SEED-34: Each later PRD that adds a feature extends its module's demo seeder and the seed test as part of its own acceptance criteria.

## Acceptance criteria

- `php artisan migrate:fresh --seed` succeeds locally on PostgreSQL within the time budget and prints the demo account list (SEED-1, SEED-8, SEED-24).
- `grep -R "password" database/seeders database/factories` shows no literal password value other than reads of `DEMO_PASSWORD` or generated values (SEED-25).
- `DemoSeedTest` passes (SEED-30 to SEED-33).
- Logging in as each demo account shows a non-empty work queue; the three blocks look finished, running and new respectively (SEED-10 to SEED-12, SEED-15).
- The public showcase lists the finished block's published projects with one featured (SEED-10).
- The contribution page of the running block shows visibly different individual grades for the weak and strong students of the same team (SEED-18).
- `php artisan db:seed --class="Database\\Seeders\\Demo\\DemoSeeder"` with `APP_ENV=production` fails without writing (SEED-4).
- `DatabaseSeeder.php` is under 40 lines (SEED-1).

## Technical approach

- Location: `database/seeders/ReferenceSeeder.php`, `database/seeders/Demo/*.php`. Module seeders stay under `database/seeders/Demo/` (not inside modules) so the `Database\Seeders\` autoload is unchanged.
- A `Demo\DemoWorld` helper object holds references created by earlier seeders (programs, blocks, teams, accounts) and exposes named lookups (`runningBlock()`, `weakStudent()`), so seeders do not query by magic strings.
- A `Demo\GuardsEnvironment` trait implements SEED-4 in each seeder's `run()`.
- State progression uses services with `Carbon::setTestNow()` stepping through the timeline (week by week for logbooks, milestone by milestone), so derived data such as response times, contribution factors and attainment is computed by real code.
- Acting users: seeders call services with an explicit actor (or `Auth::setUser`) so policies added by PRD-02 and the obligation gate of PRD-13 are respected rather than bypassed; where the gate would block the scripted timeline, the seeder completes the obligation first, as a real user would.
- External providers: `FakeGitProvider`, `FakeOriginalityProvider` and `FakeSiakadClient` are bound during seeding; commit data comes from a fixture.
- Delivery: the restructure and the scenario for features that exist today land with PRD-01 (Phase 0). The current seeder's content is the starting material; anything it seeds that violates new rules is corrected as each PRD lands.

## Affected files

- `database/seeders/DatabaseSeeder.php` (reduced to orchestrator)
- New: `database/seeders/ReferenceSeeder.php`, `database/seeders/Demo/DemoSeeder.php`, `DemoWorld.php`, `GuardsEnvironment.php`, one seeder per module, fixtures under `database/seeders/Demo/fixtures/`
- `database/factories/*` (30 missing factories added; existing ones reviewed)
- New: `tests/Feature/DemoSeedTest.php`
- `.env.example` (`DEMO_PASSWORD`), `README.md` and `CLAUDE.md` (seed instructions)

## Risks and mitigations

| Risk | Mitigation |
|---|---|
| Seeder breaks whenever rules tighten | `DemoSeedTest` in CI; seeders use services, so failures point at real rule conflicts |
| Seeding through services is slow | Time budget (SEED-8); notifications and mail faked; queue set to sync; bulk reference rows inserted directly |
| Demo accounts leak to production | Environment guard on every seeder (SEED-4), test (SEED-33), reserved non-routable domain (SEED-23), no literal passwords |
| Deterministic data drifts from "today" | Relative dates (SEED-28) |
| Scenario becomes unmaintainable | One seeder per module, `DemoWorld` lookups, each PRD owns its extension (SEED-34) |
| Demo seed is mistaken for test fixtures | Feature tests keep building their own data with factories; only `DemoSeedTest` depends on the seed |

## Dependencies

- PRD-01 for the first delivery; PRD-04 item on seeded accounts is satisfied by SEED-4 and SEED-23 to SEED-25.
- PRD-05 for factory resolution after models move.
- PRD-10, PRD-11 and PRD-13 extend the scenario (SEED-16, SEED-17, SEED-20, SEED-21).

## Open questions

1. Should a `staging` environment be allowed to run the demo seed (for owner demos on the tunnel hostname)? If yes, it needs an explicit opt-in flag such as `ALLOW_DEMO_SEED=true`.
2. Which real program names and course bundles should the demo use (for example D4 Teknik Informatika semester 4), and are real course codes acceptable in demo data?
3. How many students per block make the demo realistic without slowing the seed (assumed 24 to 30 per block)?
4. Should seeded showcase projects use real cover images supplied by the owner, or generated placeholders?

## Out of scope

- A reset-demo button in the UI.
- Multi-tenant or per-developer demo datasets.
- Seeding production reference data beyond roles, permissions and default settings.
