# Code convention audit, December 2026

Question: does the code follow an English-only convention for identifiers, comments, routes, schema and tests? Method: word-list grep over `app/`, `routes/`, `database/`, `tests/` and `resources/js` at commit `f7ef201`. A word list finds common Indonesian words, not every one; treat counts as lower bounds.

The rules that follow from this audit are in `docs/prd/PRD-00b-conventions-and-glossary.md`; string extraction is in `PRD-08-internationalization.md`.

## Result

Identifiers are already English. Class names, methods, variables, route names, route URIs, table and column names and test names contain no Indonesian words apart from the institutional terms listed below. One stored enum is Indonesian: `academic_terms.semester_type` has the values `ganjil` and `genap` (`database/migrations/2026_07_26_165018_create_academic_terms_table.php:18`); proposed `odd` and `even` with a data migration. The work is therefore mostly not a rename; it is moving user-facing text out of code into translation files, and fixing a few naming inconsistencies.

## Institutional terms kept as proper nouns

| Term | Where | Decision |
|---|---|---|
| `kaprodi`, `kajur` | Role names, 14 occurrences | Keep. Official position titles (head of study program, head of department); defined in the glossary |
| `Cpl`, `Cpmk` | Models, tables | Keep. Official OBE acronyms |
| `Siakad`, `Skkm` | Client classes, config | Keep. Names of external systems |
| `nim`, `nip` | Columns | Keep. Official identifier names |
| `nm_jenjang_prodi` | `HttpSiakadClient` | Keep. Field name of the external SKKM response, not ours to rename |

Owner decision still open: whether `Cpl` and `Cpmk` keep their acronyms or gain English aliases in the interface. The code keeps the acronyms either way.

## Indonesian text inside code

User-facing strings written inline, by file (matching lines):

| File | Lines | Kind |
|---|---|---|
| `database/seeders/DatabaseSeeder.php` | 38 | Seed content (acceptable; content is data) |
| `app/Services/TeamService.php` | 17 | Exception messages |
| `app/Http/Controllers/TeamController.php` | 7 | Flash messages |
| `app/Services/MilestoneService.php` | 5 | Exception messages |
| `app/Http/Controllers/ShowcaseCurationController.php` | 5 | Flash messages |
| `app/Services/TaskService.php` | 4 | Exception messages |
| `MilestoneController`, `DefenseController` | 3 each | Flash messages |
| `TeachingEvaluationController`, `TaskController`, `StudentImportController`, `ProjectFollowController`, `ObeReportController`, `SiakadLoginController`, `GoogleController` | 2 each | Flash and error messages |
| `BlockCloneController`, `HttpSiakadClient`, `LogbookVerified`, `LogbookReportExport`, `SiakadTestCommand`, `DefenseFactory`, users migration | 1 each | Messages, export headings, one column comment |
| `tests/Feature/Sprint2Test.php`, `Sprint3Test.php` | 7 each | Assertions on Indonesian messages |
| `Sprint5Test`, `Sprint7Test`, `Sprint10Test` | 2 each | Assertions on Indonesian messages |

Frontend: 32 of 76 files in `resources/js` contain Indonesian text; the rest are English. The split is by page, not by rule (see the frontend audit).

Comments: one Indonesian word in a comment, `routes/web.php:161` (`// Defense (Sidang)`).

Consequences:

- Messages in other controllers and services are English, so one user sees both languages in one session.
- Tests assert on literal message text. Once messages go through translation keys, tests should assert on keys or on behavior, not on Indonesian sentences.

## Findings from the full-vocabulary recheck

A second pass dumped every table, column, enum value, route segment, route name, PHP identifier and JavaScript identifier and read the word lists, instead of searching for known Indonesian words.

| Finding | Location | Proposed |
|---|---|---|
| Indonesian array key in an internal contract | `app/Contracts/SiakadClient.php:9` documents `['nim', 'name', 'prodi']`; set in `app/Services/Siakad/HttpSiakadClient.php:39` | `study_program` |
| Indonesian variable name | `$prodi` in `tests/Feature/Sprint5Test.php:38,43` | `$studyProgram` |
| Indonesian enum values | `academic_terms.semester_type`: `ganjil`, `genap`; also in `AcademicTermFactory.php:19`, seeder, tests | `odd`, `even` |
| Cryptic abbreviations in `app/` | `$tm` 22 uses, `$att` 10, `$bl` 8, `$lb` 7, `$bc` 6, `$ev` 2 | Whole words (`$teamMember`, `$attainment`, `$block`, `$logbook`, `$blockCourse`, `$evidence`) |
| Status values as bare strings | 31 enum columns in 24 tables, no PHP enum classes; `'setup'` used for a team status that does not exist (`User.php:87`) | Backed PHP enums cast on models |
| Encrypted column named after its storage | `repositories.token_encrypted` | `token` with an `encrypted` cast |

Checked and clean: every table and column name in the migrations, every route URI segment and route name, class and file names, and JavaScript identifiers. Indonesian words that the JavaScript scan matched (`skor`, `tenggat`, `wajib`, `penolakan` and others) are template text, not identifiers.

Official codes that stay: `study_programs.level` values `D3`, `D4`, `S1`.

## Naming inconsistencies

| Item | Finding | Proposed |
|---|---|---|
| Route parameter for blocks | `{block}` in some routes, `{pblBlock}` in others | `{block}` everywhere |
| Test files | `Sprint0AuthTest` to `Sprint10Test`, named after delivery order | One folder per context, named after behavior (for example `tests/Feature/Teams/TeamFormationTest.php`) |
| Seeder sections | Organized by sprint | Organized by module (see `PRD-12-demo-seed-data.md`) |
| Sprint 12 names in `CLAUDE.md` | `ProfilLulusan`, `BahanKajian` | `GraduateProfile`, `StudyMaterial` (see `PRD-10-curriculum-obe.md`) |
| Team status in `User::activeTeam()` | Uses `setup`, not a value of the enum | Use the enum; introduce PHP enums for statuses so values cannot drift |
| Product name | "PBL Polinema" in the app, "PBL Showcase" on the public site | One name |

## Not covered

- Git history and commit messages were sampled, not audited; recent commits follow `type(scope): summary` in English.
- Documentation under `docs/` is English.
