# PRD-02: Authorization

Status: Draft
Date: 2026-12-31
Depends on: PRD-00-pbl-process.md, PRD-01-baseline-and-bug-fixes.md
Related: PRD-03-account-security-and-data-exposure.md, PRD-05-modular-monolith.md, PRD-07-navigation-and-shell.md, PRD-13-milestone-surveys-and-360.md, docs/audit/2026-12-security.md

## Problem

The application has almost no authorization layer (all confirmed by reading):

- `app/Policies/` does not exist. There are no `Gate::` definitions, no `$this->authorize()` calls and no `role:` or `can:` middleware in `routes/web.php`.
- All authenticated routes sit in one flat `auth` group (`routes/web.php:55-220`). The `admin` prefix group (`routes/web.php:212`) adds no middleware.
- The only checks are in four FormRequests (`StoreBlockRequest:15`, `EnrollStudentsRequest:15`, `ApproveProposalRequest:15`, `StoreProjectRequest:15`), `Admin/SettingsController.php:16,26`, and a few service methods (`GradingService:43`, `TeamService:94`, `MilestoneService:62,78,154,168`, `LogbookService:15`, `PeerAssessmentService:46,81`).
- Every existing role check is global. Nothing scopes a lecturer to their block or a student to their team.

Consequences: any logged-in account can set defense verdicts, accept its own deliverables, verify its own logbook, rewrite rubrics, mass-import users, read the audit log and read every team's grades. The process in PRD-00 requires the opposite: permissions scoped to block, course and team.

## Goals

- Every controller action is authorized by a policy that checks role and scope.
- Routes are grouped by coarse role as a second line of defense.
- The rules are written once, as a matrix, and tested.
- The frontend receives the same decisions, so it shows only what the user may do.

## Non-goals

- Account and login security (PRD-03).
- Field-level data exposure in serialized models (PRD-03).
- Obligation gating logic itself (PRD-13); this PRD only reserves the hook.
- Fine-grained permission management screens. Roles stay fixed.

## Users and roles affected

All seven actors of PRD-00: student, lecturer, program_coordinator, kaprodi, kajur, admin and the new partner role.

## Requirements

### Structure

- AUTH-1: Every controller action reachable through an authenticated route calls a policy method or gate before doing work.
- AUTH-2: A test fails when an authenticated route has neither a policy call nor an entry in an explicit allow-list of self-scoped routes (profile, notifications, semester switch, dashboard, project follow).
- AUTH-3: Routes are grouped so that staff-only areas carry `role:` middleware (`lecturer|program_coordinator|kaprodi|kajur|admin`), admin areas carry `role:admin`, and the `admin` prefix group cannot contain an unprotected route.
- AUTH-4: Nested route bindings are scoped (`scopeBindings()`), so `{team}/milestones/{milestone}` and `{team}/originality/{check}` reject a child that does not belong to the parent.
- AUTH-5: A new Spatie role `industry_partner` (matrix column "partner") exists for active industry partners.
- AUTH-6: Existing in-service checks remain and delegate to the same scope helpers as the policies.
- AUTH-7: Each Inertia page receives a `can` object with the policy results for the actions it renders, and no action button is shown when its `can` flag is false.
- AUTH-8: An unauthorized request returns 403 (or 404 for resources the user may not know exist, limited to private showcase projects).

### Scope rules

- AUTH-9: "Block lecturer" means a `BlockLecturer` row links the user to the block.
- AUTH-10: "Course lecturer" means the user is a block lecturer and is linked to the `BlockCourse` that owns the rubric, assessment or deliverable in question.
- AUTH-11: "Team member" means an active `TeamMember` row links the user to the team; "team leader" means that row has role `leader`.
- AUTH-12: "Enrolled" means an `Enrollment` row links the student to the block.
- AUTH-13: A program coordinator's and kaprodi's scope is the blocks of their own study program; a kajur's scope is the blocks of study programs in their own department. A lecturer who is the block's coordinator (`pbl_blocks.coordinator_id` or `block_lecturers.is_coordinator`) has the coordinator column's permissions for that block only.
- AUTH-14: A partner's scope is the projects that name them as partner and the teams working on those projects.
- AUTH-15: Admin has no `Gate::before` bypass. Admin may read everything and may perform platform and reference-data actions (accounts, settings, audit log, student import, academic reference data, showcase curation), and is denied every academic decision: reviewing logbooks, accepting or rejecting deliverables, deciding gates, opening or closing milestones, creating or editing rubrics, grading, defense scoring and verdicts, approving proposals, finalizing OBE reports, waiving obligations, and all personal submissions.
- AUTH-16: When a coordinator enters data on behalf of a passive partner, the record stores `entered_by` and the action is authorized as a coordinator action on the block.
- AUTH-17: Every policy method for a write action in a block consults the obligation gate of PRD-13 once that module exists.

### Matrix

Legend: `Y` allowed within the stated scope, `-` denied, `own` own record only. Scopes: **T** own team, **TL** leader of own team, **E** enrolled in block, **BL** block lecturer, **CL** course lecturer of the block, **P** own study program, **D** own department, **PR** partner's own projects. The admin column is read with AUTH-15: `Y` stands for read and platform actions only, and every academic decision row is `-` for admin whatever the cell shows. "P" in the program_coordinator column also applies to the lecturer flagged as coordinator of that block (AUTH-13).

| Aggregate | Action (controller) | student | lecturer | program_coordinator | kaprodi | kajur | admin | partner |
|---|---|---|---|---|---|---|---|---|
| **Block** | List (`BlockController@index`) | E | BL | P | P | D | Y | - |
| | View with enrollment list (`@show`) | E (no enrollment list) | BL | P | P | D | Y | - |
| | Create form and store (`@create`, `@store`) | - | - | P | - | - | Y | - |
| | Enroll students (`@enroll`) | - | - | P | - | - | Y | - |
| | Import students (`StudentImportController@show`, `@import`) | - | - | P | - | - | Y | - |
| | Assign classes to a lecturer, move a student's class (`@assignClasses`, `@moveClass`) | - | - | P | - | - | Y | - |
| | Clone (`BlockCloneController@store`) | - | - | P | - | - | Y | - |
| **Project** | List and view (`ProjectController@index`, `@show`) | E (approved, or own proposal) | BL | P | P | D | Y | PR |
| | Propose (`@create`, `@store`) | E | BL | P | - | - | Y | PR |
| | Enter brief for passive partner | - | - | P | - | - | Y | - |
| | Approve or reject proposal (`@approve`, `@reject`) | - | - | P | - | - | - | - |
| | Request a proposal revision (`@requestRevision`) | - | - | P | - | - | - | - |
| | Edit and resubmit a proposal sent back (`@revise`, `@resubmit`) | own proposal | own proposal | own proposal | - | - | own proposal | - |
| | Follow, unfollow (`ProjectFollowController`) | own | own | own | own | own | own | own |
| **Team** | List (`TeamController@index`) | T, plus forming teams of own block in self-formed mode | BL | P | P | D | Y | PR |
| | View (`@show`) | T | BL | P | P | D | Y | PR |
| | Create (`@create`, `@store`) | E, self-formed mode only | BL, assigned mode | P | - | - | Y | - |
| | Join, leave (`@join`, `@leave`) | E, self-formed mode, team forming | - | - | - | - | - | - |
| | Assign member (`@assignMember`) | - | BL, team forming | P, also active team with a logged reason | - | - | Y, not active team | - |
| | Remove member (`@removeMember`) | TL, team forming | BL | P | - | - | Y | - |
| | Assign project (`@assignProject`) | TL, approved project of own block | BL | P | - | - | Y | - |
| | Transfer leadership (`@transferLeadership`) | TL | BL | P | - | - | Y | - |
| **Task** | View board (`TaskController@index`) | T | BL | P | P | D | Y | PR (read) |
| | Create, update, move, reorder, delete (`@store`, `@update`, `@move`, `@reorder`, `@destroy`) | T | - | - | - | - | - | - |
| **Milestone** | View (`MilestoneController@show`) | E | BL | P | P | D | Y | - |
| | Open, close (`@open`, `@close`) | - | - | P | - | - | Y | - |
| | Approve, reject gate (`@approveGate`, `@rejectGate`) | - | BL | P | - | - | Y | - |
| | Toggle checklist item (`@toggleChecklist`) | T (own team only; `team_id` not taken from request body) | - | - | - | - | - | - |
| | Add feedback (`@addFeedback`) | - | BL | P | - | - | Y | PR (marked as partner feedback) |
| | Acknowledge, resolve feedback (`@acknowledge`, `@resolve`) | T | - | - | - | - | - | - |
| **Consultation** | List (`ConsultationController@index`) | T | BL | P | P | D | Y | - |
| | Request or schedule (`@store`) | T (request) | BL (schedule) | P | - | - | Y | - |
| | Mark held, cancel (`@hold`, `@cancel`) | - (cancel own request only) | BL, own consultation | P | - | - | Y | - |
| **Logbook** (PRD-14) | List (`LogbookController@index`) | own entries; T sees teammates' weekly status only | BL | P | P | D | Y | - |
| | Add or edit own activity, day mark and evidence; submit or resubmit own week | own | - | - | - | - | - | - |
| | Add review: comment, approve, request revision | - | BL | P (as block lecturer only) | - | - | - | - |
| | Edit own review; close own revision request | - | own review | - | - | - | - | - |
| | Close a stale revision request; reopen a closed week; mark days or weeks without scheduled activity | - | - | P | - | - | - | - |
| **Reminders** (PRD-15) | Send a manual reminder for an outstanding item | - | BL | P | - | - | - | - |
| | Read reminder log | - | - | P | - | - | Y | - |
| **Repository** (PRD-11) | Link or change repository | TL | BL | P | - | - | Y | - |
| | Register own git identity | own | - | - | - | - | - | - |
| **Deliverable** | List, view (`DeliverableController@index`, `@show`) | T | BL | P | P | D | Y | PR |
| | Submit, upload version (`@store`) | T | - | - | - | - | - | - |
| | Request revision, accept, reject (`@requestRevision`, `@accept`, `@reject`) | - | BL | P | - | - | - | - |
| | Download file | T | BL | P | P | D | Y | PR |
| **Originality** | View (`OriginalityController@show`) | T | BL | P | P | D | Y | - |
| | Submit, poll (`@submit`, `@poll`) | T | BL | P | - | - | Y | - |
| **Rubric** | List, view (`RubricController@index`, `@show`) | E (after publication) | BL | P | P | D | Y | - |
| | Create, update (`@store`, `@update`) | - | CL | P | - | - | Y | - |
| **Assessment** | Grade team (`AssessmentController@store`) | - | CL | - | - | - | Y | - |
| | View team grades and feedback (`@show`) | T, after release | BL | P | P | D | Y | - |
| | View attainments (`@attainments`) | T, after release | BL | P | P | D | Y | - |
| **Peer and self assessment** | View own form (`PeerAssessmentController@index`) | T | - | - | - | - | - | - |
| | Submit peer, self, reflection (`@store`, `@storeSelf`, `@storeReflection`) | T, own | - | - | - | - | - | - |
| | View full matrix | - | BL | P | - | - | Y | - |
| | View own aggregated result | own, after close | - | - | - | - | - | - |
| **Contribution** | View (`ContributionController@show`) | own row only, after release | BL | P | P | D | Y | - |
| | Recalculate | - | BL | P | - | - | Y | - |
| **Defense** | View (`DefenseController@show`) | T (schedule and verdict; scores after release, no panelist names) | BL | P | P | D | Y | PR if panelist |
| | Schedule, set panel (`@schedule`) | - | - | P | - | - | Y | - |
| | Score (`@score`) | - | panelist only | panelist only | panelist only | - | Y | panelist only |
| | Enter score for passive partner | - | - | P | - | - | Y | - |
| | Set verdict (`@verdict`) | - | - | P | - | - | - | - |
| **Expo** | View (`ExpoController@show`) | T | BL | P | P | D | Y | PR |
| | Visitor feedback (`@feedback`) | E, not own team | BL | P | P | D | Y | - |
| | Industry feedback (`@industryFeedback`) | - | - | P (on behalf) | - | - | Y | PR |
| **Teaching evaluation** | View form, submit (`TeachingEvaluationController@index`, `@storeBlock`, `@storeLecturer`) | E, lecturer must be BL of that block | - | - | - | - | - | - |
| | View results | - | own, aggregated | P | P | D | Y | - |
| **Survey** (PRD-13) | Fill own survey | E, own | BL, own | - | - | - | - | - |
| | Manage templates, attach to block | - | - | P | P | - | Y | - |
| | View aggregated results | - | BL, student results of own block after close | P | P | D | Y | - |
| | Waive an obligation | - | - | P | - | - | Y | - |
| **Analytics** | Block (`AnalyticsController@block`) | - | BL | P | P | D | Y | - |
| | Program (`@program`) | - | - | P | P | D | Y | - |
| | Department (`@department`) | - | - | - | - | D | Y | - |
| | Lecturer activity report | - | own | P | P | D | Y | - |
| **OBE report** | View (`ObeReportController@show`) | - | BL | P | P | D | Y | - |
| | Generate (`@generate`) | - | - | P | P | - | Y | - |
| | Finalize (`@finalize`) | - | - | - | P | - | - | - |
| **Reports** | Index, grades export, OBE PDF (`ReportController@index`, `@grades`, `@obePdf`) | - | BL | P | P | D | Y | - |
| | Logbook export (`@logbook`) | - | BL | P | P | D | Y | - |
| **Showcase curation** | Publish, feature, unfeature (`ShowcaseCurationController@publish`, `@feature`, `@unfeature`) | - | - | P | P | - | Y | - |
| | Moderation queue, approve or reject comment (`@pending`, `@approveComment`, `@rejectComment`) | - | - | P | P | - | Y | - |
| **Public showcase** | View home, browse, project | public | public | public | public | public | public | public |
| | Clap (`ClapController@store`) | public, throttled (PRD-03) | | | | | | |
| | Comment (`CommentController@store`) | any logged-in user, moderated | Y | Y | Y | Y | Y | Y |
| **Approvals** | List (`ApprovalController@index`) | - | coordinator lecturer | P | - | - | - | - |
| **Audit log** | View (`AuditLogController@index`) | - | - | - | - | - | Y | - |
| **Settings** | View, update (`Admin/SettingsController`) | - | - | - | - | - | Y | - |
| **Self-scoped** | Profile, notifications, semester switch, dashboard | own | own | own | own | own | own | own |

Confirmed by the owner: logbook verification, gate decisions and deliverable review by any block lecturer; grading by the course lecturer only; kaprodi and kajur read-only on team work; blocks and project approval belong to the coordinator, not the kaprodi (D70); only kaprodi finalizes an OBE report; only a coordinator opens and closes milestones and sets a defense verdict; partner and expo scores never affect grades. What a student sees of others in the block: own team in full; teammates' name, avatar and NIM (no phone or email); other teams' names and project titles only.

## Acceptance criteria

- `app/Policies/` (later `app/Modules/*/Policies/`) contains a policy for Block, Project, ProjectProposal, Team, Task, Milestone, MilestoneGate, MilestoneFeedback, Consultation, Logbook, Deliverable, OriginalityCheck, Rubric, Assessment, PeerAssessment, Contribution, Defense, Expo, TeachingEvaluation, ObeReport, Report, Analytics, Showcase, AuditLog and Setting (AUTH-1).
- The route-coverage test passes and fails when a new unprotected route is added (AUTH-2).
- `php artisan route:list` shows `role:` middleware on every staff and admin route (AUTH-3).
- For every `Y`-with-scope cell in the matrix that corresponds to an existing route there is a test asserting 403 for (a) a role marked `-` and (b) the right role outside the scope (other team, other block, other program) (AUTH-9 to AUTH-14).
- Named regression tests exist and pass: a student cannot accept a deliverable; a student cannot review a logbook; a student cannot set a defense verdict or score; a student cannot create or update a rubric; a role-less user cannot import students; a student cannot read another team's assessments or contributions; a non-admin cannot read the audit log; a lecturer of block A cannot review a logbook in block B; a student cannot add a logbook review; a lecturer cannot edit another lecturer's review.
- Requests with a `{milestone}` that does not belong to `{team}`'s block return 404 (AUTH-4).
- Inertia responses for Team, Block, Deliverable and Logbook pages include a `can` object, asserted in tests (AUTH-7).
- The 200 existing tests still pass, updated only where they relied on missing authorization.

## Technical approach

1. **Scope helpers.** One class, `App\Support\Access\Scope` (moves to `Platform` in PRD-05), with `isBlockLecturer(User, PblBlock)`, `isCourseLecturer(User, BlockCourse)`, `isTeamMember(User, Team)`, `isTeamLeader(User, Team)`, `isEnrolled(User, PblBlock)`, `coordinates(User, PblBlock)`, `oversees(User, PblBlock)` (kaprodi and kajur), `partnerOf(User, Project)`. Results are memoized per request.
2. **User scope data.** Coordinator, kaprodi and kajur need a link to a study program or department. The `users` table has neither (verified in the migration), so a migration adds nullable `study_program_id` and `department_id`, set in the seeder and editable by an admin. Block-level coordination already has data: `pbl_blocks.coordinator_id` and `block_lecturers.is_coordinator`.
3. **Policies.** One class per aggregate, methods named after the matrix actions. Registered by auto-discovery now; by module providers after PRD-05.
4. **Admin.** No `Gate::before`. A shared `isAcademicDecision` list of abilities is denied for admin in a policy base class; read and platform abilities are granted explicitly.
5. **Controllers.** Add `Gate::authorize()` as the first line of each action. Replace role checks in the four FormRequests with `$this->user()->can(...)`.
6. **Routes.** Split `routes/web.php` into groups: public, authenticated (all roles), staff, admin. Add `scopeBindings()` on nested routes. Rename `{pblBlock}` to `{block}` (PRD-00b).
7. **`can` props.** A small helper `abilities($model, [...])` used by controllers; shared layout abilities (menu visibility) go through `HandleInertiaRequests`.
8. **Partner role.** Migration adding the role through the reference seeder; a `partners` table and the project link are delivered by PRD-11, so partner columns in the matrix are implemented as denied until then.
9. **Tests.** `tests/Feature/Authorization/<Aggregate>AuthorizationTest.php` driven by datasets (role, scope, expected status), plus `RouteCoverageTest`.

Order of work inside this PRD, by severity: Defense, Deliverable, Logbook, Rubric, Student import; then Milestone, Team, Task, OBE report, Block clone, Showcase curation, Consultation; then all read actions.

## Affected files

- New: `app/Policies/*.php`, `app/Support/Access/Scope.php`, `tests/Feature/Authorization/*`
- `routes/web.php`
- Every controller in `app/Http/Controllers/` except `Auth/*`
- `app/Http/Requests/StoreBlockRequest.php`, `EnrollStudentsRequest.php`, `ApproveProposalRequest.php`, `StoreProjectRequest.php`
- `app/Services/GradingService.php`, `TeamService.php`, `MilestoneService.php`, `LogbookService.php`, `PeerAssessmentService.php`
- `app/Models/User.php` (role helpers; `isStaff()` and `isApprover()` reviewed)
- `app/Http/Middleware/HandleInertiaRequests.php`
- A migration for `users.study_program_id` and `users.department_id`
- Vue pages that render action buttons (consume `can`)

## Risks and mitigations

| Risk | Mitigation |
|---|---|
| Rules lock legitimate users out. | Matrix reviewed by the owner before implementation; demo seed (PRD-12) has every role; manual walk-through per role. |
| Existing tests assume open access and fail in bulk. | Fix by giving test users the right role and scope through factory states (`User::factory()->lecturerOf($block)`). |
| Per-request scope queries slow list pages. | Memoized helpers; list queries filter by scope in SQL (query scopes `visibleTo($user)`) instead of per-row policy calls. |
| Policies are written against the flat namespace, then moved. | Policies depend only on models and `Scope`; PRD-05 moves them with their module. |
| Hidden UI plus missing server check gives false confidence. | Server-side tests are the acceptance gate; `can` props are derived from the same policies. |

## Dependencies

- PRD-00 for the process rules.
- PRD-01 for a green baseline.
- PRD-11 for partner data; PRD-13 for the obligation hook.

## Superseded rows

PRD-16 (decisions D62 to D66) narrows this matrix and takes precedence: logbook content and the logbook export are for the author and block lecturers only; program coordinator has no deliverable review, verdict or individual results; the verdict belongs to the block coordinator lecturer; grade export for coordinator and heads is allowed only for completed blocks.

## Decisions

Taken by the owner on 2026-12-31 (see `DECISIONS.md` for the full list).

- Admin manages the platform and reads everything, with no academic decision powers and no global bypass.
- A block's coordinator lecturer has program-coordinator powers for that block only.
- `users.study_program_id` (kaprodi, program coordinator) and `users.department_id` (kajur) are added; one value each.
- Deliverable accept, reject and revision: any block lecturer. Grading: lecturer of the rubric's course in that block (`block_lecturers.course_id`).
- Defense verdict by a coordinator; no panel chair.
- Showcase comments require login; claps stay anonymous and throttled.
- After a team is active, only a block lecturer or coordinator changes membership, with a logged reason.
- Logbook review replaces verify and reject: any block lecturer adds a review; only its author edits it or closes its revision request; a coordinator closes stale requests and reopens weeks; teammates, the leader included, see weekly status only (PRD-14).

## Open questions

1. (Decided: any block lecturer reviews deliverables; only the course lecturer grades.)
2. (Decided: read only, except kaprodi's project approval, block setup and OBE finalization.)
3. (Decided: kaprodi.)
4. (Decided: no. Admin takes no academic decision.)
5. (Decided: other teams' names and project titles only.)
6. (Decided: no; lecturer or coordinator only, with a logged reason.)
7. (Decided: no.)
8. (Decided: exactly one each.) Coordinator, kaprodi and kajur are not linked to a program or department today (verified). Does each hold exactly one, or can a person head several? (Assumed: one; columns on `users`.)
9. (Decided: no panel chair; a coordinator sets the verdict.)

## Out of scope

- Login, registration and account linking (PRD-03).
- Hiding personal fields in serialized users (PRD-03).
- Building partner accounts and flows (PRD-11).
