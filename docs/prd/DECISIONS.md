# Decision log

Decisions taken by the product owner in the review session of 2026-12-31. Each is reflected in the PRD named in the last column. A later decision that changes one of these is added below with its date; entries are not rewritten.

## Scope and sequencing

| # | Decision | PRD |
|---|---|---|
| D1 | The application is not in production; it holds only development and demo data. No incident response is needed. The forced password reset and legacy-account migration are dropped. | 01, 03 |
| D2 | Capacity is small. Only phases 0 and 1 are committed: PRD-00b, 01, 02, 03, 04, and PRD-12 for existing features. Everything else stays draft and is re-decided after phase 1. | README |
| D3 | The modular monolith is still wanted, but extraction of existing code waits until PRD-11 and PRD-13 are designed. New modules (Survey, Curriculum additions) are written in module form first. | 05 |

## Roles and authorization

| # | Decision | PRD |
|---|---|---|
| D4 | "Coordinator" is one concept with two scopes: the `program_coordinator` role for all blocks of a study program, and the lecturer flagged as coordinator of one block for that block. | 00, 02 |
| D5 | Kaprodi, kajur and program coordinator each hold exactly one study program or department: `users.study_program_id`, `users.department_id`. Lecturers get scope only through `BlockLecturer`. | 02 |
| D6 | Any lecturer of the block verifies logbooks, decides gates and accepts, rejects or requests revision of deliverables. Only the lecturer of a rubric's course in that block grades with it. Deliverables get no course column. | 00, 02 |
| D7 | Kaprodi is read-only on team work but approves projects, creates and configures blocks and finalizes OBE reports. Kajur only reads, across the department. | 00, 02 |
| D8 | Admin manages the platform (accounts, settings, audit log, reference data, imports) and reads everything, but takes no academic decision. No global bypass. | 02 |
| D17 | A student sees: own team in full; teammates' name, avatar and NIM, no phone or email; other teams' names and project titles only; the approved project list. | 02, 03 |
| D18 | No panel chair. Panelists score; a coordinator sets the verdict. Students see the verdict and their total after release, never panelist names or per-panelist scores. | 00, 02 |
| D19 | Once a team is active, only a block lecturer or coordinator changes its membership, with a logged reason. | 02 |

## Accounts

| # | Decision | PRD |
|---|---|---|
| D9 | Students log in only through SIAKAD, staff only through Google. Email and password login exists only for invited industry partners and one break-glass admin. | 03 |
| D12 | An admin pre-creates staff users (email, role, program or department). Google sign-in only links to such a row; unknown accounts are refused. No auto-creation, approval queue or allow-list table. | 03 |
| D13 | The break-glass admin is created, and its password reset, only by artisan command. | 03 |
| D20 | Showcase claps stay anonymous and throttled per IP. Comments require login and stay moderated. | 02, 03 |

## Process and grading

| # | Decision | PRD |
|---|---|---|
| D14 | The contribution formula stays: factor = 0.5 peer + 0.2 self + 0.3 activity; activity = logbook hours + 2 x verified commits + 3 x tasks done; clamped to 0.5 to 1.5. The numbers move to configuration, not to block settings. | 00 |
| D15 | Missing 360 ratings (rater waived or gone) are excluded from averages, never zero. A student with no peer rating gets the team mean for the peer part. | 13 |
| D16 | Expo ratings and partner scores are feedback only and never change a grade. The related weight settings are removed. | 00, 11 |
| D22 | Teaching evaluation stays separate, optional and outside the gate. | 13 |
| D23 | `projects.mentor_id` is unused legacy and is dropped. Free-text mentor fields on proposals mean the industry contact and migrate into the partner record. | 11 |

## Surveys and the progress gate

| # | Decision | PRD |
|---|---|---|
| D10 | The gate is hard for lecturers too: a lecturer with a pending milestone survey cannot verify, review, decide gates or grade in that block until it is filled or waived. Per person. | 13 |
| D21 | Survey answers are stored with the user for completion tracking but never shown with identity to any role, admin included. Aggregates only, suppressed under five responses. The 360 matrix is visible to block lecturers; students see only their own aggregate. | 13 |
| D26 | Team-level rule: a team cannot submit a deliverable, submit a new version or respond to a revision request while any active member has a pending survey or 360. All other student writes stay blocked per person only. | 13 |
| D27 | For D26, any `pending` obligation for any closed milestone of the block counts; `waived`, `cancelled` and departed members do not. | 13 |
| D28 | A blocked team sees the names of pending members and which form is missing, never answers. Those members and the team leader are notified. | 13 |
| D29 | Due dates do not move. Each refused submission is recorded with time and pending members' names, visible to block lecturers. A coordinator waiver unblocks the team at once. | 13 |
| D30 | A lecturer's pending survey never blocks a team's submission. | 13 |
| D31 | After the last milestone the rule is per person: a student sees their own final grade once their own obligations are done, whatever teammates have done. | 13 |
| D32 | A blocked team can still save a deliverable draft and attach files; only submit is refused. | 13 |

## Conventions and tooling

| # | Decision | PRD |
|---|---|---|
| D24 | `semester_type` values become `odd` and `even`. `Cpl`, `Cpmk`, `Rps`, `kaprodi`, `kajur`, `Siakad`, `Skkm` stay as identifiers. Sprint 12 names are `GraduateProfile` and `StudyMaterial`. | 00b |
| D25 | SQLite stays the default test database. A GitHub Actions workflow runs the suite on SQLite and PostgreSQL; a PostgreSQL run is required before merging changes to migrations or raw queries. | 01 |

## Logbook, navigation and reminders

Added 2026-12-31, after the review session.

| # | Decision | PRD |
|---|---|---|
| D34 | Students record activities per day; the system groups them into weeks; each week is submitted once for review. | 14 |
| D35 | Recording late is allowed and flagged. | 14 |
| D36 | Lecturers of a block are equals: each may review and comment on a weekly logbook, and all reviews are kept. | 14 |
| D37 | A rejected logbook is revised and resubmitted; rejection is no longer final. | 14 |
| D38 | A student may mark a day as without PBL activity (full day of classes, sick and similar). | 14 |
| D39 | The menu is ordered by frequency of use. | 07 |
| D40 | The dashboard shows shortcuts to what the user still has to complete. | 07 |
| D41 | The platform has a reminder feature. | 15 |

Author's readings that the owner has not confirmed, each listed as an open question in its PRD: a week is verified with one approval and no open revision request; every working day must be accounted for before a week is submitted; the menu order is fixed per role and not adaptive per user; reminders use in-application and email channels with the default timings of PRD-15.

## Still open

Deferred with their PRDs (re-decided after phase 1): charts for analytics, drag and drop on the task board, density toggle, page folder mapping, `Components/ui` folder case (PRD-06, PRD-09); the eight terms flagged for review in the PRD-08 term table; originality service, repository access model, team size defaults (PRD-11); default survey question sets, mandatory 360 comments, partner survey (PRD-13); penalty for late or missing logbook weeks, late thresholds, the verified rule (PRD-14); reminder hours, chat channel, campus mail service (PRD-15).
