# PRD-00b: Conventions and glossary

Status: Draft
Date: 2026-12-31
Depends on: none
Related: PRD-00-pbl-process.md, PRD-05-modular-monolith.md, PRD-08-internationalization.md, PRD-10-curriculum-obe.md, docs/audit/2026-12-conventions.md

## Problem

The product owner has set English as the code convention. A scan of the repository on 2026-12-31 found that identifiers, route names, column names and test names are already English, but:

- User-facing strings are hard-coded in two languages: flash messages and exception messages in Indonesian in `app/Services/TeamService.php` (17 lines), `app/Http/Controllers/TeamController.php`, `app/Services/MilestoneService.php`, `app/Http/Controllers/ShowcaseCurationController.php`, `app/Services/TaskService.php` and about 15 other PHP files; 32 of 76 frontend files contain Indonesian text and the rest English.
- `CLAUDE.md` names planned Sprint 12 entities in Indonesian (`ProfilLulusan`, `BahanKajian`).
- One stored enum is Indonesian: `academic_terms.semester_type` holds `ganjil` and `genap`.
- One internal array key is Indonesian: the `SiakadClient` contract returns `['nim', 'name', 'prodi']` (`app/Contracts/SiakadClient.php:9`, `app/Services/Siakad/HttpSiakadClient.php:39`), and tests use a `$prodi` variable (`tests/Feature/Sprint5Test.php:38`).
- Local variables are abbreviated beyond recognition in services: `$tm` (22 uses), `$att` (10), `$bl` (8), `$lb` (7), `$bc` (6), `$ev` (2).
- Status values are bare strings repeated across models, services and Vue files; one already drifted (`'setup'` used as a team status in `app/Models/User.php:87`).
- Names are inconsistent in places: the block route parameter is `{block}` on some routes and `{pblBlock}` on others; tests are named by sprint (`Sprint3Test.php`), not by what they test.
- Domain terms and acronyms are not defined anywhere, so new contributors cannot tell `Cpl` from `Cpmk` or what a "gate" is.

## Goals

- One written convention for naming and language in code.
- One glossary of domain terms that every PRD and module uses.
- English names fixed for entities that do not exist yet.

## Non-goals

- Renaming database tables or columns that are already English.
- Translating the user interface (PRD-08).
- Code style formatting rules beyond naming and language (the repository's `.editorconfig` and Laravel Pint defaults apply).

## Users and roles affected

Developers and reviewers. No end-user impact.

## Requirements

### Language

- CONV-1: All identifiers (classes, methods, variables, constants, database tables and columns, route names and URIs, config keys, translation keys, file and directory names) are English.
- CONV-2: All code comments, docblocks, commit messages, pull request text, documentation and PRDs are English.
- CONV-3: No user-facing string is hard-coded in PHP or Vue; every such string is a translation key resolved through `__()` or `vue-i18n` (PRD-08).
- CONV-4: Indonesian text exists only in `lang/id.json`, `lang/id/*.php` and in demo seed content (project titles, logbook text, feedback), which imitates what real users write.
- CONV-5: Field names dictated by an external system keep the external spelling at the boundary only (for example `nm_jenjang_prodi` from SKKM in `app/Services/Siakad/HttpSiakadClient.php`) and are mapped to English names before they leave the client class; the `prodi` key returned by `SiakadClient` becomes `study_program`.
- CONV-6: Domain acronyms and Indonesian titles that are proper nouns in Indonesian higher education stay as they are in identifiers: `Cpl`, `Cpmk`, `SubCpmk`, `Rps`, `Kaprodi`, `Kajur`, `Siakad`, `Skkm`, `Nim`, `Nip`, and the official degree-level codes `D3`, `D4`, `S1` (`study_programs.level`). Each is defined in the glossary below. No other Indonesian word or abbreviation (for example `prodi`, `dosen`, `mhs`) is used in an identifier.
- CONV-7: Enum values stored in the database are English snake_case; the two existing Indonesian values `ganjil` and `genap` (`semester_type`) are renamed to `odd` and `even` with a data migration.

### Naming

- CONV-7a: Every status, type, role-in-team, verdict and mode value is a case of a backed PHP enum cast on its model; no status string literal appears in services, controllers, policies or tests.
- CONV-7b: Identifiers are whole English words; abbreviations are limited to widely known ones (`id`, `url`, `ip`, `pdf`, `csv`) and the acronyms of CONV-6. Variables such as `$tm`, `$att`, `$bl`, `$lb`, `$bc`, `$ev` are renamed to what they hold (`$teamMember`, `$attainment`, `$block`, `$logbook`, `$blockCourse`, `$evidence`).
- CONV-8: PHP follows Laravel conventions: `StudlyCase` classes, `camelCase` methods and variables, `snake_case` columns, plural snake_case tables, singular model names.
- CONV-9: A route parameter is the camelCase model name used by the controller signature, and one model has one parameter name everywhere; the block parameter is `{block}` on every route.
- CONV-10: Route names are `resource.action` in English, prefixed by module where ambiguous (for example `showcase.curation.publish`).
- CONV-11: Modules are named with a singular or collective English noun in StudlyCase under `app/Modules/` (Identity, Academic, Curriculum, PblCycle, Teams, Workspace, Logbook, Submissions, Assessment, Reporting, Showcase, Survey, Platform).
- CONV-12: Vue components are `PascalCase.vue`; pages live in `resources/js/Pages/<Module>/`; shared UI primitives live in `resources/js/Components/ui/`.
- CONV-13: Translation keys are English, dot-separated, grouped by module (for example `teams.member.removed`).

### Tests

- CONV-14: Test files are named for the behavior or context they cover and live in `tests/Feature/<Module>/` or `tests/Unit/<Module>/`; no test file is named after a sprint.
- CONV-15: Test descriptions are English sentences that state the expected behavior (for example `it('forbids a student from accepting a deliverable')`).

### Commits

- CONV-16: Commit messages follow the Conventional Commits form already used in the history: `type(scope): summary`, with `type` one of `feat`, `fix`, `refactor`, `test`, `docs`, `chore`, `perf`, `build`, and `scope` the module or area in lowercase (for example `feat(survey): add milestone survey templates`).
- CONV-17: Sprint or backlog labels (for example `B2 —`) are not part of the summary line; they may appear in the body.

### Entities not yet built

- CONV-18: The Sprint 12 entities use these names:

| Indonesian term | Identifier | Meaning |
|---|---|---|
| Kurikulum (versi) | `CurriculumVersion` | A dated version of a study program's curriculum. |
| Profil Lulusan | `GraduateProfile` | A profile a graduate is expected to fit. |
| Bahan Kajian | `StudyMaterial` | A body of knowledge covered by the curriculum. |
| Sub-CPMK | `SubCpmk` | A measurable part of a CPMK. |
| RPS | `Rps` | Semester learning plan of a course. |
| Pertemuan RPS | `RpsSession` | One weekly session of an RPS. |

## Glossary

| Term | Identifier | Definition |
|---|---|---|
| PBL | (n/a) | Project-Based Learning: students learn several courses through one team project per semester. |
| OBE | `Obe*` | Outcome-Based Education: curriculum design and assessment driven by measurable outcomes. |
| CPL | `Cpl` | Capaian Pembelajaran Lulusan: graduate learning outcome of a study program. |
| CPMK | `Cpmk` | Capaian Pembelajaran Mata Kuliah: course learning outcome; each maps to one or more CPL. |
| Sub-CPMK | `SubCpmk` | A measurable component of a CPMK. |
| RPS | `Rps` | Rencana Pembelajaran Semester: the semester learning plan of a course. |
| Kaprodi | `kaprodi` role | Ketua Program Studi: head of a study program. |
| Kajur | `kajur` role | Ketua Jurusan: head of a department. |
| Program coordinator | `program_coordinator` role | Lecturer who sets up and runs PBL blocks for a study program. |
| SIAKAD | `Siakad*` | Polinema's academic information system; source of student identity. |
| SKKM | `Skkm*` | The Polinema service whose login endpoint is used to check student credentials. |
| NIM | `nim` | Student identification number. |
| NIP | `nip` | Staff identification number. |
| Study program | `StudyProgram` | Program Studi (Prodi). |
| Department | `Department` | Jurusan. |
| Academic term | `AcademicTerm` | One semester of an academic year; `semester_type` is odd (Indonesian: ganjil) or even (genap). |
| Degree level | `study_programs.level` | `D3` (three-year diploma), `D4` (four-year applied bachelor), `S1` (bachelor); official codes, kept. |
| Block coordinator | `pbl_blocks.coordinator_id`, `block_lecturers.is_coordinator` | The lecturer responsible for one block. Distinct from the `program_coordinator` role. |
| Block | `PblBlock` | One PBL cycle for one study program in one term, bundling several courses. |
| Block course | `BlockCourse` | A course whose outcomes the block's projects serve. |
| Block lecturer | `BlockLecturer` | A lecturer assigned to a block. |
| Enrollment | `Enrollment` | A student's membership of a block. |
| Project | `Project` | The problem a team works on in a block; type internal or industry. |
| Proposal | `ProjectProposal` | A request to approve a project. |
| Team | `Team` | A group of students working on one project in one block. |
| Milestone | `Milestone` | A dated checkpoint of a block. |
| Milestone gate | `MilestoneGate` | The per-team decision that a team has passed a milestone. |
| Deliverable | `Deliverable` | A work product a team submits for a milestone; has versions. |
| Logbook | `Logbook` | A student's weekly individual activity record, with evidence. |
| Evidence | `LogbookEvidence` | Proof attached to a logbook entry: commit, file, URL or task reference. |
| Consultation | `Consultation` | A recorded meeting between a team and a lecturer. |
| Rubric | `Rubric` | The scoring criteria of one course in a block, mapped to CPMK. |
| Attainment | `CpmkAttainment`, `CplAttainment` | The computed degree to which an outcome was achieved. |
| Peer assessment | `PeerAssessment` | A student's rating of a teammate. |
| Self assessment | `SelfAssessment` | A student's rating of themself. |
| 360 assessment | (process term) | The mandatory set of peer assessments of every other team member plus the self assessment, per milestone. |
| Contribution factor | `Contribution` | The multiplier that turns a team score into an individual grade. |
| Defense | `Defense` | A team's presentation to a scoring panel. |
| Expo | `ExpoFeedback` | Public exhibition where visitors and partners give feedback. |
| Showcase | `ProjectShowcase` | The public gallery of curated projects. |
| Milestone survey | `MilestoneSurvey` | The opinion survey each student and lecturer fills after a milestone closes. |
| Obligation | (Survey module) | Something a participant must complete after a milestone before continuing: a survey or a 360 assessment. |
| Waiver | (Survey module) | A coordinator's recorded decision to release a person from an obligation. |
| Industry partner | `Partner` | An external organization or person supplying a project problem. |
| Active partner | (mode) | A partner with a login who acts directly. |
| Passive partner | (mode) | A partner without a login, whose input the coordinator enters on their behalf. |
| Lecturer activity | (report) | The record of review, feedback, grading and survey actions per lecturer per block. |

## Acceptance criteria

- A scan for Indonesian words in string literals under `app/`, `routes/` and `resources/js/` (excluding `lang/`) returns no user-facing string (CONV-3, CONV-4).
- `routes/web.php` and module route files contain no `{pblBlock}` parameter (CONV-9).
- `tests/` contains no file matching `Sprint*Test.php` (CONV-14).
- `semester_type` accepts only `odd` and `even`, and existing rows are migrated (CONV-7).
- No class, table or column introduced by PRD-10 uses an Indonesian word other than the acronyms in CONV-6 (CONV-18).
- A Pest architecture test asserts that classes under `app/Modules/` live in one of the module names in CONV-11.
- `grep -rn "'prodi'\|\$prodi" app tests` returns only the external field mapping inside `HttpSiakadClient` (CONV-5, CONV-6).
- A Pest architecture test or static check finds no status string literal compared against a model attribute outside enum classes (CONV-7a).
- `grep -rnE '\$(tm|att|bl|lb|bc|ev)\b' app` returns nothing (CONV-7b).
- The glossary is linked from `CLAUDE.md` and `docs/prd/README.md`.

## Technical approach

- String extraction happens with PRD-08; this PRD only sets the rule.
- Route parameter and test file renames happen as each module is extracted (PRD-05), so each file is touched once.
- `ganjil`/`genap` rename: one migration that alters the enum (PostgreSQL: add values, update rows, drop old values through a column swap; SQLite: column is text with a check, rebuilt by the schema builder) plus updates in `AcademicTerm`, `TermContext`, factories, seeders and Vue labels.
- A lint step (a Pest architecture test plus a small grep script in CI) enforces CONV-3, CONV-9 and CONV-14.

## Affected files

- `routes/web.php` (parameter names)
- `tests/Feature/Sprint*Test.php` (12 files, split and renamed by context)
- The migration that defines `semester_type`, `app/Models/AcademicTerm.php`, `app/Services/TermContext.php`
- `app/Services/Siakad/HttpSiakadClient.php` (mapping of external field names)
- `app/Contracts/SiakadClient.php`, `app/Http/Controllers/Auth/SiakadLoginController.php` (consumers of the `prodi` key)
- Services with abbreviated variables: `TeamService`, `GradingService`, `ContributionService`, `BlockCloneService`, `LogbookService`, `EvidenceVerifier` (verify by grep)
- New enum classes for each database enum (31 enum columns across 24 tables)
- `CLAUDE.md`, `docs/prd/README.md`

## Risks and mitigations

| Risk | Mitigation |
|---|---|
| Renaming `{pblBlock}` breaks Ziggy route calls in Vue. | Rename together with a grep of `route('...', { pblBlock` in `resources/js`; the route-list diff in PRD-05 catches leftovers. |
| Enum rename breaks existing data. | Data migration with a down path; covered by a migration test on PostgreSQL. |
| English identifiers for Indonesian academic concepts become ambiguous. | Glossary gives the Indonesian term for each identifier; acronyms are kept. |

## Dependencies

None. PRD-05, PRD-08 and PRD-10 depend on this.

## Decisions

Taken by the owner on 2026-12-31 (see `DECISIONS.md` for the full list).

- Domain acronyms and the role names `kaprodi` and `kajur` stay as identifiers.
- `semester_type` values become `odd` and `even`.
- Sprint 12 entities are named `GraduateProfile` and `StudyMaterial`.

## Open questions

1. (Decided: `Cpl`, `Cpmk`, `Rps`, `Kaprodi`, `Kajur`, `Siakad`, `Skkm` stay.)
2. (Decided: `StudyMaterial` and `GraduateProfile`.)
3. `CONV-7b` renames local variables only; should it also cover the few abbreviated method names, if any are found during extraction? (Assumed: yes.)
4. Should the `kaprodi` and `kajur` role names become `program_head` and `department_head`? (Assumed: no, they stay.)

## Out of scope

- Translating existing documentation in `docs/` that is already English.
- Formatting and static-analysis tool configuration.
