# PRD-13: Milestone surveys and mandatory 360 assessment

Status: Draft
Date: 2026-12-31
Depends on: PRD-00-pbl-process.md, PRD-02-authorization.md, PRD-05-modular-monolith.md, PRD-06-design-system.md, PRD-07-navigation-and-shell.md
Related: PRD-08-internationalization.md, PRD-09-page-migration.md, PRD-11-feature-completion.md, PRD-12-demo-seed-data.md, docs/audit/2026-12-architecture.md, docs/audit/2026-12-frontend.md

## Problem

The owner requires three things the product does not provide:

1. The opinions of students and lecturers about each PBL milestone must be collected.
2. A student or lecturer who has not filled the survey must not be able to proceed to the next part of the process.
3. Students must fill a 360 assessment for each of their team members.

Current state (confirmed by reading):

- There is no survey feature. `TeachingEvaluation` exists but is a single end-of-block evaluation of lecturers, is not tied to milestones, and is unreachable from navigation.
- `PeerAssessment` (`milestone_id`, `evaluator_id`, `evaluatee_id`, `team_id`, `responses`, `total_score`, `submitted_at`) and `SelfAssessment` exist with `PeerAssessmentService`, which checks team membership (`app/Services/PeerAssessmentService.php:46,81`). They are optional: nothing requires a student to rate every teammate, and the page `resources/js/Pages/PeerAssessment/Index.vue` is unreachable from navigation and shows no validation errors.
- `{milestone}` is not scoped to the team on the peer-assessment index route.
- `ContributionService` (`app/Services/ContributionService.php:17-134`) already consumes peer and self assessments for the contribution factor, so incomplete 360 data directly distorts individual grades.
- Nothing links completion of any form to the ability to continue working.

## Goals

- A survey per milestone for students and for lecturers, configurable by the coordinator, with aggregated results.
- A complete 360 per milestone: every student rates every other active teammate and themself.
- A per-person gate: no completion, no progress into the next milestone, enforced on the server.
- Honest answers: respondents are not exposed to the people they evaluate.
- A controlled exception path so one absent person cannot stall the process.

## Non-goals

- A general-purpose form builder (branching logic, file-upload questions, scoring formulas).
- Changing the contribution-factor formula (weights remain an open question of PRD-00).
- Replacing `TeachingEvaluation` (kept as is; see open questions).
- Surveys for anonymous visitors or expo guests.

## Users and roles affected

- Student in a team of the block: fills the student survey and the 360 after each milestone.
- Lecturer assigned to the block: fills the lecturer survey after each milestone.
- program_coordinator: manages templates, attaches surveys, monitors completion, grants waivers, reads aggregated results.
- kaprodi, kajur: read aggregated results in their scope.
- admin: no survey role beyond global oversight.
- industry partner: not included (open question).

## Requirements

### Survey definition

- SURV-1: A coordinator can create, edit, duplicate and archive survey templates, each with an audience of `student` or `lecturer`, a title, an introduction and an ordered list of questions.
- SURV-2: A question has a type of `likert` (five-point scale with configurable end labels), `single_choice`, `multiple_choice` or `free_text`, a prompt in Indonesian and English, a required flag and, for choice types, an ordered option list.
- SURV-3: Templates are versioned: editing a template that already has responses creates a new version, and existing responses stay attached to the version they answered.
- SURV-4: The system ships one default student template and one default lecturer template, created by the reference seeder.
- SURV-5: When a block is created or cloned, each of its milestones receives one student `MilestoneSurvey` and one lecturer `MilestoneSurvey` from the program's default templates; the coordinator can replace the template or disable a survey for a milestone before that milestone closes.
- SURV-6: A `MilestoneSurvey` cannot be changed or disabled after it has opened, except to set or extend its due date.

### Obligations

- SURV-7: When a milestone of a block is closed, the system creates, in the same transaction, one obligation per participant per form: for each student who is an active member of a team in the block, a `student_survey` obligation and a `peer_360` obligation; for each lecturer assigned to the block, a `lecturer_survey` obligation.
- SURV-8: An obligation has exactly one of the states `pending`, `completed`, `waived` or `cancelled`, following the state machine below.
- SURV-9: A `student_survey` or `lecturer_survey` obligation becomes `completed` when the user submits a response that answers every required question.
- SURV-10: A `peer_360` obligation becomes `completed` when the student has submitted one peer assessment for every other active member of their team for that milestone and one self-assessment for that milestone.
- SURV-11: A disabled milestone survey creates no survey obligation; the `peer_360` obligation is always created for students in teams of two or more members.
- SURV-12: A student who joins a team or a lecturer who is assigned to a block after a milestone closed receives no obligation for that milestone.
- SURV-13: When a student leaves or is removed from a team, their pending obligations for that block become `cancelled`, they are removed from teammates' 360 lists, and teammates' `peer_360` completion is re-evaluated.
- SURV-14: A submitted survey response or 360 cannot be edited after submission; a draft can be saved and resumed before submission.

Obligation state machine:

| From | Event | To | Actor |
|---|---|---|---|
| (none) | Milestone closed | `pending` | system |
| `pending` | Form submitted complete (SURV-9, SURV-10) | `completed` | the obligated user |
| `pending` | Waiver granted with reason | `waived` | program_coordinator of the block |
| `pending` | User leaves the team or is unassigned from the block; survey disabled before opening | `cancelled` | system |
| `waived` | Waiver revoked | `pending` | program_coordinator |
| `waived` | User submits anyway | `completed` | the obligated user |
| `completed`, `cancelled` | (terminal) | | |

`completed`, `waived` and `cancelled` are non-blocking; only `pending` blocks.

### The gate

- SURV-15: A user has "pending obligations in a block" when they hold at least one obligation in state `pending` for any closed milestone of that block.
- SURV-16: A student with pending obligations in a block receives a refusal for every write action in that block listed in the student table below, and is not refused any read action.
- SURV-17: A lecturer with pending obligations in a block receives a refusal for every write action in that block listed in the lecturer table below, and is not refused any read action.
- SURV-18: Actions needed to clear obligations are never blocked: saving and submitting the survey, saving and submitting peer and self assessments for closed milestones.
- SURV-19: The gate is per person, with one team-level exception (SURV-19a): a user's pending obligation otherwise never blocks another user.
- SURV-19a: A team cannot submit a deliverable, submit a new version or respond to a revision request while any active member of the team holds a `pending` survey or 360 obligation for any closed milestone of that block; `waived` and `cancelled` obligations and members who left the team do not count, and a lecturer's pending survey never blocks a team.
- SURV-19b: While SURV-19a applies, the team can still create the deliverable as a draft and attach files; only the submit action is refused.
- SURV-19c: A refused submission shows the team the names of the pending members and which form each is missing (never any answers), and notifies those members and the team leader.
- SURV-19d: Every refused submission is recorded with timestamp, acting member and the pending members' names, and is visible to lecturers of the block on the deliverable; the deliverable's due date does not move automatically.
- SURV-19e: A coordinator's waiver of the pending member's obligation unblocks the team immediately.
- SURV-20: The gate is scoped per block: a pending obligation in one block does not block the same user's actions in another block.
- SURV-21: A blocked request made through the UI redirects to the pending-obligations page with a message naming the forms to fill; a blocked non-Inertia request receives HTTP 403 with a machine-readable reason `pending_obligations`.
- SURV-22: The gate is enforced on the server by route middleware on block-scoped and team-scoped write routes and by the corresponding policies, so that a service invoked from any controller is equally protected.
- SURV-23: A student's final grades for a block are not shown to that student while they have pending obligations in the block.
- SURV-24: A lecturer cannot submit final grades or defense scores for a block while they have pending obligations in the block.
- SURV-25: Coordinator, kaprodi, kajur and admin actions are never blocked by the gate.

Blocked write actions for a **student** with pending obligations in the block:

| Area | Blocked actions |
|---|---|
| Logbook | Add or edit an activity, a day mark or evidence; submit or resubmit a weekly logbook (PRD-14) |
| Deliverables | Submit a deliverable, upload a new version, respond to a revision request |
| Tasks | Create, edit, move, assign or delete a task |
| Milestones | Toggle a checklist item |
| Consultations | Request or confirm a consultation |
| Originality | Submit an originality check |
| Team | Link or change the repository, transfer leadership |
| Closing | Submit a reflection, submit expo material |
| Results | View own final grade (SURV-23) |

Blocked write actions for a **lecturer** with pending obligations in the block:

| Area | Blocked actions |
|---|---|
| Logbook | Add a review to a weekly logbook; close a revision request (PRD-14) |
| Deliverables | Accept, reject or request revision |
| Milestones | Give milestone feedback, decide a gate |
| Consultations | Schedule a consultation, mark it held or cancelled |
| Assessment | Submit or change an assessment (rubric scores) |
| Rubrics | Create or edit a rubric of the block |
| Closing | Submit a defense score or verdict, submit an expo assessment |
| Results | Submit final grades (SURV-24) |

Because obligations exist only for closed milestones, work inside a milestone is never blocked by that milestone's own forms; the gate takes effect from the moment a milestone closes until the person completes its forms, which in practice blocks work on the next milestone.

### 360 assessment

- SURV-26: The 360 for a milestone uses the block's peer criteria (the existing `responses` structure), the same criteria for peer and self assessment, each rated on a numeric scale, with an optional comment per teammate.
- SURV-27: The 360 form presents one section per teammate plus one for self, shows progress (for example 3 of 5), allows saving a draft, and submits all ratings in one action.
- SURV-28: A student cannot rate a user who is not an active member of their team for that milestone, cannot rate the same teammate twice for a milestone, and cannot submit a peer rating for themself.
- SURV-29: Peer-assessment routes scope `{milestone}` to the team's block.
- SURV-30: Completed 360 data feeds `ContributionService` exactly as peer and self assessments do today.
- SURV-31: Ratings missing because the rater was waived or left the team are excluded from averages, never counted as zero; a student with no peer rating at all receives the team's mean peer score for the peer part of the contribution factor.

### Anonymity and visibility

- SURV-32: A student never sees which teammate gave which rating or comment; a student sees only their own aggregated 360 result per criterion (mean, and count of raters) for a milestone, and only after all `peer_360` obligations of their team for that milestone are non-pending.
- SURV-33: When fewer than three teammates rated a student, the student sees the aggregate without the distribution, and peer comments are shown only if the block enables comment sharing.
- SURV-34: Lecturers of the block and the coordinator can see the full 360 matrix (rater, ratee, scores, comments) of teams in the block.
- SURV-35: Survey responses are attributable in storage for completion tracking, but no screen or export shows an individual's survey answers together with their identity, to any role.
- SURV-36: Survey results are shown only in aggregate, and an aggregate for a question is suppressed when fewer than five responses exist for the selected scope.
- SURV-37: Free-text survey answers are shown as an unordered list without names, timestamps or team.
- SURV-38: Lecturers see aggregated student survey results for their own block only after the survey's milestone obligations are all non-pending or its due date has passed; a lecturer never sees aggregated lecturer-survey results with fewer than five respondents.
- SURV-39: Completion status (who has and has not filled which form) is visible to the coordinator and to lecturers of the block for students, and to the coordinator only for lecturers.

### Waivers

- SURV-40: The coordinator of a block can waive a pending obligation of a named person with a mandatory reason, and can revoke a waiver.
- SURV-41: Every waiver and revocation is recorded in the activity log with actor, subject, obligation and reason, and is listed on the block's survey tab.
- SURV-42: A person cannot waive their own obligation.

### Notifications and surfaces

- SURV-43: When obligations are created, each obligated user receives a notification linking to the pending-obligations page; reminders follow while the obligation is pending. Reminders are notifications inside the application; timing, grouping and preferences are defined in PRD-15.
- SURV-44: The pending-obligations page lists, per block and milestone, each pending form with a direct link, and is reachable from the sidebar with a count.
- SURV-45: The student and lecturer dashboards show pending obligations at the top of the work queue.
- SURV-46: The block hub has a Surveys tab showing, per milestone, the attached templates, due dates, completion rate per audience, the list of pending people (subject to SURV-39) and waivers.
- SURV-47: A due date does not close a survey: a late submission is accepted and the gate remains until the form is submitted or waived.

### Results and reporting

- SURV-48: For each milestone survey, the results view shows the response rate and, per question, the distribution and mean (likert), counts per option (choice) or the anonymous list (free text).
- SURV-49: A per-block view shows the trend of each likert question across milestones and a side-by-side comparison of student and lecturer answers to questions that share a key.
- SURV-50: Coordinators can export aggregated results per block to Excel with formula-injection-safe cells; the export contains no user identifiers.
- SURV-51: Program-level and department-level summaries are available to kaprodi and kajur, aggregated across blocks.
- SURV-52: Completion of a lecturer survey is recorded as a lecturer activity event (PRD-11).

## Acceptance criteria

- Closing a milestone in a feature test creates exactly the obligations of SURV-7 for the seeded block, none for a late-joining student (SURV-12).
- A student with a pending survey: `GET` requests to logbook, deliverables and tasks return 200; each write action in the student table is refused and redirects to the obligations page; after submitting the survey and the 360, the same writes succeed (SURV-16, SURV-18, SURV-21).
- A lecturer with a pending survey is refused each write action in the lecturer table and succeeds after submitting (SURV-17).
- Two members of one team, one pending and one not: the non-pending member can write their own logbook and move tasks, and can save a deliverable draft with files, but submitting the deliverable is refused and names the pending member; after that member completes the forms or is waived, submission succeeds (SURV-19 to SURV-19e).
- A refused submission appears in the deliverable's record for block lecturers with the pending members' names (SURV-19d).
- A lecturer's pending survey does not prevent any team from submitting (SURV-19a).
- After the last milestone, a student whose own obligations are complete sees their final grade although a teammate is still pending (SURV-23).
- A user pending in block A can write in block B (SURV-20).
- A JSON request blocked by the gate returns 403 with `reason: pending_obligations` (SURV-21).
- Calling the guarded services through a second route without the middleware is still refused by policy (SURV-22).
- A `peer_360` obligation stays pending until every other active teammate and self are rated; removing a teammate re-evaluates and completes it when the remaining ratings suffice (SURV-10, SURV-13).
- A student cannot rate a non-member, themself as a peer, or the same teammate twice (SURV-28).
- The Inertia props of every student-facing page contain no rater identity for peer ratings (SURV-32); a results page with four responses shows "not enough responses" (SURV-36).
- No endpoint or export returns survey answers joined with user identity; a test scans the results and export payloads for user ids, names and emails (SURV-35, SURV-50).
- A coordinator waives an obligation with a reason; the person is unblocked; the activity log contains the waiver; a waiver without a reason is rejected; a lecturer cannot waive (SURV-40 to SURV-42).
- A student with pending obligations after the last milestone cannot see their final grade; a lecturer in the same state cannot submit final grades (SURV-23, SURV-24).
- Editing a template that has responses creates a new version and leaves old results unchanged (SURV-3).
- Block clone copies milestone surveys with the current default templates (SURV-5).
- Contribution factors computed on the demo seed are unchanged for teams whose 360 was already complete before this feature (SURV-30), and a waived rater is excluded from averages (SURV-31).
- The demo seed shows completed obligations in the finished block and, in the running block, one blocked student, one blocked lecturer and one waiver (PRD-12 SEED-20).
- Notifications are sent on creation and as reminders (SURV-43), verified with a faked notification channel and time travel.
- All new pages meet the definition of done of PRD-09.

## Technical approach

### Module

A new `Survey` module (PRD-05) owns templates, questions, milestone surveys, responses, answers, obligations and the gate. The 360 data stays in the `Assessment` module (`PeerAssessment`, `SelfAssessment`, `PeerAssessmentService`). Survey depends on Assessment only through a contract.

### Contracts

- `PblCycle\Contracts\ProgressGate` (interface owned by PblCycle so earlier modules can consult it; implemented by Survey; see PRD-05 MOD-13a)
  - `hasPending(User $user, PblBlock $block): bool`
- `Survey\Contracts\MilestoneObligations`
  - `pendingFor(User $user, PblBlock $block): Collection` (of obligation data objects)
  - `hasPending(User $user, PblBlock $block): bool`
  - `openForMilestone(Milestone $milestone): void`
  - `reevaluate(User $user, Milestone $milestone): void`
- `Assessment\Contracts\PeerAssessmentCompletion`
  - `isComplete(User $student, Team $team, Milestone $milestone): bool`
  - `missingFor(User $student, Team $team, Milestone $milestone): Collection` (teammates not yet rated, and self)

### Data model

| Table | Columns | Notes |
|---|---|---|
| `survey_templates` | `id`, `study_program_id` nullable, `audience` (`student`, `lecturer`), `title`, `intro`, `version`, `parent_id` nullable, `is_default`, `archived_at` | New version row on edit after responses |
| `survey_questions` | `id`, `survey_template_id`, `key`, `type`, `prompt` (JSON per locale), `options` (JSON), `is_required`, `sort_order` | `key` aligns the same question across audiences and versions |
| `milestone_surveys` | `id`, `milestone_id`, `survey_template_id`, `audience`, `opens_at`, `due_at`, `is_enabled` | Unique (`milestone_id`, `audience`) |
| `survey_responses` | `id`, `milestone_survey_id`, `user_id`, `submitted_at`, timestamps | Unique (`milestone_survey_id`, `user_id`); draft while `submitted_at` is null |
| `survey_answers` | `id`, `survey_response_id`, `survey_question_id`, `value_number` nullable, `value_options` JSON nullable, `value_text` nullable | |
| `milestone_obligations` | `id`, `pbl_block_id`, `milestone_id`, `user_id`, `team_id` nullable, `type` (`student_survey`, `lecturer_survey`, `peer_360`), `state`, `completed_at`, `waived_by_id`, `waiver_reason`, `waived_at` | Unique (`milestone_id`, `user_id`, `type`); index (`user_id`, `pbl_block_id`, `state`) |
| `peer_assessments` (existing) | add unique (`milestone_id`, `evaluator_id`, `evaluatee_id`); add `comment` nullable if not in `responses` | Owned by Assessment |
| `self_assessments` (existing) | add unique (`milestone_id`, `user_id`) | Owned by Assessment |

### Flow

1. `MilestoneService::close` dispatches a `MilestoneClosed` event after commit; the Survey listener calls `openForMilestone`, which creates obligations and sends notifications. Creating obligations in the same database transaction as the close (SURV-7) is achieved by a synchronous listener inside the transaction; notifications are queued after commit.
2. Submitting a survey response or a 360 calls `reevaluate`, which sets `completed` when SURV-9 or SURV-10 holds. Team membership changes dispatch an event that triggers `reevaluate` for affected teammates.
3. Middleware `EnsureMilestoneObligationsMet` resolves the block from the route (`{block}`, or through `{team}`, `{milestone}`, `{deliverable}`, `{logbook}`), skips read methods and the exempt routes of SURV-18 and SURV-25, and calls `hasPending`. The result is cached per request.
4. Policies of the guarded aggregates call the same contract in a shared `deniesWhenObligationsPending()` helper, returning a `Response::deny` with code `pending_obligations`, so the exception handler can redirect (Inertia) or return 403 JSON.
5. Grade visibility (SURV-23) is enforced in the policy that authorizes viewing one's own grade and in the query that builds the student dashboard.

### Results

Aggregations are computed by SQL grouped by question with the minimum-count rule applied in the query layer, not the view, so suppressed data never leaves the server. Exports reuse the same query objects.

### User interface

- `Pages/Survey/Obligations.vue`, `Pages/Survey/Fill.vue`, `Pages/Survey/Templates/{Index,Edit}.vue`, `Pages/Survey/Results/{Milestone,Block,Program}.vue`, block hub `Surveys` tab.
- `Pages/PeerAssessment/Index.vue` is replaced by `Pages/Assessment/Peer360.vue` (guided form with `Rating`, `Stepper` or progress, draft saving).
- All text through translation keys (PRD-08); "Survei" and "Penilaian 360" in the `id` locale per the term table.

## Affected files

- New: `app/Modules/Survey/**` (models, services, contracts, policies, middleware, controllers, requests, notifications, routes, provider), migrations for the tables above, factories, `resources/js/Pages/Survey/**`, `tests/Feature/Survey/**`, `tests/Feature/Assessment/Peer360Test.php`
- Changed (current locations; they move with PRD-05): `app/Services/MilestoneService.php` (close dispatches event), `app/Services/PeerAssessmentService.php:46,81`, `app/Http/Controllers/PeerAssessmentController.php:41-90`, `app/Models/PeerAssessment.php`, `app/Models/SelfAssessment.php`, `app/Services/ContributionService.php:17-134` (exclude waived raters), `app/Services/TeamService.php` (membership change event), `app/Services/BlockCloneService.php`, `app/Services/PblBlockService.php` (default surveys on create), `app/Http/Controllers/DashboardController.php`, `routes/web.php`, `bootstrap/app.php` (middleware alias, exception rendering), `bootstrap/providers.php`
- Policies from PRD-02 for Logbook, Deliverable, Task, Milestone, Consultation, Assessment, Rubric, Defense, Expo (add the obligations check)
- `resources/js/menu.js`, block and team hub layouts, dashboards (PRD-07)
- `database/seeders/ReferenceSeeder.php` (default templates), `database/seeders/Demo/SurveyDemoSeeder.php`
- `lang/en.json`, `lang/id.json`

## Risks and mitigations

| Risk | Mitigation |
|---|---|
| A blocked lecturer stalls students (logbooks unreviewed, gates undecided) | Gate is per person, so other lecturers of the block can act; coordinator sees blocked lecturers on the Surveys tab and dashboard; reminders; waiver path |
| Students rush through forms to get unblocked | Short default templates (target under three minutes); required questions limited; straight-lining detectable in the 360 matrix by lecturers |
| Retaliation or collusion in peer ratings | Rater identity hidden from students (SURV-32, SURV-33); results released only when the team's 360 is complete; lecturers see the matrix |
| Small teams make ratings identifiable | Distribution hidden under three raters; comments shared only if enabled |
| Survey answers linked to identity in the database | Access only through aggregate queries; no endpoint returns identified answers; consider storing a response-to-user link in a separate table purged after block archival (open question 7) |
| A team misses a due date because one member ignored the forms | Refused attempts are recorded with names (SURV-19d) so the cause is provable; reminders go to the member and leader; coordinator waiver unblocks at once; drafts with files can be prepared beforehand (SURV-19b) |
| Naming pending members exposes them to teammates | Intended pressure; only the missing form type is shown, never answers |
| Gate has holes because a write route was missed | Middleware applied at route-group level to all block-scoped and team-scoped writes with an explicit exempt list; a test enumerates routes and fails on any ungated non-exempt write route; policies are a second layer |
| Membership changes leave obligations impossible to complete | SURV-13 re-evaluation; waiver |
| Performance of gate check on every write | Indexed lookup (`user_id`, `pbl_block_id`, `state`); per-request cache |
| Existing blocks mid-run when the feature ships | Obligations are created only for milestones closed after release; a command can backfill on coordinator request |

## Dependencies

- PRD-02 policies (the gate extends them) and PRD-05 module structure and events.
- PRD-06 `Rating`, `Field`, `DataTable`, `Tabs`; PRD-07 obligations page entry, dashboards and block hub tab.
- PRD-11 lecturer activity events (SURV-52) and block settings (comment sharing flag).
- PRD-12 seed scenario.
- A queue worker and scheduler for notifications and reminders.

## Decisions

Taken by the owner on 2026-12-31 (see `DECISIONS.md` for the full list).

- The gate is hard for lecturers too, per person, with coordinator waiver.
- Team-level rule: no deliverable submission while any active member has a pending survey or 360; drafts allowed; pending members are named to the team; refused attempts are recorded; due dates do not move.
- The team-level rule covers deliverable submission only; logbook, tasks, checklist and consultations stay per person; final grade visibility stays per person.
- Survey answers are stored with the user for completion tracking but are never shown with identity to any role, admin included; aggregates are suppressed under five responses. The 360 matrix is visible to block lecturers; students see only their own aggregate.
- Missing 360 ratings are excluded from averages; zero ratings fall back to the team mean.
- Teaching evaluation stays separate, optional and outside the gate.
- This PRD is not committed work; it is re-decided after phases 0 and 1.

## Open questions

1. What are the default question sets for the student and lecturer forms? A draft is needed from the owner or the PBL coordinators; this PRD assumes six to eight likert questions and two free-text questions each, with shared keys for comparable questions (workload, clarity of milestone goals, quality of guidance, team collaboration, obstacles).
2. Late submissions: this PRD accepts them and keeps the gate until filled (SURV-47). Should lateness be recorded against the contribution factor or lecturer activity?
3. Are 360 ratings numeric per criterion only, or is a comment per teammate mandatory?
4. What are the 360 criteria and scale (the existing `responses` structure is free-form), and are they configured per block or per program?
5. Should an active industry partner receive a milestone survey?
6. Should `TeachingEvaluation` be merged into the Survey module as an end-of-block template with lecturers as subjects?
7. Must survey responses be fully anonymous in storage (no link to the user after completion is recorded), rather than attributable with access controls?
8. Do kaprodi and kajur also fill a survey, or only read results?
9. Should the gate also block a student's access to the next milestone's materials (read), or only writes as specified?
10. Are the thresholds (five responses for survey aggregates, three raters for 360 distribution) acceptable for small classes?
11. Should a team-of-one student have any 360 obligation (self-assessment only)? This PRD creates none for solo teams.

## Out of scope

- Question branching, scoring and weighting of survey answers.
- Sentiment analysis or automatic summarization of free-text answers.
- Using survey answers in grades.
- Public or cross-institution benchmarking of results.
