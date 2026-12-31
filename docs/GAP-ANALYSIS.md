# Gap Analysis — PBL Polinema System

> **Superseded.** This document is out of date. See `docs/audit/2026-12-architecture.md` for the current state and `docs/prd/README.md` for planned changes.

> Snapshot date: Sprint 5 complete / Sprint 6 partial. 103 tests passing.

---

## Sprint Coverage Matrix

**Legend:** ✅ complete · ◐ partial · ❌ not started

| Sprint | Feature | DB | Model | Service | Controller | Route | UI | Test |
|---|---|:---:|:---:|:---:|:---:|:---:|:---:|:---:|
| **0** | Foundation & Auth | ✅ | ✅ | ◐ | ◐ | ◐ | ◐ | ◐ |
| **1** | Semester Setup & Proposals | ✅ | ✅ | ✅ | ✅ | ✅ | ✅ | ✅ |
| **2** | Team Formation | ✅ | ✅ | ✅ | ✅ | ✅ | ✅ | ✅ |
| **3** | Milestones, Kanban & Gates | ✅ | ✅ | ✅ | ✅ | ✅ | ✅ | ✅ |
| **4** | Submission & Multi-Subject Grading | ✅ | ✅ | ✅ | ✅ | ✅ | ✅ | ✅ |
| **5** | Monitoring & Assurance | ✅ | ✅ | ✅ | ✅ | ✅ | ✅ | ✅ |
| **6** | Peer/Self Assessment & Analytics | ✅ | ✅ | ✅ | ❌ | ❌ | ❌ | ❌ |
| **7** | Defense (M3) & Expo | ❌ | ❌ | ❌ | ❌ | ❌ | ❌ | ❌ |
| **8** | OBE Close-the-Loop | ❌ | ❌ | ❌ | ❌ | ❌ | ❌ | ❌ |
| **9** | Public Showcase | ❌ | ❌ | ❌ | ❌ | ❌ | ❌ | ❌ |
| **10** | Reports & Hardening | ❌ | ❌ | ❌ | ❌ | ❌ | ❌ | ❌ |

---

## Sprint 0 — What's Partial

Sprint 0 set up the database foundation and Breeze auth, but several Sprint 0 features from the plan were **not implemented**:

| Planned feature | Status | Notes |
|---|---|---|
| Dept / Prodi / Course / Term / PblBlock / ScheduleTemplate migrations | ✅ | All present |
| Spatie permission (RBAC) | ✅ | 5 roles seeded |
| Spatie activitylog | ✅ | Wired on User, Project, Team |
| Standard email + password auth (Breeze) | ✅ | Login/register/reset working |
| **Google Workspace OAuth** (`hd=polinema.ac.id`) | ❌ | No Socialite config, no OAuth controller/route |
| **SIAKAD login-endpoint proxy** (NIM+password → api.polinema.ac.id) | ❌ | No `SiakadClient`, no SIAKAD login route |
| **CSV/Excel student master import** | ❌ | No import controller, no `maatwebsite/excel` usage |
| In-app enrollment (editable class) | ✅ | `BlockController@enroll` present |

---

## Sprint 6 Spotlight — Orphaned Backend

Sprint 6 crashed mid-run (API connection drop after 50 min / 35 tool uses). The agent wrote the DB layer and services before the crash.

### What EXISTS

| Layer | Files | Status |
|---|---|---|
| Migrations | `peer_assessments`, `self_assessments`, `reflections`, `contributions` | ✅ |
| Models | `PeerAssessment`, `SelfAssessment`, `Reflection`, `Contribution` | ✅ |
| Model relations | `User`: 5 new peer/self/reflection/contribution relations | ✅ |
| Model relations | `Team`: 4 new peer/self/reflection/contribution relations | ✅ |
| Services | `PeerAssessmentService`, `ContributionService`, `AnalyticsService` | ✅ |

### What is MISSING (orphaned backend — no HTTP layer)

| Missing file | Purpose |
|---|---|
| `app/Http/Controllers/PeerAssessmentController.php` | `index`, `storePeer`, `storeSelf`, `storeReflection` |
| `app/Http/Controllers/ContributionController.php` | `show` |
| `app/Http/Controllers/AnalyticsController.php` | `block`, `program`, `department` |
| Routes in `routes/web.php` | `/teams/{team}/milestones/{milestone}/peer-assessments` · `/teams/{team}/contributions` · `/analytics/**` |
| `resources/js/Pages/PeerAssessment/Index.vue` | Peer/self/reflection forms, completion status |
| `resources/js/Pages/Contributions/Show.vue` | Per-member contribution factor table |
| `resources/js/Pages/Analytics/Block.vue` | Block-level CPMK attainment view |
| `resources/js/Pages/Analytics/Program.vue` | CPL trend per block |
| `resources/js/Pages/Analytics/Department.vue` | Cross-program comparison |
| `tests/Feature/Sprint6Test.php` | ~15 tests |

To complete Sprint 6: wire controllers + routes + Vue pages + tests. All business logic is already in the services — no service changes needed.

---

## Cross-Cutting Gaps

### 1. No Laravel Policy classes

The plan specified `Policies/Gates` for RBAC. The actual implementation uses **imperative `DomainException` throws inside services** (`hasRole`/`hasAnyRole` checks). This works but means:
- Authorization is not tested via HTTP (HTTP-level 403s aren't produced — only service-level exceptions)
- No `php artisan make:policy` artifacts; `Gate::` / `@can` directives don't apply

**Recommendation:** Acceptable for current scale. Add Policies in Sprint 10 hardening if needed for HTTP-level 403 responses and Blade/Vue `@can` guards.

### 2. Notifications defined but never dispatched

Two notification classes exist (`LogbookVerified`, `ConsultationScheduled`) but **no `->notify()` or `Notification::send()` call sites exist** anywhere in the codebase.

**Missing dispatch points:**
- `LogbookService::verify()` → should `$logbook->user->notify(new LogbookVerified($logbook))`
- `ConsultationService::schedule()` → should notify team members: `new ConsultationScheduled($consultation)`

**Recommendation:** Add dispatch calls in the two service methods. Low effort.

### 3. `logbook_evidences.media_id` missing FK constraint

Declared as `unsignedBigInteger('media_id')->nullable()` with **no `->constrained('media')`**. This is a soft reference to Spatie MediaLibrary's `media` table — intentional or oversight?

**Recommendation:** If file-upload evidence (`type='file'`) is to use medialibrary, add the FK or use `InteractsWithMedia` on `LogbookEvidence`. If file upload isn't needed here, document the intent.

### 4. No SE documentation (now being created)

The plan committed to producing `/docs` with SRS, ERD, use-case, sequence, and class diagrams as sprint deliverables. None existed before this task. These files (`erd.md`, `domain-model.md`, `architecture.md`, `sequences.md`) are the first SE artifacts.

**Still missing from the plan's SE artifact list:**
- SRS (Software Requirements Specification)
- Use-case diagram
- Sprint backlogs / product backlog (living)

### 5. `AcademicTerm` has no relations defined

`AcademicTerm` is used in `PblBlock` as a FK but the `AcademicTerm` model has no reverse relation (`pblBlocks() HasMany`). Not a blocker but inconsistent.

### 6. Several models missing `HasFactory`

`Cpl`, `Cpmk`, `PblBlock`, `Project`, `ProjectProposal`, `Enrollment` do **not** use `HasFactory`. Tests that need these create them via direct `Model::create()` or service calls. This is a pragmatic choice but means no `CplFactory`, `ProjectFactory`, etc.

---

## Recommended Remediation Order

| # | Action | Effort | Impact |
|---|---|---|---|
| 1 | **Complete Sprint 6** — wire controllers, routes, 3 Vue pages, `Sprint6Test` | Medium | Eliminates orphaned backend; unlocks contribution-based grading in UI |
| 2 | **Dispatch notifications** — 2 lines in `LogbookService` + `ConsultationService` | Trivial | Activates already-built notification center |
| 3 | **Sprint 7 — Defense (M3)** | Large | Completes the assessment cycle; tables: `defenses`, `expo_feedback`, `industry_feedback`, `originality_checks` |
| 4 | **Sprint 8 — OBE close-the-loop** | Medium | Teaching evaluations → OBE CI report → clone-block |
| 5 | **Sprint 0 auth backfill** — Google OAuth + SIAKAD proxy | Medium | Enables real Polinema login; SiakadClient is already designed (FakeGitProvider as model) |
| 6 | **CSV import** — maatwebsite/excel student import | Small | Completes enrollment pipeline |
| 7 | **Sprint 9 — Public Showcase** | Large | Kickstarter-style homepage; tables: project_showcases, project_claps, project_comments |
| 8 | **Sprint 10 — Reports & Hardening** | Large | Excel/PDF export, Policies, perf, SEO |
| 9 | **Add `HasFactory` to missing models** | Trivial | Enables factory-based test fixtures |
| 10 | **Add `pblBlocks()` to `AcademicTerm`** | Trivial | Consistency |

---

## Test Count by Sprint

| File | Tests | Status |
|---|---|---|
| `Sprint1Test.php` | 17 | ✅ all pass |
| `Sprint2Test.php` | 14 | ✅ all pass |
| `Sprint3Test.php` | 16 | ✅ all pass |
| `Sprint4Test.php` | 15 | ✅ all pass |
| `Sprint5Test.php` | 16 | ✅ all pass |
| `Sprint6Test.php` | ❌ missing | ~15 needed |
| Auth (Breeze) | 16 | ✅ all pass |
| Profile / Example | ~8 | ✅ all pass |
| **Total** | **102 passing** | **+~15 Sprint 6 needed** |
