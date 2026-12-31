# Architecture and feature audit, December 2026

Scope: backend structure, feature inventory and coupling at commit `f7ef201`. Method: reading of routes, bootstrap files, providers, most services and about 20 controllers in full, grep for the rest; then a test run and database probes. Supersedes `docs/architecture.md` and `docs/GAP-ANALYSIS.md` where they differ.

The restructuring that follows from this audit is specified in `docs/prd/PRD-05-modular-monolith.md`; bug fixes in `PRD-01-baseline-and-bug-fixes.md`.

## Summary

- One flat `App\` namespace: 53 models, 26 service files, 133 routes. No policies, events, listeners, jobs or enums. Every cross-area call is a direct synchronous call.
- No single class is large. The problem is breadth: `Team`, `PblBlock` and `User` are reached from every area, and a few services read five or more areas directly.
- Documentation overstates what exists. Sprint 12 is not in the repository.
- Several features are half-built: data that only seeders can create, and code paths that no screen reaches.

## Baseline (run 2026-12-31)

- `php artisan test`: 200 tests, 200 passed, 578 assertions, about 104 seconds.
- This holds only when `APP_KEY` is set in the environment. A fresh checkout has no `.env`, and `phpunit.xml` sets no key, so 67 tests fail with "No application encryption key has been specified".
- `npm run build` succeeds.

### After PRD-00b and PRD-01

- `php artisan test`: 230 tests, 230 passed, 866 assertions, about 15 seconds on SQLite (about 60 seconds on a first PostgreSQL 16 run).
- No `.env`, `APP_KEY` variable or built front-end assets are needed.

## Documentation versus code

| Claim | Actual |
|---|---|
| `CLAUDE.md`: 59 models | 53 |
| `CLAUDE.md`: about 80 migrations | 58 |
| `CLAUDE.md`: 24 services | 26 files (21 top-level, 5 provider or client files in subfolders) |
| `CLAUDE.md`: 222 tests, 623 assertions | 200 tests, 578 assertions |
| `CLAUDE.md`: Sprint 12 in progress with untracked files | No trace in the working tree, stash, branches or history |
| `GAP-ANALYSIS.md`: Sprints 6 to 10 missing or unwired | All have services, controllers, routes and tests |
| `architecture.md`: notifications never dispatched | Dispatched at `LogbookService.php:83` and `ConsultationService.php:24` |
| `architecture.md`: one container binding | Four |

## Feature inventory by proposed context

The grouping is a proposal; the code declares no contexts.

| Context | Models | Services, contracts, other | Controllers |
|---|---|---|---|
| Identity | User | SiakadClient, HttpSiakadClient, FakeSiakadClient, StudentsImport, SiakadTestCommand | Auth/* (11), ProfileController, StudentImportController |
| Academic | Department, StudyProgram, Course, AcademicTerm | TermContext | SemesterController |
| Curriculum | Cpl, Cpmk | none | none |
| PBL cycle | PblBlock, BlockCourse, BlockLecturer, Enrollment, ScheduleTemplate, TemplateMilestone, Milestone | PblBlockService, BlockCloneService | BlockController, BlockCloneController |
| Teams | Project, ProjectCourse, ProjectProposal, Team, TeamMember | ProposalService, TeamService | ProjectController, TeamController |
| Workspace | Task, MilestoneGate, MilestoneFeedback, DeliverableTemplate, ChecklistItem, TeamChecklistCompletion, Consultation | TaskService, MilestoneService, ConsultationService, ConsultationScheduled | TaskController, MilestoneController, ConsultationController |
| Logbook | Logbook, LogbookEvidence, Repository, GitIdentity, Commit | LogbookService, EvidenceVerifier, GitProvider, GitHubProvider, FakeGitProvider, LogbookVerified | LogbookController |
| Submissions | Deliverable, DeliverableVersion, RevisionRequest, OriginalityCheck | DeliverableService, OriginalityService, OriginalityProvider, FakeOriginalityProvider | DeliverableController, OriginalityController |
| Assessment | Rubric, Assessment, CpmkAttainment, CplAttainment, PeerAssessment, SelfAssessment, Reflection, Contribution, Defense, DefenseScore, ExpoFeedback | GradingService, PeerAssessmentService, ContributionService, DefenseService, ExpoService | RubricController, AssessmentController, PeerAssessmentController, ContributionController, DefenseController, ExpoController |
| Reporting | TeachingEvaluation, ObeReport | AnalyticsService, ObeReportService, TeachingEvaluationService, GradeReportExport, LogbookReportExport, CplSheet, CpmkSheet | AnalyticsController, ObeReportController, TeachingEvaluationController, ReportController |
| Showcase | ProjectShowcase, ProjectClap, ProjectComment, ProjectFollow | ShowcaseService | Showcase/ShowcaseController, ClapController, CommentController; ShowcaseCurationController, ProjectFollowController |
| Platform | Setting | HandleInertiaRequests | Admin/SettingsController, AuditLogController, NotificationController, DashboardController |

## Half-built features

| Feature | State |
|---|---|
| Academic data (departments, programs, courses, terms) | No CRUD; created only by seeders, factories and tests |
| Curriculum (CPL, CPMK) | No CRUD, no services, no controllers |
| Team repository and git identity | No HTTP path creates `Repository` or `GitIdentity`; commit verification can never succeed for a real team |
| `Commit` model | Unused outside model definitions |
| Originality check | Bound to `FakeOriginalityProvider` in every environment (`AppServiceProvider.php:22`) |
| Deliverable file upload | `DeliverableService::submit` accepts files; `DeliverableController.php:52` never passes any |
| Admin role | No dashboard branch; excluded from `isStaff()` and `isApprover()` |
| Sprint 12 (curriculum version, graduate profile, study material, Sub-CPMK, RPS) | Absent |

## Coupling

`User`, `Team` and `Milestone` are imported almost everywhere and are omitted below unless they matter.

| Context | Reaches into |
|---|---|
| Identity | PBL cycle (`StudentImportController`); `User` has relations into seven contexts |
| PBL cycle | Academic, Identity; block clone writes Assessment rubrics (`BlockCloneService.php:66`) |
| Teams | PBL cycle, including `Enrollment` by inline class name (`TeamService.php:62,98`) |
| Workspace | Teams, PBL cycle |
| Logbook | Teams, PBL cycle, Identity |
| Submissions | Teams, PBL cycle |
| Assessment | Logbook, Workspace, Submissions, Curriculum, Teams, PBL cycle |
| Reporting | Assessment, Submissions, Academic, PBL cycle, Teams, Curriculum |
| Showcase | Teams, Academic; writes `projects.visibility` |
| Platform (dashboard) | Nearly all |

Worst dependencies:

1. `DashboardController`: imports 7 models, uses 3 more by class name, resolves 2 services; one 182-line read model for all roles.
2. `ContributionService.php:17-134`: queries Logbook, LogbookEvidence, Task, PeerAssessment and SelfAssessment directly.
3. `AnalyticsService`: 8 models from 5 contexts.
4. `GradingService.php:86,127`: walks `rubric.course.cpmks.cpls`. The rubric-to-CPMK link is a `cpmk_id` inside the `definition` JSON (line 103); no foreign key protects it.
5. `OriginalityProvider`: the contract takes and returns Eloquent models.
6. `ShowcaseService.php:23,37,47`: writes `Project.visibility`, owned by another context.

Hidden coupling:

- `Team` has 23 relation methods, `PblBlock` 14, `User` 10 plus `activeTeam()`. They form cycles with nearly every context.
- Models share one namespace, so same-namespace references carry no `use` statement today. Moving models means adding imports throughout.
- No morph map is registered. Activity log, media library, role assignments and notifications store class names; moving a model breaks existing rows unless a morph map and a data migration come first.

Largest files:

| Area | Files (lines) |
|---|---|
| Services | TeamService 219, ShowcaseService 193, MilestoneService 181, GradingService 175, PeerAssessmentService 171, ContributionService 147 |
| Controllers | DashboardController 182, TeamController 153, MilestoneController 138, TaskController 112, PeerAssessmentController 112 |
| Models | Team 160, User 124, PblBlock 101, Project 96 |
| Other | `DatabaseSeeder.php` 740, `Pages/Dashboard.vue` 453 |

## Routes

133 routes: 118 in `routes/web.php`, 15 in `routes/auth.php`. No `api.php`.

| Area | Routes |
|---|---|
| Google and SIAKAD login | 4 |
| Public showcase | 5 |
| Dashboard, semester, profile | 5 |
| Blocks, clone, import | 8 |
| Projects | 6 |
| Teams | 10 |
| Tasks, milestones, consultations | 19 |
| Logbook | 6 |
| Deliverables, originality | 9 |
| Rubrics, assessments, peer, contributions, defense, expo | 19 |
| Analytics, evaluations, OBE, reports | 13 |
| Curation, follows | 8 |
| Notifications, audit, admin | 6 |

One flat `auth` group covers lines 55 to 220. No route uses role or permission middleware. Block routes bind `{block}` in some places and `{pblBlock}` in others.

## Composition

- Autoload: `App\` to `app/`, `Database\Factories\`, `Database\Seeders\`; `Tests\` in dev. No module package is installed.
- `bootstrap/providers.php`: `AppServiceProvider` only.
- Bindings: `GitProvider` to `GitHubProvider`, `OriginalityProvider` to `FakeOriginalityProvider`, `SiakadClient` to `HttpSiakadClient`, `TermContext` scoped.
- `AppServiceProvider::boot()` queries the `settings` table on every boot.

## Database and tests

- 58 migrations in one directory with 107 `constrained()` calls; foreign keys cross every context.
- 23 factories for 53 models.
- One 740-line `DatabaseSeeder`, organized by sprint.
- Tests are organized by sprint (`Sprint0AuthTest` to `Sprint10Test`, plus `PaginationTest` and Breeze tests). Sprints 2 to 8 are mostly service-level; HTTP authorization is barely covered.
- `phpunit.xml` uses in-memory SQLite. `ShowcaseService.php:168` uses `ilike`, which only PostgreSQL supports, so the showcase search cannot be covered on SQLite.

## Data model limits recorded, not changed

Found while tightening the database constraints (2026-12-31).

| Location | Limit |
|---|---|
| `defenses.panel_user_ids` | Panelist ids are kept in a JSON array, so no foreign key checks them: a hard deleted user stays listed and a wrong id is accepted by the database. A `defense_panelists` table would fix it. |
| Soft delete with table-wide unique keys | A soft deleted row keeps its key (`users.email`, `nim`, `nip`, `google_id`, project and team slugs, course and department codes, `cpls`, `cpmks`, `rubrics`, `enrollments`, `deliverables` and others), so a new row with the same value fails. Writers must restore the old row, or the key must become a partial index on `deleted_at IS NULL`. |
| `deliverables` (team_id, milestone_id) | One deliverable per team and milestone, although `deliverable_templates` allows several templates per milestone. |
| `team_members` | One team per student per block is enforced only in code; the unique key is (team_id, user_id) and the block is on `teams`. |

## Controllers that are not thin

| Location | Issue |
|---|---|
| `DashboardController.php:18-181` | Whole read model with per-role queries |
| `StudentImportController.php:37-47` | Enrollment logic |
| `ContributionController.php:20-39` | Recomputes and writes on a GET; duplicates `ContributionService::individualGrade` |
| `RubricController.php:28,55` | Direct create and update; no rubric service |
| `TaskController.php:68` | Direct update bypasses `TaskService::assign` |
| `TeamController.php:27-33,44-46`, `BlockController.php:26-29,39-43`, `ProjectController.php:23,36-40` | List and lookup queries |
| `AuditLogController.php:13-32` | Filter building |
| `Auth/GoogleController.php:31-55` | User provisioning and role assignment |

## Bugs

| Evidence | Location | Bug |
|---|---|---|
| Run | `StudentImportController.php:39` | Calls `User::enrollments`, which does not exist; an import with `class_name` throws. A naive fix would enroll every not-yet-enrolled SIAKAD student, not only the imported rows. |
| Read | `app/Imports/StudentsImport` | Imported students receive no role |
| Run | `ObeReportService.php:24,41`, `GradeReportExport` | Read `->name` on CPMK and CPL; the tables have `code` and `description` and the models have no accessor, so names are blank |
| Run | `User.php:87` | `activeTeam()` filters on status `setup`; the enum is `forming, active, completed`, so students in forming teams see no team |
| Read | `TaskController.php:68` | Skips the membership check in `TaskService::assign` |
| Read | `ContributionController.php:20-39` | State change on GET |
| Read | `LogbookService.php:89-98` | `reject` has no status check, so a verified logbook can be rejected afterwards; a rejected logbook can never be resubmitted because `submit` accepts only `draft` |
| Read | `create_logbooks_table` migration, `LogbookController.php:36-41` | No unique constraint on student and week, and `week` is a typed number 1 to 16 unrelated to dates; duplicates and backfilling are undetectable |
| Read | `routes/console.php`, `app/Notifications/` | Nothing is scheduled and only two notifications exist (database channel); no reminder of any due item |
