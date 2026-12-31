# PRD-00: PBL process

Status: Draft
Date: 2026-12-31
Depends on: none
Related: PRD-00b-conventions-and-glossary.md, PRD-02-authorization.md, PRD-05-modular-monolith.md, PRD-07-navigation-and-shell.md, PRD-11-feature-completion.md, PRD-12-demo-seed-data.md, PRD-13-milestone-surveys-and-360.md, docs/audit/2026-12-architecture.md

## Problem

The application was built sprint by sprint without a single written description of the Project-Based Learning (PBL) process it supports. As a result:

- Authorization is global instead of scoped to the block, course or team the process says a person belongs to.
- 22 of 47 pages are unreachable, because nothing describes where each activity sits in a participant's flow.
- Several process steps are only half built (repository linking, deliverable upload, originality checking, curriculum management), and nothing says which of them are mandatory.
- New requirements (industry partners, per-block closing events, milestone surveys, mandatory 360 assessment, lecturer activity insight) have no home.

This document records the end-to-end process agreed with the product owner. Every other PRD derives from it.

## Goals

- One reference for actors, stages, states and rules of a PBL block.
- A basis for the authorization matrix (PRD-02), navigation (PRD-07), feature completion (PRD-11), demo data (PRD-12) and surveys (PRD-13).
- A list of the process decisions that are still open.

## Non-goals

- This PRD changes no code by itself.
- It does not define screens, database schemas or API shapes.
- It does not define the upper OBE chain (curriculum version, graduate profile, RPS); see PRD-10.

## Users and roles affected

| Actor | Description |
|---|---|
| Student | Enrolled in a block, member of one team per block. |
| Lecturer | Assigned to a block through `BlockLecturer`, teaching one or more of the block's courses (`BlockCourse`). |
| Program coordinator (`program_coordinator`) | Sets up and runs blocks for a study program. Final approver of projects. |
| Kaprodi (`kaprodi`) | Head of study program. Oversight and reporting for the program. |
| Kajur (`kajur`) | Head of department. Oversight and reporting for the department. |
| Admin (`admin`) | Platform configuration, accounts, audit log. |
| Industry partner (new) | External party that supplies real problems, gives feedback and may score at closing events. |

An industry partner is in one of two modes:

- **Active partner**: has a login and acts in the system directly.
- **Passive partner**: has no login. The partner is a record on the project, and the coordinator enters proposals, feedback and scores on the partner's behalf. Every such entry stores who entered it (`entered_by`) so the source remains visible.

## Requirements

### Stage 1: Setup

- PROC-1: A program coordinator can create a block for one study program and one academic term.
- PROC-2: A block bundles one or more courses; one project per team serves the CPMK of all bundled courses.
- PROC-3: A block has lecturers, each linked to the course or courses they teach in that block.
- PROC-4: A block has a per-block configuration with at least: team formation mode, minimum and maximum team size, milestone schedule, minimum number of consultations per team, and closing events (defense, expo, or both).
- PROC-5: Students are enrolled in a block individually or by import.

### Stage 2: Projects

- PROC-6: A project topic can originate from a lecturer, from a student team (proposal), or from an industry partner (problem brief).
- PROC-7: A partner brief is entered by the active partner, or by the coordinator on behalf of a passive partner.
- PROC-8: Every project requires final approval by the program coordinator, regardless of its source.
- PROC-9: A project records its type (internal or industry) and, for industry projects, the partner.

### Stage 3: Teams

- PROC-10: The block's formation mode is either "assigned" (a lecturer or coordinator builds the teams) or "self-formed" (students create teams and invite members within the size limits).
- PROC-11: A team has exactly one leader; there are no other fixed member roles and no per-team mentor.
- PROC-12: A student belongs to at most one team per block.
- PROC-13: A team works on exactly one approved project.

### Stage 4: Execution

- PROC-14: Each student records PBL activities per day and submits them as one weekly logbook per week of the block. A day without PBL activity (a full day of classes, illness and similar) is marked as such with a reason. Late recording is allowed and flagged. Details are in PRD-14.
- PROC-15: Each milestone defines deliverables that the team must submit; a milestone gate cannot pass for a team while a required deliverable is missing or not accepted.
- PROC-16: Each team records at least the block's configured minimum number of held consultations.
- PROC-17: Each team links a git repository; commits from members' registered git identities count as evidence of individual contribution.
- PROC-18: A team manages its work on a task board; tasks are assigned only to team members.

### Stage 5: Review

- PROC-19: Weekly logbooks are reviewed by the lecturers of the block as equals: each may comment and may approve or request revision, and all reviews are kept. Every lecturer of the block is expected to review every week; a missing review never blocks the student and is recorded as evidence that the lecturer did not check (no review within 7 days counts as missed). Logbook hours count from submission; only a week with an open revision request is held back until it is resubmitted. A week is `verified` when every lecturer of the block approved it.
- PROC-20: Deliverables are reviewed (accept, reject, request revision) by any lecturer of the block; a deliverable belongs to a milestone, not to a course. Grading it is separate (PROC-26).
- PROC-21: Milestone gates are decided by a lecturer of the block; milestones are opened and closed by a coordinator. "Coordinator" means the `program_coordinator` of the block's study program or the lecturer flagged as coordinator of that block; both have the same powers for that block.
- PROC-21a: Kaprodi approves projects, creates and configures blocks and finalizes OBE reports, and otherwise only reads within the study program; kajur only reads within the department; admin manages the platform and reads everything but takes no academic decision (no verifying, accepting, gate decision, grading, scoring or verdict).
- PROC-22: All reviewer permissions are scoped to the block; a lecturer has no reviewer permission in a block they are not assigned to.

### Stage 5b: Between milestones

- PROC-23: When a milestone closes, each student of the block receives two obligations (a milestone survey and a 360 assessment of every other team member plus self) and each lecturer of the block receives one (a milestone survey).
- PROC-24: A participant with a pending obligation for milestone N cannot perform write actions for milestone N+1 in that block until the obligation is completed or waived. The gate is per person, with one team-level exception: a team cannot submit a deliverable while any active member has a pending obligation. Details are in PRD-13.

### Stage 6: Assessment

- PROC-25: Each course of the block has a rubric whose criteria map to that course's CPMK.
- PROC-26: The lecturer of a course scores each team with that course's rubric; scores roll up to CPMK attainment and then to CPL attainment.
- PROC-27: A student's individual grade for a course is the team score adjusted by a contribution factor derived from peer and self assessment, logbook, task and commit activity.

### Stage 7: Closing

- PROC-28: A block's closing consists of a defense with a panel, an expo, or both, as configured for the block.
- PROC-29: An active partner can give feedback and scores at a defense or expo; a passive partner's are entered by the coordinator. Partner and expo scores are feedback only and never change a grade.
- PROC-29a: Defense panelists score; the verdict is set by a coordinator. Students see the verdict and their total after release, never panelist names or per-panelist scores.
- PROC-30: Reflection and teaching evaluation are available but do not block grade release.
- PROC-31: A student's final grades are released only after the student's obligations for the last milestone are complete or waived.

### Stage 8: After the block

- PROC-32: The coordinator or kaprodi can generate and finalize an OBE report for the block.
- PROC-33: Staff can export grades and logbooks and view analytics for the blocks, programs or departments in their scope.
- PROC-34: Staff can curate finished projects into the public showcase.
- PROC-35: A coordinator can clone a block, with its configuration, into another term.

### Lecturer activity insight

- PROC-36: Every lecturer action in the process (logbook verification, deliverable review, feedback, gate decision, consultation held, rubric grading, panel scoring, survey completion) is recorded with the lecturer, the block and a timestamp.
- PROC-37: A report shows activity per lecturer per block; it is visible to the program coordinator, kaprodi and kajur within their scope and to each lecturer for their own activity.

### States

Values are the enum values in the migrations, each matched to its table on 2026-12-31.

| Aggregate | States | Notes |
|---|---|---|
| Block (`pbl_blocks.status`) | `setup`, `proposal`, `active`, `grading`, `completed` | Confirmed by reading the migration enum. |
| Team join mode (`teams.join_mode`) | `open`, `lecturer_assign` | Exists per team, not per block. PROC-10 needs it per block; PRD-11 adds the block setting and derives the team value from it. |
| Project proposal (`project_proposals.status`) | `draft`, `submitted`, `under_review`, `approved`, `rejected`, `revision_requested` | Verified in migration. |
| Project (`projects.status`) | `draft`, `proposed`, `reviewing`, `approved`, `rejected`, `active`, `completed` | Verified in migration. Also `sharing_mode`: `exclusive`, `shared`. |
| Project type | `internal`, `industry` | Already present; basis for PROC-9. |
| Project visibility | `private`, `public`, `featured` | Owned by the Teams module, changed by Showcase through a contract (PRD-05). |
| Team (`teams.status`) | `forming`, `active`, `completed` | Confirmed by run. `setup` is not a team status (PRD-01). |
| Team member role | `leader`, `member` | |
| Milestone (`milestones.status`) | `upcoming`, `open`, `closed` | Verified in migration. Flags: `is_gate`, `is_proposal`, `is_defense`, `approval_required`. |
| Milestone gate (`milestone_gates.status`) | `pending`, `approved`, `rejected` | Verified in migration. |
| Milestone feedback (`milestone_feedbacks.status`) | `open`, `acknowledged`, `resolved` | Verified in migration. |
| Logbook (weekly) | `draft`, `submitted`, `needs_revision`, `verified` | Today `draft`, `submitted`, `verified`, `rejected`; changed by PRD-14. Derived from reviews; `verified` means approved by every lecturer of the block and is not required for hours to count. |
| Logbook review decision | `approve`, `request_revision` | Optional; a review may be a comment only. |
| No-activity day reason | `full_class_day`, `sick`, `leave`, `other` | PRD-14. |
| Logbook evidence verification | `pending`, `verified`, `failed`, `manual` | Evidence types: `git_commit`, `file`, `url`, `task_ref`. |
| Deliverable (`deliverables.status`) | `draft`, `submitted`, `under_review`, `revision_requested`, `accepted`, `rejected` | Verified in migration. Version: `submitted`, `revision_requested`, `accepted`, `rejected`. Revision request: `open`, `addressed`, `closed`. |
| Task column | `todo`, `in_progress`, `review`, `done` | |
| Consultation | `scheduled`, `held`, `cancelled` | |
| Defense | `scheduled`, `in_progress`, `completed`; verdict `pass`, `revise`, `fail` | |
| Originality check | `pending`, `processing`, `completed`, `failed` | |
| OBE report | `draft`, `finalized` | |
| Obligation (new) | `pending`, `completed`, `waived` | Defined in PRD-13. |

## Acceptance criteria

- Every requirement PROC-1 to PROC-37 is either implemented and covered by a test, or assigned to a named PRD (02, 05, 07, 10, 11, 12, 13) that carries it.
- PRD-02's matrix contains a row for every action implied by PROC-1 to PROC-37.
- The product owner has answered or explicitly deferred each open question below.

## Technical approach

This PRD is a reference. Its requirements are implemented through:

- PRD-02: scope rules through `BlockLecturer`, `BlockCourse`, `TeamMember` and `Enrollment`; the partner role; coordinator on-behalf actions.
- PRD-05: the partner in Identity; block configuration in PblCycle; lecturer activity report in Reporting; the new Survey module.
- PRD-11: repository linking, deliverable upload, partner flows, self-formation with invitations, optional defense and expo.
- PRD-13: obligations and the progress gate.

The block configuration (PROC-4) adds columns to `pbl_blocks`. What exists today is scattered: `pbl_blocks.max_teams_per_project`, `pbl_blocks.coordinator_id`, `block_lecturers.is_coordinator`, `teams.join_mode`, `teams.max_members`, `projects.max_team_size`, `projects.max_teams`, and milestone flags `is_gate`, `is_proposal`, `is_defense`. PRD-11 consolidates formation mode and size limits on the block.

Existing partner and mentor data: `project_proposals.industry_partner`, `mentor_name`, `mentor_contact` (free text) and `projects.mentor_id` (a user). These are the starting point for the passive partner record (PRD-11).

Lecturer activity (PROC-36) builds on the existing `spatie/laravel-activitylog` records, with a dedicated log name and a `block_id` property so the report does not need to parse subjects.

## Affected files

None directly. Downstream: `app/Models/PblBlock.php`, `app/Services/PblBlockService.php`, `app/Services/TeamService.php`, `app/Services/ProposalService.php`, `app/Services/MilestoneService.php`, `app/Services/DefenseService.php`, `app/Services/ExpoService.php`, and the migrations for `pbl_blocks` and `projects`.

## Risks and mitigations

| Risk | Mitigation |
|---|---|
| The written process differs from practice in some study programs. | Per-block configuration covers the known variations (formation mode, closing events); open questions are listed and reviewed with the owner before implementation. |
| Mandatory evidence (PROC-14 to PROC-17) blocks teams when a supporting feature is not ready (for example repository linking). | PRD-11 delivers the missing features before the rules are enforced; each rule has a per-block switch during rollout. |
| The per-person gate (PROC-24) stalls a team when a lecturer does not fill a survey. | The gate blocks only that lecturer's own actions; the coordinator can waive (PRD-13). |

## Dependencies

None. This PRD is the root of the set.

## Decisions

Taken by the owner on 2026-12-31 (see `DECISIONS.md` for the full list).

- Coordinator is one concept with two scopes: the `program_coordinator` role for all blocks of a study program, and a block's coordinator lecturer for that block.
- Kaprodi, kajur and program coordinator each hold exactly one study program or department.
- Any block lecturer verifies logbooks, decides gates and accepts or rejects deliverables; grading is by the lecturer of the rubric's course.
- Kaprodi and kajur are read-only on team work; admin takes no academic decision.
- The contribution formula stays: 0.5 peer + 0.2 self + 0.3 activity, activity = logbook hours + 2 x verified commits + 3 x tasks done, clamped to 0.5 to 1.5; the numbers move to configuration.
- Expo and partner scores are feedback only.
- The progress gate is hard for lecturers as well as students, and a team cannot submit a deliverable while any member has a pending survey or 360.
- The logbook is recorded daily and submitted weekly; late recording is allowed and flagged; a day without PBL activity is marked with a reason (PRD-14).
- Lecturers review weekly logbooks as equals, each expected to review every week; a missing review does not block the student and is recorded against the lecturer; hours count from submission unless a revision is open; rejection becomes revise and resubmit (PRD-14).
- Users are reminded of what they still have to complete through notifications inside the web application (PRD-15).

## Open questions

1. (Decided: the current contribution formula is kept; see Decisions.)
2. (Decided: expo scores are feedback only.)
3. (Shown to lecturers but not penalized for now; see PRD-14 open question 3.) How many missing logbook weeks are tolerated before the contribution factor is reduced, and by how much?
4. (Decided: any block lecturer verifies logbooks, decides gates and reviews deliverables; only the course's lecturer grades with that course's rubric.)
5. How is an active partner account created? (Assumed: invitation by the coordinator.)
6. (Decided: the acronyms stay.)
7. (Decided: no. The coordinator marks such weeks or days on the block calendar; PRD-14 LOG-19.)
8. Who decides a milestone gate when several lecturers of the block disagree?
9. (Decided, see PROC-21.) The schema has a per-block coordinator (`pbl_blocks.coordinator_id`, `block_lecturers.is_coordinator`) besides the `program_coordinator` role. Which of the two approves projects, opens milestones and grants waivers? (PRD-02 assumes: the `program_coordinator` of the study program, and the block's coordinator lecturer for that block.)
10. (Decided: unused legacy, dropped in PRD-11.) `projects.mentor_id` exists although the agreed process has no per-team mentor. Is it the industry mentor's account, a supervising lecturer, or unused? (Assumed: partner contact; no lecturer mentor.)
11. (Decided: exactly one each; columns on `users`.) No column links a user to a study program or department, so the scope of kaprodi, kajur and program_coordinator cannot be derived today. Confirm that each of these holds exactly one program or department.

## Out of scope

- Curriculum design entities and RPS (PRD-10).
- Survey content and gate mechanics (PRD-13).
- UI design (PRD-06 to PRD-09).
