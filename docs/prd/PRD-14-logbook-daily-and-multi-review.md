# PRD-14: Daily logbook with weekly review by several lecturers

Status: Implemented on branch `feat/uuid-classes-oversight` (2027-01-01), except LOG-36 (progress gate, PRD-13), the lecturer activity report of LOG-35 (its data is recorded) and the reminders (PRD-15). It was built in the current structure, without the modules of PRD-05. Newer decisions win over this text: D62/D64, D68, PRD-17 and the closed terms; see D85 to D93.
Date: 2026-12-31
Depends on: PRD-00-pbl-process.md, PRD-02-authorization.md, PRD-05-modular-monolith.md
Related: PRD-07-navigation-and-shell.md, PRD-09-page-migration.md, PRD-11-feature-completion.md, PRD-12-demo-seed-data.md, PRD-13-milestone-surveys-and-360.md, PRD-15-reminders.md, docs/audit/2026-12-architecture.md

## Problem

The logbook is the main evidence of individual work (PRD-00), and the current implementation cannot support how it is used.

- One `logbooks` row holds a `week` number from 1 to 16 that the student types, one `activity` text and one total `hours` value (`database/migrations/2026_07_26_225259_create_logbooks_table.php`, `LogbookController.php:36-41`). Nothing ties the week to a calendar date, and nothing prevents two rows for the same student and week.
- Any week can be filled at any time. A student who forgot three weeks can write them all on the last day, and the record looks the same as one kept on time.
- Nothing reminds a student that a week is empty.
- A day on which the student could not work on the project (a full day of classes, illness) cannot be told apart from a day the student forgot to record.
- One reviewer only: the row has a single `status` and a single `verified_by_id` (`LogbookService.php:72-87`). A block has several course lecturers, all of them are expected to read each week, and nothing records which of them did.
- `LogbookService::reject` (`LogbookService.php:89-98`) does not check the current status, so a verified logbook can be rejected afterwards, and a rejected logbook is final: the student cannot correct and resubmit it, because `submit` accepts only `draft`.
- `ContributionService.php:25-29` counts hours only from logbooks with status `verified`, so what "verified" means changes grades.

## Goals

- Students record activities per day and submit them per week.
- A forgotten day is a visible gap that the student closes, either with an activity or with an explicit "no PBL activity" mark.
- Late recording is possible and visible.
- Every lecturer of the block reviews each week as an equal; all reviews are kept, and a review that was not given is visible too.
- A student never loses hours or progress because a lecturer did not review.
- A request for revision leads to a corrected resubmission, not a dead end.

## Non-goals

- Changing the contribution formula (decision D14).
- Time tracking with timers, or automatic activity capture from git.
- Attendance recording for regular classes.
- Delivery, timing and preferences of reminders (PRD-15).

## Users and roles affected

| Role | Effect |
|---|---|
| Student | Records daily activities or marks a day as without PBL activity; submits each week; revises on request |
| Lecturer of the block | Reviews weekly logbooks with comments and an optional decision; sees other lecturers' reviews |
| Coordinator | Marks weeks or days without scheduled activity; reopens closed weeks; closes stale revision requests |
| Kaprodi, kajur, admin | Read only |

## Requirements

### Structure

- LOG-1: A weekly logbook exists at most once per student, team and block week, enforced by a unique constraint.
- LOG-2: The week is derived from the block calendar (block start date and week index, weeks running Monday to Sunday); the student never types a week number.
- LOG-3: A weekly logbook contains activity entries, each with a date, a description, hours, an optional task reference and optional evidence.
- LOG-4: A day may hold several activity entries; the sum of hours for one day cannot exceed a configured cap (default 12), and the weekly total is displayed.
- LOG-5: Evidence (types `git_commit`, `file`, `url`, `task_ref`) attaches to an activity entry.
- LOG-6: An activity date must lie inside the block's dates and must not be in the future.
- LOG-7: The milestone of a weekly logbook is derived from the week's dates and is not chosen by the student.

### Days without PBL activity

- LOG-8: A student can mark a day as "no PBL activity" with a reason from `full_class_day`, `sick`, `leave`, `other`; a note is required for `other` and optional for the rest.
- LOG-9: A day mark carries zero hours and no evidence.
- LOG-10: A day is accounted for when it has at least one activity entry or a day mark; it cannot have both, and adding an activity to a marked day removes the mark.
- LOG-11: A week can be submitted only when every working day (Monday to Friday, excluding days the coordinator marked as without scheduled activity) is accounted for.
- LOG-12: A marked day is never reported as missing and does not reduce logged hours by itself.
- LOG-13: Lecturers see, per student, the number of marked days by reason beside the logged hours for the week and for the block.
- LOG-14: No proof upload is required or offered for `sick` or `leave`.

### Lateness

- LOG-15: An activity entry or day mark recorded more than a configured number of days after its date (default 2) is flagged late and stores the number of days overdue.
- LOG-16: A week submitted after its due time (default: end of the Monday following the week) is flagged late.
- LOG-17: Past days and weeks remain open for recording until the block reaches status `grading`; after that only a coordinator can reopen a week, with a recorded reason.
- LOG-18: Late entries count as normal hours; the lecturer view and the contribution view show on-time hours, late hours and the number of weeks never submitted for each student.
- LOG-19: A coordinator can mark whole weeks or single days of the block as without scheduled activity (holidays, examination weeks); such days need no accounting and such weeks need no logbook.
- LOG-20: The student dashboard and the team hub show a strip of all block weeks, each as `empty`, `in progress`, `submitted`, `needs revision` or `verified`, with a late mark.
- LOG-21: Team members see each other's weekly status (empty, submitted, needs revision, verified, late) and never the content of another member's entries; the team leader has no wider access.

### Review by several lecturers

- LOG-22: Every lecturer of the block is expected to review each submitted weekly logbook, and each week shows its review coverage (for example "2 of 3 lecturers reviewed") to the student, the lecturers and the coordinator. "Lecturer of the block" means one whose assignment covers the team's class (D68, PRD-16 CLS-6); only those lecturers are expected to review, and the coverage counts only them.
- LOG-23: A review consists of the reviewer, a comment, an optional decision (`approve` or `request_revision`), optional remarks on single activity entries, the version reviewed and a timestamp.
- LOG-24: A review without a decision (comment only) is allowed.
- LOG-25: All reviews are kept and shown, with reviewer names, to the student and to the lecturers and coordinators of the block.
- LOG-26: A reviewer can edit their own review until the student resubmits or another review is added; nobody can edit or delete another person's review.
- LOG-27: The status of a weekly logbook is derived: `draft` when not submitted; `submitted` when submitted with no open revision request and not yet approved by all; `needs_revision` when at least one revision request is open; `verified` when every lecturer of the block has approved the current version and no revision request is open. `verified` marks a complete review and is not a condition for anything.
- LOG-27a: A missing review or approval never blocks the student: not the submission of later weeks, not deliverables, not grades.
- LOG-27b: For each lecturer of the block and each submitted week the system records one of `reviewed_on_time` (a review within 7 days of submission), `reviewed_late`, or `missed` (no review once 7 days have passed; it becomes `reviewed_late` if a review follows). A comment-only review counts as reviewed. After a resubmission the 7 days restart only for lecturers with an open revision request on that week.
- LOG-27c: A lecturer can add a revision request at any time until the block reaches status `grading`, including on a week that others approved or that is already `verified`.
- LOG-28: A revision request is closed by the lecturer who opened it, after a resubmission; a coordinator can close one that has had no response from its author for a configured time (default 7 days), with a recorded reason.
- LOG-29: A user can never review their own logbook, and a student can never add a review.

### Revise and resubmit

- LOG-30: When a revision is requested, the week unlocks for the student, who can edit activities, day marks and evidence.
- LOG-31: Resubmission increases the version number, stores a snapshot of the previous content, and keeps earlier versions and their reviews readable.
- LOG-32: Approvals given to an earlier version do not count for the current version.
- LOG-33: The student is notified of every review; lecturers who reviewed an earlier version are notified of a resubmission.

### Effects on other features

- LOG-34: Logbook hours in the contribution factor are the sum of activity hours in weekly logbooks in status `submitted` or `verified`; weeks in `draft` or `needs_revision` contribute nothing until they are submitted or resubmitted. Verified commits are verified `git_commit` evidence on activities of the same weeks. Formula and weights are unchanged, and lateness carries no penalty (LOG-18).
- LOG-35: Each review is one lecturer activity event (PRD-11). The lecturer activity report shows, per lecturer and block, the number of weeks reviewed on time, reviewed late and missed (LOG-27b) and the median time from submission to that lecturer's review; a lecturer sees their own row, coordinators and heads see all.
- LOG-36: Under the progress gate (PRD-13), a student's pending obligation blocks adding or editing activities and day marks, submitting and resubmitting; a lecturer's pending obligation blocks adding a review and closing a revision request.
- LOG-37: Existing logbook rows are migrated without loss: each becomes a weekly logbook with one activity entry; a verifier becomes an approving review; a rejection becomes an open revision request with the reason as comment; duplicate rows for one student and week are merged into one week.

## Acceptance criteria

- Creating two weekly logbooks for the same student, team and week fails at the database level (LOG-1).
- A student adds three activities on one day totalling 13 hours and the third is refused; an activity dated tomorrow or before the block start is refused (LOG-4, LOG-6).
- A week with Wednesday unaccounted cannot be submitted; after marking Wednesday `sick` it can; adding an activity on Wednesday removes the mark (LOG-8 to LOG-11).
- A day marked `other` without a note is refused (LOG-8).
- An activity recorded five days after its date shows a late flag with three days overdue at the default threshold; a week submitted on the following Wednesday is flagged late (LOG-15, LOG-16).
- After the block moves to `grading`, a student cannot add an activity; after a coordinator reopens the week with a reason, the student can (LOG-17).
- A week the coordinator marked as without scheduled activity is not counted as missing and raises no reminder (LOG-19).
- In a block with three lecturers, two add a review to the same week (one approving, one comment only): both are visible to the student with names, coverage reads "2 of 3", and the week stays `submitted`; after all three approve it is `verified` (LOG-22 to LOG-27).
- With approvals and one open revision request the week is `needs_revision`; after resubmission earlier approvals no longer count (LOG-27, LOG-28, LOG-32).
- A student whose weeks were never reviewed can still submit later weeks and deliverables and receive grades (LOG-27a).
- Eight days after submission with no review from lecturer B, B's record for that week is `missed` and nothing changes for the student; when B reviews on day nine it becomes `reviewed_late` (LOG-27b).
- A lecturer adds a revision request to a `verified` week before the block reaches `grading`, and the week becomes `needs_revision`; the same attempt after `grading` is refused (LOG-27c).
- A lecturer cannot edit or delete another lecturer's review; a lecturer of another block cannot add a review; a student cannot add a review (LOG-26, LOG-29; PRD-02).
- A resubmitted week shows version 2, and version 1 with its reviews remains readable (LOG-31).
- `ContributionService` counts the hours of a submitted week with no review and of a verified week, and not those of a draft week or a week with an open revision request; after resubmission the hours count again (LOG-34).
- The lecturer activity report shows on-time, late and missed counts and the median response time per lecturer; a lecturer sees only their own row (LOG-35).
- A student with a pending survey cannot add an activity; a lecturer with a pending survey cannot add a review (LOG-36).
- Running the migration on the demo seed of PRD-12 keeps total hours per student equal before and after, and converts every verified and rejected row into a review (LOG-37).
- The week strip shows every status and the late mark on the demo seed (LOG-20), and a team member, the leader included, sees other members' week statuses and gets 403 on their entry content (LOG-21).
- Lecturer view shows marked-day counts by reason for a student (LOG-13) and on-time versus late hours (LOG-18).
- No proof field appears for `sick` (LOG-14); a marked day is absent from the missing-days list (LOG-12); the milestone of a week matches its dates (LOG-2, LOG-7); evidence is listed under its activity (LOG-3, LOG-5); a comment-only review is saved (LOG-24); a student and a reviewing lecturer receive the notifications of LOG-33; a student can edit a week in `needs_revision` (LOG-30).

## Technical approach

Data model:

| Table | Change |
|---|---|
| `logbooks` (existing; becomes the weekly logbook) | Add `week_start` (date), `version`, `is_late`, `late_days`, `reopened_at`, `reopened_by_id`, `reopen_reason`; unique (`team_id`, `user_id`, `week_start`). `milestone_id` stays and is set from the week. `status` stays as a cached column written only by the service from the derivation rule. Drop `week`, `activity`, `hours`, `verified_by_id`, `verified_at`, `rejection_reason` after data migration. |
| `logbook_activities` (new) | `logbook_id`, `activity_date`, `description`, `hours`, `task_id` nullable, `is_late`, `late_days`, timestamps |
| `logbook_day_marks` (new) | `logbook_id`, `mark_date`, `reason`, `note` nullable, `is_late`, `late_days`; unique (`logbook_id`, `mark_date`) |
| `logbook_evidences` (existing) | Add `logbook_activity_id`; `logbook_id` is kept until the data migration is verified, then dropped |
| `logbook_reviews` (new) | `logbook_id`, `reviewer_id`, `version`, `decision` nullable, `comment`, `resolved_at`, `resolved_by_id`, `resolve_reason` nullable |
| `logbook_review_remarks` (new) | `logbook_review_id`, `logbook_activity_id`, `remark` |
| `logbook_review_expectations` (new) | `logbook_id`, `lecturer_id`, `due_at`, `state` (`pending`, `reviewed_on_time`, `reviewed_late`, `missed`); one row per block lecturer, created on submission, updated by reviews and by a daily job |
| `logbook_submissions` (new) | `logbook_id`, `version`, `submitted_at`, `is_late`, `snapshot` (JSON of activities, marks and evidence at submission) |
| `block_calendar_exceptions` (new) | `pbl_block_id`, `date_from`, `date_to`, `label`, `created_by_id` |

Enums (PRD-00b CONV-7a): `LogbookStatus` (`draft`, `submitted`, `needs_revision`, `verified`), `ReviewDecision` (`approve`, `request_revision`), `NoActivityReason` (`full_class_day`, `sick`, `leave`, `other`), `ReviewState` (`pending`, `reviewed_on_time`, `reviewed_late`, `missed`).

Services: `LogbookService` gains `addActivity`, `updateActivity`, `removeActivity`, `markDay`, `unmarkDay`, `submitWeek`, `resubmitWeek`, `addReview`, `updateReview`, `resolveRevision`, `reopenWeek`; `verify` and `reject` are removed. One method, `deriveStatus(Logbook)`, holds the rule of LOG-27 and is the only writer of `status`. A `BlockCalendar` value object answers "which week is this date in", "is this a working day" and "is this week required". Thresholds (late days, daily cap, due day, stale-revision days) are block settings with platform defaults.

Events: `LogbookSubmitted`, `LogbookReviewed`, `LogbookRevisionResolved` replace `LogbookVerified` (PRD-05 MOD-13b). Evidence verification stays a queued job (PRD-04).

Read contract: `Logbook\Contracts\LogbookStats` (PRD-05 MOD-18) returns counted hours (LOG-34), late hours, weeks submitted, weeks missing and marked days by reason. A second contract, `Logbook\Contracts\ReviewCoverage`, returns per lecturer the on-time, late and missed counts for Reporting.

Outstanding items (unaccounted days, unsubmitted weeks, weeks needing revision, weeks awaiting review) are exposed through `Platform\Contracts\OutstandingItemsProvider` (PRD-15) for the dashboard and reminders.

Interface (PRD-09 step 5): week strip; day-grouped activity list with a quick-add row and a one-click "no PBL activity" control per day; review thread per week with reviewer names and version markers; late badges through `StatusBadge`.

## Affected files

- `app/Services/LogbookService.php`, `app/Services/EvidenceVerifier.php`, `app/Services/ContributionService.php`
- `app/Http/Controllers/LogbookController.php`, `routes/web.php` (logbook routes)
- `app/Models/Logbook.php`, `LogbookEvidence.php`; new `LogbookActivity`, `LogbookDayMark`, `LogbookReview`, `LogbookReviewRemark`, `LogbookSubmission`, `BlockCalendarException`
- New migrations for the tables above and a data migration
- `app/Notifications/LogbookVerified.php` (replaced)
- `resources/js/Pages/Logbook.vue` (rebuilt in PRD-09)
- `app/Exports/` logbook export
- Tests: new `tests/Feature/Logbook/` suite; logbook cases in `Sprint3Test.php` and others are rewritten

## Risks and mitigations

| Risk | Mitigation |
|---|---|
| Daily recording is more work and students resent it | One activity line and a one-click day mark are the minimum; quick-add from the dashboard; recording from a task ("log time on this task") |
| Students mark every day as without activity | Counts by reason are shown to lecturers (LOG-13) marked days add no hours, so the activity part of the factor stays low |
| Lecturers do not review, since nothing depends on it | Each lecturer's missed weeks are recorded and reported (LOG-27b, LOG-35); reminder at 3 days and listing in the coordinator's queue (PRD-15) |
| Students inflate hours because no approval is needed | Any lecturer can request revision until grading, which holds the week's hours back (LOG-27c, LOG-34); evidence per activity; peer scores weigh 0.5 in the factor against 0.3 for activity |
| Review load: every lecturer times every student times every week | Comment-only review counts; review queue allows reviewing a team's week on one screen; missed reviews are evidence, not a blocker |
| Two lecturers disagree (one approves, one requests revision) | Rule is explicit: an open revision request wins (LOG-27); the coordinator can close a stale request (LOG-28) |
| The accounting rule blocks submission near a deadline | Day marks can be added late; late is flagged, not refused (LOG-15) |
| Data migration loses or duplicates hours | Totals per student compared before and after in a test (LOG-37); old columns dropped in a later migration only after verification |
| Snapshots grow the database | Snapshot only on submission; JSON without file contents |

## Dependencies

- PRD-02 for `LogbookPolicy` (matrix rows updated for activities, reviews and reopening).
- PRD-05 for the Logbook module, `LogbookStats` and events.
- PRD-13 for the progress gate; PRD-15 for reminders; PRD-11 for repository linking and lecturer activity; PRD-09 for the page.

## Decisions

Taken by the owner on 2026-12-31 (see `DECISIONS.md`).

- Activities are recorded per day and submitted per week.
- Late recording is allowed and flagged; late entries and weeks never submitted are shown to lecturers and carry no penalty in the formula.
- Lecturers of a block are equals, and each is expected to review every weekly logbook.
- A missing review never blocks the student; it is recorded as evidence that the lecturer did not check that week. No review within 7 days counts as missed.
- Hours count in the contribution factor from submission; only a week with an open revision request is held back.
- A lecturer may request revision until the block reaches `grading`, also on a week others approved.
- A rejection is a request for revision followed by resubmission.
- A student may mark a day as without PBL activity (full day of classes, sick and similar); no proof is needed.
- Every working day (Monday to Friday) must be accounted for before a week is submitted; weekends are optional.
- Teammates see each other's weekly status only.
- The no-activity reasons are `full_class_day`, `sick`, `leave` and `other` (with a note); the list is closed for now.
- Defaults: late after 2 days; week due at the end of the following Monday; at most 12 hours per day. A coordinator may change them per block.

## Open questions

None. The reason list is reviewed after pilot use, from the notes written under `other`.

## Out of scope

- Reminder delivery and preferences (PRD-15).
- Mobile app or offline recording.
- Importing activity from external tools.
