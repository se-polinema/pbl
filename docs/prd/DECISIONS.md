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
| D41 | The platform has a reminder feature, delivered in the web application as notifications. | 15 |
| D42 | Reminders use no email, chat or browser push. Users who do not open the application are handled by escalation to the staff queue and by manual reminders. | 15 |
| D43 | Every lecturer of the block is expected to review every submitted weekly logbook. A missing review never blocks the student; it is recorded as evidence that the lecturer did not check that week. | 14, 11 |
| D44 | Logbook hours count in the contribution factor from submission. Only a week with an open revision request is held back until resubmission. | 14, 00 |
| D45 | A lecturer who adds no review (comment or decision) within 7 days of submission has missed that week; a later review is possible and shown as late. | 14, 11 |
| D46 | Every working day (Monday to Friday) needs an activity or a no-activity mark before a week can be submitted. | 14 |
| D47 | Late entries and weeks never submitted are shown to lecturers and not penalized in the formula. | 14 |
| D48 | The menu order is fixed per role, not adaptive per user. | 07 |
| D49 | Teammates see each other's weekly logbook status only, not content. | 14, 02 |
| D50 | Logbook defaults: late after 2 days; week due at the end of the following Monday; at most 12 hours per day; weekends optional. A coordinator may change them per block. | 14 |
| D51 | No proof for `sick` or `leave`. | 14 |
| D52 | Reminder defaults: student logbook reminder 19:00; staff grouped notification 07:00; nothing created 21:00 to 06:00; escalation after 3 unanswered reminders, by listing only. | 15 |
| D53 | Any block lecturer may request revision on a week until the block reaches `grading`, also after others approved it. | 14 |
| D54 | The no-activity reasons are `full_class_day`, `sick`, `leave`, `other`; closed for now, reviewed after pilot. | 14 |
| D55 | The student's Logbook menu item opens the current week with today expanded. | 07 |
| D56 | The lecturer's review queue is grouped by block, then team, with a filter by type. | 07 |
| D57 | Kajur receives no reminders. A channel outside the application is considered only after pilot use. | 15 |

D54 to D57 were taken on the author's recommendation at the owner's instruction. D42 to D53 settle what were the author's unconfirmed readings in the first versions of PRD-07, PRD-14 and PRD-15; D43 and D44 replace the earlier assumption that one approval verifies a week and that only verified hours count.

## Keys, classes and oversight

Added 2026-12-31.

| # | Decision | PRD |
|---|---|---|
| D58 | Primary keys of users and domain tables are UUIDv7. ULID was rejected: it has no native PostgreSQL type. | 05 |
| D59 | A grade belongs to each deliverable. | 02 |
| D60 | A class is a record per study program and term; an enrollment refers to one. | 16 |
| D61 | A team belongs to exactly one class. | 16 |
| D62 | Logbook text is read only by its author and the block's lecturers. Program coordinator, kaprodi, kajur and admin see statistics only. | 16 |
| D63 | Program coordinator, kaprodi and kajur get an overview grouped by class, down to team statistics with names; no logbook text, 360 answers or individual scores. | 16 |
| D64 | The program coordinator keeps management actions only; deliverable and logbook review stay with block lecturers. | 16 |
| D65 | The defense verdict is set by the block coordinator lecturer. | 16 |
| D66 | Program coordinator and heads export final grades only after the block is completed. | 16 |
| D67 | Below 1024px a bottom bar and a bottom sheet replace the drawer opened from the top bar. | 07 |

D62, D64 and D65 narrow D4, D8 and D18.

## Lecturers per class

Added 2027-01-01.

| # | Decision | PRD |
|---|---|---|
| D68 | A lecturer's course assignment in a block may be limited to chosen classes. With none chosen it covers every class of the block. | 16 |

D68 narrows D6 and D62: "lecturers of the block" means the lecturers whose assignment covers the team's class.

## Hierarchy and coordinator work

Added 2027-01-01.

| # | Decision | PRD |
|---|---|---|
| D69 | The application follows department, study program, level (Tingkat), class and team, and the overview groups its figures that way. A class stores its level (1 to 4), taken from its name and correctable by the program coordinator. | 16 |
| D70 | Creating, configuring, cloning and enrolling blocks, assigning classes and approving or rejecting project proposals belong to the coordinator (and, for their block, the coordinator lecturer). Kaprodi no longer does any of them. | 02, 16 |
| D71 | The coordinator works from one Approvals list of what needs a decision. | 16, 07 |
| D72 | Kaprodi and kajur need to see, first, who is behind, then lecturer activity and attainment (CPL, CPMK). | 16 |

D70 narrows D7: kaprodi keeps reading, analytics, reports, finalizing OBE reports, showcase curation and defense panel seats.

## Acting on decisions

Added 2027-01-01.

| # | Decision | PRD |
|---|---|---|
| D73 | The proposer of a proposal with a revision requested, and no one else, edits it and submits it again, under the rules for proposing. What was asked for stays in the proposal's history for the reviewer and the proposer. The proposer is notified of every decision. | 16, 02 |
| D74 | Whoever coordinates the block may also add a student to an active team, with a reason that is logged. The class, one team per student per block and size rules still apply; completed teams and blocks stay closed. Block lecturers, admin and students add only as before. | 16, 02 |

## Roster management

Added 2027-01-01.

| # | Decision | PRD |
|---|---|---|
| D75 | New classes come both from rolling a class up a level and from an uploaded list, always reviewed before saving. | 17 |
| D76 | Every block forms new teams; the application keeps and shows who worked together before. | 17 |
| D77 | Academic leave is a status per term, set by the program coordinator. | 17 |
| D78 | A student who goes on leave during a block leaves the team; their work stays. | 17 |
| D79 | A student is on one class list per term. The list, not the block enrollment, is what is rolled up. | 17 |
| D80 | Class lists and student status are changed by the program coordinator only, not by admin or heads. | 17 |

D80 narrows CLS-5 for lists and status: admin still manages the classes themselves, and enrolls and imports into blocks.

## Academic terms

Added 2027-01-01.

| # | Decision | PRD |
|---|---|---|
| D81 | The admin creates and edits academic terms; a term is shared by all study programs. Its name follows the semester and academic year, there is one term per semester and year, and dates of two terms do not overlap. A term is deleted only while nothing refers to it, and its start date is fixed once it has logbooks. | 10 |
| D82 | Exactly one term is active. The admin activates it by hand after seeing what is unfinished in the current one, and may go on anyway; the choice is logged. | 10 |
| D83 | A term that is not active can be closed, and reopened with a reason; both are logged. Nothing of a closed term's blocks changes. Reading and exporting stay. | 10, 02 |
| D84 | Rolling classes up and cloning blocks out of a closed term stay possible, including recording who graduated; nothing is copied or rolled into a closed term. | 10, 17 |

To confirm: publishing and featuring on the public showcase, and moderating its comments, were left possible for projects of a closed term, as they go on after the semester.

## Daily logbook as built

Added 2027-01-01 while implementing PRD-14. Choices the PRD left open; each can be changed.

| # | Decision | PRD |
|---|---|---|
| D85 | A week verified before the change stays verified although one lecturer approved it. The mark that says so is cleared when the student resubmits. | 14 |
| D86 | The old logbook columns stay, nullable and unread, until the converted data has been checked on a real installation. Rows merged into one week are soft-deleted with their old values. The old rows had no activity date, so it is the day the row was made when that falls in its week, else that Friday; converted entries are not flagged late and nobody is recorded as having missed an old week. | 14 |
| D87 | Evidence is no longer required to submit a week. | 14 |
| D88 | A revision request holds the week in `needs_revision` until the student resubmits. It stays open until its author approves or closes it, and while one is open the week cannot be verified. A coordinator closes only a request the student has answered and its author has left for the threshold, with a reason. | 14 |
| D89 | Once a block is in grading, writing needs a reopened week, also for a week in `needs_revision`. | 14 |
| D90 | Only the lecturers assigned to the team's class are expected to review (D68). A change of assignment does not re-derive the status of weeks until something else happens to them. | 14 |
| D91 | The Review queue lists weeks in `submitted` that the lecturer has not reviewed at their current version. A week another lecturer sent back is not listed until it is resubmitted, so a lecturer who had not read it by then can be recorded as having missed it. | 14 |
| D92 | Coordinators see status, coverage, reviewer names and dates; no activity text, marks or review comments (D62). | 14, 16 |
| D93 | Week 1 of a block is the Monday-to-Sunday week holding the term's start date, and the block has as many weeks as its schedule template. A commit used as evidence must fall in the week it is attached to. | 14 |

## Still open

Deferred with their PRDs (re-decided after phase 1): charts for analytics, drag and drop on the task board, density toggle, page folder mapping, `Components/ui` folder case (PRD-06, PRD-09); the eight terms flagged for review in the PRD-08 term table; originality service, repository access model, team size defaults (PRD-11); default survey question sets, mandatory 360 comments, partner survey (PRD-13); nothing is open in PRD-14 and PRD-15; PRD-07 keeps the mobile bottom bar, the dashboard for users with several roles, the project list scope for students and the kajur dashboard.
