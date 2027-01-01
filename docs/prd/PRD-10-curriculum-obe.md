# PRD-10: Curriculum and OBE chain

Status: Draft
Date: 2026-12-31
Depends on: PRD-01-baseline-and-bug-fixes.md, PRD-02-authorization.md, PRD-05-modular-monolith.md
Related: PRD-00-pbl-process.md, PRD-00b-conventions-and-glossary.md, PRD-06-design-system.md, PRD-07-navigation-and-shell.md, PRD-12-demo-seed-data.md, docs/audit/2026-12-architecture.md

## Problem

The platform reports outcome attainment (CPMK and CPL) but the curriculum that defines those outcomes cannot be managed in the application, and the upper part of the OBE chain does not exist.

- `CLAUDE.md` describes Sprint 12 (`CurriculumVersion`, `ProfilLulusan`, `BahanKajian`, `SubCpmk`, `Rps`, `RpsSession`) as in progress. None of these exist in the repository, its history, stashes or branches (confirmed by search). This PRD treats the work as not started.
- `Department`, `StudyProgram`, `Course`, `AcademicTerm`, `Cpl` and `Cpmk` have no controllers or screens; their data is created only by seeders, factories and tests (confirmed by reading).
- `cpmks` and `cpls` have columns `code` and `description` and no `name` (confirmed by run), yet `app/Services/ObeReportService.php:24,41` and `app/Exports/GradeReportExport.php` read `->name`, so outcome names are blank in OBE reports and grade exports.
- A rubric criterion's link to a CPMK is a `cpmk_id` key inside the `rubrics.definition` JSON, read at `app/Services/GradingService.php:103`. No foreign key protects it: deleting or re-coding a CPMK silently breaks attainment, and criteria without the key are silently skipped (`GradingService.php:104-106`).
- CPL are attached directly to a study program with no version, so a curriculum revision would rewrite the outcomes of past blocks.

## Goals

- Coordinators and heads of program manage the full curriculum in the application, without seeders.
- The OBE chain is complete and traceable: graduate profile to CPL to CPMK to Sub-CPMK to RPS session, and study material to course.
- Curricula are versioned, so finished blocks keep the outcomes they were assessed against.
- Rubric criteria reference CPMK through enforced relations.
- Outcome codes and descriptions appear correctly in every report.

## Non-goals

- Changing the attainment formulas of `GradingService` and `ObeReportService` beyond the data source of the criterion-to-CPMK link.
- Importing curriculum documents automatically from PDF or Word.
- Scheduling, room allocation or attendance per RPS session.
- Integration with SIAKAD for course data.

## Users and roles affected

- program_coordinator and kaprodi: manage curriculum versions, profiles, CPL, study materials, courses, CPMK; approve RPS.
- lecturer: authors RPS and Sub-CPMK for courses they teach; reads the rest.
- kajur: reads all programs of the department.
- admin: manages departments, study programs and academic terms.
- student: reads the RPS and outcomes of courses in their block.

## Requirements

### Academic reference data

- CUR-1: An admin can create, edit and archive departments, study programs and academic terms through screens in the Academic module.
  - The term part is done (D81 to D84): terms are created, edited, activated, closed and reopened at `/admin/terms`, and deleted while unused, so they are not archived. Departments and study programs are still open.
- CUR-2: A program_coordinator or kaprodi can create, edit and archive courses of their own study program, including code, name, credits and semester.
- CUR-3: Archiving is a soft delete, and a record referenced by a block, rubric or assessment cannot be hard-deleted.

### Curriculum version

- CUR-4: A `CurriculumVersion` belongs to a study program and has a name, a start year, a status of `draft`, `active` or `retired`, and at most one version per study program is `active`.
- CUR-5: Every `GraduateProfile`, `Cpl`, `StudyMaterial` and course-to-curriculum assignment belongs to exactly one curriculum version.
- CUR-6: A `PblBlock` records the curriculum version it runs under, set at creation to the program's active version and immutable once the block has any assessment.
- CUR-7: A curriculum version with status `active` or `retired` cannot have its CPL or CPMK codes changed or deleted if any block references the version; descriptions may be corrected and the change is recorded in the activity log.
- CUR-8: A coordinator can duplicate a curriculum version into a new draft, copying profiles, CPL, study materials, CPMK, Sub-CPMK and all mappings.

### Outcomes and mappings

- CUR-9: A `GraduateProfile` has a code and a description and maps to one or more `Cpl` of the same version.
- CUR-10: A `Cpl` has a code, a description and a category (attitude, knowledge, general skill, specific skill), unique by code within a version.
- CUR-11: A `StudyMaterial` has a code, a name and a description, maps to one or more `Cpl`, and maps to one or more courses.
- CUR-12: A `Cpmk` belongs to a course within a curriculum version, has a code and a description, and maps to one or more `Cpl` of the same version with an optional contribution weight.
- CUR-13: A `SubCpmk` belongs to one `Cpmk` and has a code, a description and an order.
- CUR-14: The application shows a traceability matrix per curriculum version (profiles by CPL, CPL by course, CPL by CPMK) and flags every CPL with no CPMK and every CPMK with no CPL.

### RPS

- CUR-15: An `Rps` belongs to a course, a curriculum version and an academic term, has an author, a status of `draft`, `submitted`, `approved` or `revision_requested`, and a revision number.
- CUR-16: An `RpsSession` belongs to an `Rps` and has a week number, one or more `SubCpmk`, topics, learning method, assessment form, assessment weight and references, and the weights of the sessions of one RPS sum to 100 before submission is allowed.
- CUR-17: A lecturer assigned to the course in the term can create and edit the RPS while it is `draft` or `revision_requested`; a kaprodi or program_coordinator of the program approves or requests revision with a note.
- CUR-18: An approved RPS is read-only; changing it creates a new revision that keeps the previous one.
- CUR-19: An RPS session can be marked as a PBL session and linked to a milestone of a block that includes the course.
- CUR-20: An approved RPS can be exported to PDF in the active locale.

### Rubric link

- CUR-21: Rubric criteria are stored in a `rubric_criteria` table (rubric, order, name, description, weight, level descriptors) and a `rubric_criterion_cpmk` relation with foreign keys to `cpmks`.
- CUR-22: A migration converts every existing `rubrics.definition.criteria` entry to rows, preserving criterion ids used as keys in `assessments.scores`, and reports any `cpmk_id` that does not resolve.
- CUR-23: A rubric cannot be activated unless every criterion maps to at least one CPMK of the rubric's course and the criterion weights sum to 100.
- CUR-24: `GradingService` computes attainment from the relational link, and a criterion without a CPMK is a validation error rather than silently skipped.
- CUR-25: A CPMK referenced by a rubric criterion or an attainment record cannot be deleted.

### Reports

- CUR-26: OBE reports, the OBE PDF and grade exports show the outcome `code` and `description`; no code reads a `name` attribute on `Cpl` or `Cpmk`.
- CUR-27: The OBE report of a block uses the curriculum version recorded on the block.

### Authorization and audit

- CUR-28: Every create, update, archive, approve and duplicate action in this PRD is authorized by a policy scoped to the user's study program (department for kajur, global for admin).
- CUR-29: Every such action is recorded in the activity log.

## Acceptance criteria

- Starting from an empty database with only reference roles and one admin, a coordinator can build a program's curriculum (version, profiles, CPL, study materials, courses, CPMK, Sub-CPMK) and a lecturer can author an RPS that a kaprodi approves, all through the UI (CUR-1 to CUR-5, CUR-9 to CUR-18).
- Activating a second curriculum version retires the first; a finished block still reports against the first (CUR-4, CUR-6, CUR-27).
- Attempting to change a CPL code of a version used by a block is rejected with a clear message (CUR-7).
- The traceability matrix lists an intentionally unmapped CPL as a gap (CUR-14).
- Submitting an RPS whose session weights sum to 90 is rejected (CUR-16).
- After the migration, every pre-existing assessment yields the same CPMK and CPL attainment values as before; a test compares values computed before and after on the demo seed (CUR-21, CUR-22, CUR-24).
- Deleting a CPMK used by a rubric fails at the database level (CUR-25).
- A generated OBE report and grade export show non-empty outcome code and description for every row (CUR-26).
- Authorization tests cover wrong role and wrong program for each action (CUR-28).
- Architecture tests of PRD-05 pass with the new classes in `Curriculum` and `Academic`.

## Technical approach

Module placement (PRD-05): `Academic` owns `Department`, `StudyProgram`, `Course`, `AcademicTerm`. `Curriculum` owns `CurriculumVersion`, `GraduateProfile`, `Cpl`, `StudyMaterial`, `Cpmk`, `SubCpmk`, `Rps`, `RpsSession` and the mapping tables. `Assessment` owns `RubricCriterion` and depends on Curriculum's `Cpmk` model for the relation only.

Data model (new unless marked):

| Table | Key columns | Notes |
|---|---|---|
| `curriculum_versions` | `study_program_id`, `name`, `start_year`, `status` | Partial unique index: one `active` per program |
| `graduate_profiles` | `curriculum_version_id`, `code`, `description` | |
| `cpls` (existing) | add `curriculum_version_id`, `category` | Backfill: one version per program created from existing rows |
| `graduate_profile_cpl` | `graduate_profile_id`, `cpl_id` | |
| `study_materials` | `curriculum_version_id`, `code`, `name`, `description` | |
| `cpl_study_material`, `course_study_material` | pivots | |
| `curriculum_courses` | `curriculum_version_id`, `course_id`, `semester`, `credits` | Course membership per version |
| `cpmks` (existing) | add `curriculum_version_id` | `course_id` kept |
| `cpmk_cpl` (existing pivot) | add `weight` | |
| `sub_cpmks` | `cpmk_id`, `code`, `description`, `sort_order` | |
| `rps` | `course_id`, `curriculum_version_id`, `academic_term_id`, `author_id`, `status`, `revision`, `approved_by_id`, `approved_at` | |
| `rps_sessions` | `rps_id`, `week`, `topics`, `method`, `assessment_form`, `weight`, `references`, `is_pbl`, `milestone_id` nullable | |
| `rps_session_sub_cpmk` | pivot | |
| `rubric_criteria` | `rubric_id`, `key` (legacy criterion id), `name`, `description`, `weight`, `levels` JSON, `sort_order` | Replaces `rubrics.definition.criteria` |
| `rubric_criterion_cpmk` | `rubric_criterion_id`, `cpmk_id` | Foreign keys, restrict on delete |
| `pbl_blocks` (existing) | add `curriculum_version_id` | Backfilled |

Steps:

1. Fix `->name` reads (CUR-26) under PRD-01 if not already done; this PRD verifies it.
2. Add `curriculum_versions` and backfill one active version per study program; attach existing CPL, CPMK and blocks.
3. Add rubric criteria tables and the conversion migration; keep `rubrics.definition` read-only for one release as a fallback, then drop the `criteria` key.
4. Switch `GradingService` and `BlockCloneService` (which copies rubrics) to the relational model behind an Assessment contract.
5. Build Academic CRUD, then Curriculum CRUD and the matrix, then RPS authoring and approval, each with policies, form requests, services and pages following PRD-06 to PRD-09.
6. Extend `CurriculumDemoSeeder` and `AcademicDemoSeeder` (PRD-12).

## Affected files

- New under `app/Modules/Academic/` and `app/Modules/Curriculum/`: models, services, policies, controllers, form requests, routes
- New pages under `resources/js/Pages/Academic/` and `resources/js/Pages/Curriculum/`
- Changed: `app/Services/GradingService.php` (line 86-127 region), `app/Services/ObeReportService.php:24,41`, `app/Exports/GradeReportExport.php`, `app/Exports/CplSheet.php`, `app/Exports/CpmkSheet.php`, `app/Services/BlockCloneService.php:66`, `app/Http/Controllers/RubricController.php:20-55`, `app/Models/Rubric.php`, `app/Models/Cpl.php`, `app/Models/Cpmk.php`, `app/Models/PblBlock.php`, `resources/views/pdf/obe-report.blade.php`, `resources/js/Pages/Rubrics/*`
- New migrations for every table above; factories for every new model
- `CLAUDE.md` (remove the claim of in-progress Sprint 12 files)

(Paths under `app/Services` and `app/Models` move to module folders when PRD-05 extracts them; the names here are the current locations.)

## Risks and mitigations

| Risk | Mitigation |
|---|---|
| Rubric conversion changes historical attainment | Snapshot test comparing attainment before and after on seeded and (if available) production-like data; keep JSON for one release |
| Existing criterion ids are not unique or are missing | Migration generates stable keys and rewrites matching `assessments.scores` keys in the same transaction; reports anomalies |
| Versioning adds friction for small programs | A default version is created automatically; duplication (CUR-8) makes a new version a single action |
| Sprint 12 work resurfaces from another machine | This PRD's English names and schema are the target; any recovered code is reviewed against it, not merged as is |
| Lecturers bypass RPS authoring | RPS is not a precondition for running a block in this PRD; see open question 3 |

## Dependencies

- PRD-05 module structure; PRD-02 policy conventions; PRD-06 and PRD-07 for screens and the Curriculum sidebar group; PRD-12 for seed data.

## Open questions

1. Is `StudyMaterial` (bahan kajian) mapped to CPL only, or also directly to CPMK?
2. CPL categories: are the four standard categories (attitude, knowledge, general skill, specific skill) correct for all programs?
3. Should an approved RPS for every bundled course be required before a block can start?
4. Is the CPL-to-CPMK weight used in attainment, or informational only? Current code treats all linked CPL equally.
5. Who approves an RPS: kaprodi only, or also program_coordinator?
6. Is a specific Polinema RPS PDF template required?
7. Are the English entity names acceptable, with Indonesian labels (Profil Lulusan, Bahan Kajian) shown only in the `id` locale?

## Out of scope

- Course scheduling and lecturer workload.
- Assessment plans outside PBL (quizzes, exams) and their grading.
- Accreditation document generation beyond the existing OBE report.
