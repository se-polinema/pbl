# PRD-05: Modular monolith

Status: Draft
Date: 2026-12-31
Depends on: PRD-00b-conventions-and-glossary.md, PRD-01-baseline-and-bug-fixes.md, PRD-02-authorization.md
Related: PRD-00-pbl-process.md, PRD-09-page-migration.md, PRD-10-curriculum-obe.md, PRD-12-demo-seed-data.md, PRD-13-milestone-surveys-and-360.md, docs/audit/2026-12-architecture.md

## Problem

All application code lives in one flat `App\` namespace: 53 models in `app/Models`, 26 service files in `app/Services`, about 40 controllers in `app/Http/Controllers`, 133 routes in two files. There are no events, jobs, listeners or enums; every cross-area call is a direct synchronous call. The audit found:

- **Shared core models.** `Team` has 23 relation methods, `PblBlock` 14, `User` 10; nearly every area reaches them.
- **Classes that read many areas.** `DashboardController` (182 lines) imports 7 models, uses 3 more by fully qualified name and resolves 2 services. `AnalyticsService` imports 8 models from 5 areas. `ContributionService.php:17-134` queries Logbook, LogbookEvidence, Task, PeerAssessment and SelfAssessment directly. `GradingService.php:86,127` walks `rubric.course.cpmks.cpls`.
- **Writes across ownership.** `ShowcaseService.php:23,37,47` writes `projects.visibility`; `BlockCloneService.php:66` writes rubrics; `StudentImportController.php:37-47` writes enrollments.
- **Leaky contract.** `OriginalityProvider` takes and returns Eloquent models.
- **Hidden coupling.** Models share a namespace, so they reference each other without `use` statements; import counts understate the coupling.
- **Missing structural link.** The rubric-to-CPMK link is a `cpmk_id` inside the `definition` JSON (`GradingService.php:103`), with no foreign key.
- **Controllers with logic.** `DashboardController.php:18-181`, `RubricController.php:28,55` (no rubric service), `TeamController.php:27-46`, `BlockController.php:26-43`, `ProjectController.php:23-40`, `AuditLogController.php:13-32`, `Auth/GoogleController.php:31-55`.

No class is very large; the problem is that nothing states which code owns which data, so every change can touch everything.

## Goals

- Code grouped by bounded context, each with a visible public surface.
- Ownership of every table by exactly one module.
- Cross-module behavior only through contracts or public services, enforced by tests.
- The move itself changes no behavior: same routes, same responses, same tests.

## Non-goals

- Microservices, separate databases or separate deployables.
- A module package (`nwidart/laravel-modules`, `internachi/modular`). Decided with the owner: hand-rolled `app/Modules`.
- Moving migrations into modules.
- Moving Vue pages (done in PRD-09).
- Introducing domain events everywhere. Events are added only where a boundary rule needs them.

## Users and roles affected

Developers only. End users must notice nothing.

## Requirements

### Layout

- MOD-1: Each module lives in `app/Modules/<Module>/` with this structure, omitting empty folders: `Models/`, `Enums/`, `Events/`, `Listeners/`, `Services/`, `Contracts/`, `Data/`, `Http/Controllers/`, `Http/Requests/`, `Http/Resources/`, `Policies/`, `Notifications/`, `Jobs/`, `Exports/`, `Imports/`, `Console/`, `routes.php`, `<Module>ServiceProvider.php`.
- MOD-2: Namespaces follow the path (`App\Modules\Teams\Models\Team`); `composer.json` autoload is unchanged.
- MOD-3: Each module's service provider loads its `routes.php`, binds its contracts, registers its policies and morph aliases, and is listed in `bootstrap/providers.php`.
- MOD-4: After the last extraction, `app/Models`, `app/Services`, `app/Http/Controllers`, `app/Policies`, `app/Contracts`, `app/Exports`, `app/Imports` and `app/Notifications` no longer exist, and `routes/web.php` contains no feature route.
- MOD-5: Migrations stay in `database/migrations`; factories stay in `database/factories` and each moved model resolves its factory explicitly.
- MOD-6: Tests live in `tests/Feature/<Module>/` and `tests/Unit/<Module>/`; no `SprintNTest.php` file remains.

### Modules and ownership

- MOD-7: The modules and the models they own are exactly:

| Module | Owns (models) | Also contains |
|---|---|---|
| Identity | User | Partner accounts and invitations (PRD-11), auth controllers, `SiakadClient` contract with `HttpSiakadClient` and `FakeSiakadClient`, Google account linking, student import, profile, `SiakadTestCommand`, user API Resources |
| Academic | Department, StudyProgram, Course, AcademicTerm | `TermContext`, semester switch |
| Curriculum | Cpl, Cpmk (later CurriculumVersion, GraduateProfile, StudyMaterial, SubCpmk, Rps, RpsSession) | Outcome lookups for Assessment and Reporting |
| PblCycle | PblBlock, BlockCourse, BlockLecturer, Enrollment, ScheduleTemplate, TemplateMilestone, Milestone | `PblBlockService`, `BlockCloneService`, block configuration |
| Teams | Project, ProjectCourse, ProjectProposal, Team, TeamMember, Partner (PRD-11) | `ProposalService`, `TeamService`, team formation and invitations |
| Workspace | Task, MilestoneGate, MilestoneFeedback, DeliverableTemplate, ChecklistItem, TeamChecklistCompletion, Consultation | `TaskService`, `MilestoneService` (gate and checklist part), `ConsultationService` |
| Logbook | Logbook, LogbookActivity, LogbookDayMark, LogbookReview, LogbookSubmission (PRD-14), LogbookEvidence, Repository, GitIdentity, Commit | `LogbookService`, `EvidenceVerifier`, `GitProvider` contract with `GitHubProvider` and `FakeGitProvider` |
| Submissions | Deliverable, DeliverableVersion, RevisionRequest, OriginalityCheck | `DeliverableService`, `OriginalityService`, `OriginalityProvider` contract |
| Assessment | Rubric, Assessment, CpmkAttainment, CplAttainment, PeerAssessment, SelfAssessment, Reflection, Contribution, Defense, DefenseScore, ExpoFeedback | `GradingService`, `PeerAssessmentService`, `ContributionService`, `DefenseService`, `ExpoService`, new `RubricService` |
| Survey (new, PRD-13) | SurveyTemplate, SurveyQuestion, MilestoneSurvey, SurveyResponse, SurveyAnswer, MilestoneObligation (holds waiver fields, see PRD-13) | `MilestoneObligations` contract, gate middleware |
| Reporting | TeachingEvaluation, ObeReport | `AnalyticsService`, `ObeReportService`, `TeachingEvaluationService`, exports, lecturer activity report |
| Showcase | ProjectShowcase, ProjectClap, ProjectComment, ProjectFollow | `ShowcaseService`, public and curation controllers |
| Platform | Setting, ReminderLog, ReminderPreference (PRD-15) | Admin settings, audit log, notification inbox, reminders (`OutstandingItemsProvider` contract implemented by each module, dispatcher), dashboard composition, `HandleInertiaRequests`, `Scope` helpers, security middleware, morph map |

- MOD-8: Every table is written only by code of the module that owns its model.

### Boundary rules

- MOD-9: A module may reference another module's `Models` to declare Eloquent relations and to read through those relations.
- MOD-10: A module may invoke another module's behavior only through classes in that module's `Contracts/` namespace or through services that module lists as public in its provider.
- MOD-11: No module imports another module's `Http`, `Policies`, `Jobs`, `Exports`, `Imports` or `Console` classes.
- MOD-12: Contracts exchange scalars, enums and plain data objects from `Data/`; no contract method accepts or returns an Eloquent model of another module, except model identity arguments (`User`, `Team`, `PblBlock`, `Milestone`) that are the shared core.
- MOD-13: The dependency direction is acyclic at the service level: Platform (support) → Identity → Academic → Curriculum → PblCycle → Teams → {Workspace, Logbook, Submissions} → Assessment → Survey → Reporting → Showcase → Platform (dashboard). A module's services may call contracts of modules earlier in this order only; the dashboard composition in Platform is the one reader at the end.
- MOD-13a: Where a later module must constrain an earlier one, the interface lives in the earlier module and the later module implements it. The progress gate of PRD-13 is the known case: `PblCycle\Contracts\ProgressGate` (`hasPending(User, PblBlock)`) is consulted by the policies of Workspace, Logbook, Submissions and Assessment and implemented by Survey; a null implementation is bound until Survey exists.
- MOD-13b: Where an earlier module must notify later ones, it raises a domain event from its own `Events/` folder and knows no listener. Known events: `MilestoneClosed` (PblCycle), `TeamMembershipChanged` (Teams), `LogbookSubmitted`, `LogbookReviewed`, `DeliverableReviewed`, `GateDecided`, `ConsultationHeld`, `AssessmentGraded` (raised by their modules, consumed by Reporting for lecturer activity and by Survey).
- MOD-14: The rules MOD-8 to MOD-13 are enforced by Pest architecture tests that fail on violation.

### Known violations to remove

- MOD-15: `ShowcaseService` changes project visibility through a Teams contract (`ProjectVisibility::publish`, `feature`, `unfeature`), not by writing `projects`.
- MOD-16: `BlockCloneService` clones rubrics through an Assessment contract (`RubricCloner`), and survey attachments through a Survey contract.
- MOD-17: Student import enrolls through `PblCycle`'s enrollment service.
- MOD-18: `ContributionService` reads logbook, task and commit statistics (for the logbook: counted hours as defined in PRD-14 LOG-34) through read contracts (`Logbook\Contracts\LogbookStats`, `Workspace\Contracts\TaskStats`) returning data objects.
- MOD-19: `AnalyticsService` and the dashboard obtain their figures from per-module read contracts (one `*Stats` or `*Summary` contract per module they read).
- MOD-20: `OriginalityProvider` accepts a `DocumentToCheck` data object and returns an `OriginalityResult` data object.
- MOD-21: Each rubric criterion references its CPMK through a `rubric_criteria` table with a foreign key to `cpmks`; `GradingService` no longer reads `cpmk_id` from JSON. (Shared with PRD-10.)
- MOD-22: `DashboardController` contains no query; it asks a `DashboardComposer` per role, which calls module read contracts.
- MOD-23: Controllers contain no Eloquent query beyond route model binding; list and form lookups move to services or query classes.

### Behavior preservation

- MOD-24: The output of `php artisan route:list --json` (name, method, URI, middleware) is identical before and after each extraction, except for the action class name.
- MOD-25: The full test suite passes after each extraction, on SQLite and PostgreSQL.
- MOD-26: Polymorphic rows written before an extraction resolve after it.

## Acceptance criteria

- The directory listing matches MOD-1 and MOD-4; `bootstrap/providers.php` lists 13 module providers (MOD-3).
- `tests/Arch/ModulesTest.php` exists and covers: no cross-module import of forbidden namespaces (MOD-11); cross-module service use only through `Contracts` (MOD-10); the dependency order (MOD-13); contracts free of foreign Eloquent types (MOD-12). Introducing a violating `use` statement makes it fail (MOD-14).
- A test maps each table to its owning module and asserts, by scanning for `Model::create`, `->update`, `->delete`, `DB::table`, that writes originate from the owner (MOD-8), with a documented allow-list for seeders.
- For each of the eight extraction steps there is a commit series where the route-list diff is empty apart from action class names (MOD-24) and the suite is green (MOD-25).
- Tests cover MOD-15 to MOD-20 through the contracts, using fakes for the other side.
- `rubric_criteria` exists with a foreign key; existing rubric JSON is migrated; grading tests pass (MOD-21).
- `grep -rn "::query()\|::where(\|::with(" app/Modules/*/Http/Controllers` returns nothing (MOD-23).
- `CLAUDE.md` and `docs/` describe the module layout.

## Technical approach

### Prerequisites

- **Morph map (PRD-01, hard prerequisite).** Models move namespaces; without aliases, existing `activity_log`, `media`, role and notification rows break.
- **Policies and authorization tests (PRD-02).** They are the safety net that shows a move did not open or close access.

### Extraction order

| Step | Modules | Why here |
|---|---|---|
| 1 | Showcase | Fewest inbound dependencies; proves the pattern, including one contract (MOD-15). |
| 2 | Platform (settings, audit log, notifications, support classes) | Small; hosts shared helpers the others need. |
| 3 | Academic, Curriculum | Reference data with no outbound behavior. |
| 4 | Identity | `User` is referenced everywhere; moving it early settles imports once. |
| 5 | PblCycle and Teams together | `PblBlock` and `Team` are the shared core; splitting the step would mean fixing the same imports twice. |
| 6 | Logbook, Submissions, Workspace | Depend on the core only; introduce `LogbookStats`, `TaskStats`. |
| 7 | Assessment | Heaviest reader; consumes the read contracts from step 6; `RubricService`, `rubric_criteria`. |
| 8 | Reporting and the dashboard | Pure readers; consume every `*Stats` contract. |

Timing (owner decision, 2026-12-31): the extraction of existing code does not start until the domain changes of PRD-11 and PRD-13 are designed, and it is re-decided after phases 0 and 1 ship. New modules come first and prove the pattern: Survey (PRD-13) and the Curriculum additions (PRD-10) are written in module form from their first commit, alongside the flat `app/` code, with the module provider, routes file, contracts and architecture tests in place for them. The eight steps above then move the existing code.

### Per-module checklist

1. Record `php artisan route:list --json` to a scratch file.
2. Create the module folder and provider; register the provider.
3. `git mv` models, services, contracts, controllers, requests, policies, notifications, exports; one commit for pure moves.
4. Update namespaces and add the `use` statements that the shared namespace made unnecessary; update the morph map class references (aliases unchanged).
5. Add `newFactory()` to moved models, or register a factory name resolver in the provider.
6. Move the module's routes from `routes/web.php` into `routes.php`, keeping names, URIs and middleware.
7. Move contract bindings from `AppServiceProvider` into the module provider.
8. Introduce the contracts listed for this step; replace direct cross-module calls.
9. Move and rename the matching tests into `tests/Feature/<Module>/`; split `SprintNTest` files by context.
10. Extend the module's demo seeder (PRD-12).
11. Run: full suite on both databases, architecture tests, route-list diff, `migrate:fresh --seed`.
12. Commit as `refactor(<module>): extract module`.

### Supporting decisions

- **Models across modules.** Relations to other modules' models are allowed (MOD-9) because the schema is one database with 107 foreign keys; forbidding them would force a rewrite with no benefit at this size. Behavior, not data shape, is what the boundaries protect.
- **Read contracts.** Each returns immutable data objects (`final readonly class` in `Data/`). Implementations live in the owning module and may use any query they like.
- **Events.** Introduced only where an earlier module must react to a later one (for example Assessment reacting to "milestone closed" raised by PblCycle without PblCycle knowing Assessment). Synchronous listeners first.
- **Enums.** As models move, status strings become backed PHP enums in the owning module's `Enums/` (optional folder), cast on the model; the values match the existing database enums.
- **Split of `MilestoneService`.** Opening and closing milestones belongs to PblCycle; gates, checklists and feedback belong to Workspace.
- **Dashboard.** Lives in Platform as composition only; each role's composer calls contracts and returns a data object for the page.

## Affected files

Every file under `app/` moves. Representative paths:

- `app/Models/Team.php` → `app/Modules/Teams/Models/Team.php`
- `app/Services/GradingService.php` → `app/Modules/Assessment/Services/GradingService.php`
- `app/Http/Controllers/Showcase/ShowcaseController.php` → `app/Modules/Showcase/Http/Controllers/ShowcaseController.php`
- `app/Contracts/GitProvider.php` → `app/Modules/Logbook/Contracts/GitProvider.php`
- `app/Services/Siakad/HttpSiakadClient.php` → `app/Modules/Identity/Services/Siakad/HttpSiakadClient.php`
- `routes/web.php` → 13 `app/Modules/*/routes.php` files
- `bootstrap/providers.php`, `app/Providers/AppServiceProvider.php`
- `tests/Feature/Sprint*Test.php` → `tests/Feature/<Module>/*Test.php`; new `tests/Arch/ModulesTest.php`
- `tests/Pest.php` (apply `RefreshDatabase` to `Feature` subfolders; add the `Arch` suite), `phpunit.xml` (add the `Arch` test suite)
- New migration for `rubric_criteria`
- `database/factories/*` (namespace references), `database/seeders/*`

## Risks and mitigations

| Risk | Mitigation |
|---|---|
| Polymorphic data breaks when classes move. | Morph map and data migration land in PRD-01, with a test per polymorphic table. |
| Large diffs hide behavior changes. | Pure `git mv` commit separate from namespace edits, separate from contract introduction; route-list diff and full suite per step. |
| Long-running refactor conflicts with feature work. | One module per short-lived branch; feature work in not-yet-moved areas continues; new features (Survey, Curriculum additions) are written in module form from the start. |
| Read contracts multiply and become a second ORM. | One stats or summary contract per module, shaped by actual readers (contribution, analytics, dashboard); reviewed at step 8. |
| Architecture tests are too strict and get disabled. | Rules are few (MOD-9 to MOD-13); exceptions are listed explicitly in the test with a reason. |
| Factory discovery fails for moved models. | Explicit `newFactory()`; a test instantiates every model's factory. |
| Notification `type` values in the database point to old classes. | Stable `databaseType()` aliases from PRD-01. |
| The stated dependency order turns out to have a cycle (for example Teams needing Workspace). | Break it with an event raised by the earlier module; record each case in this PRD. |

## Dependencies

- PRD-00b (names), PRD-01 (morph map, baseline), PRD-02 (policies and tests).
- PRD-09 moves Vue pages to matching folders afterwards.
- PRD-10, PRD-11 and PRD-13 add code in module form.

## Decisions

Taken by the owner on 2026-12-31 (see `DECISIONS.md` for the full list).

- The restructure is still wanted, but it follows phases 0 and 1 and the design of PRD-11 and PRD-13; it is not committed work yet.
- New modules (Survey, Curriculum additions) are built in module form first.
- `Partner` is owned by Teams; partner accounts and invitations by Identity.

## Open questions

1. Should `Milestone` live in PblCycle (schedule) with gates in Workspace, as proposed, or should all milestone concepts sit together?
2. Should Defense and Expo be a separate `Closing` module, given that closing events are now configurable per block?
3. Does `Commit` stay? The audit found no use outside the model; PRD-11 decides whether commit syncing is built.
4. Is the dashboard better placed in its own `Dashboard` module than in Platform?
5. Should module-level database migrations be introduced later for new modules such as Survey?

## Out of scope

- Frontend folder moves and the UI rebuild (PRD-06 to PRD-09).
- New features (PRD-10, PRD-11, PRD-13).
- Performance work, caching and queues, except where a boundary rule requires them.
