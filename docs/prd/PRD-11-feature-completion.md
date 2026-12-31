# PRD-11: Feature completion for the agreed PBL process

Status: Draft
Date: 2026-12-31
Depends on: PRD-00-pbl-process.md, PRD-02-authorization.md, PRD-03-account-security-and-data-exposure.md, PRD-04-platform-hardening.md, PRD-05-modular-monolith.md
Related: PRD-07-navigation-and-shell.md, PRD-09-page-migration.md, PRD-12-demo-seed-data.md, PRD-13-milestone-surveys-and-360.md, docs/audit/2026-12-architecture.md, docs/audit/2026-12-security.md

## Problem

Several steps of the agreed process (PRD-00) are modeled in the database but cannot be performed by real users, and some agreed rules have no implementation (confirmed by reading unless marked):

- **Git evidence.** `Repository` and `GitIdentity` rows are created only by the seeder and tests; there is no HTTP path. Commit verification in `app/Services/EvidenceVerifier.php:33-44` therefore always fails for real teams. `Commit` is not used outside the models. `app/Services/Git/GitHubProvider.php:12-22` takes owner and repository from the last two URL segments without validating the host, and has no timeout.
- **Deliverable files.** `DeliverableService::submit` accepts files (`app/Services/DeliverableService.php:48`) but `app/Http/Controllers/DeliverableController.php:41-56` never passes any. Media collections are on the `public` disk (`app/Models/Deliverable.php:30`, `app/Models/DeliverableVersion.php:26`), so uploads would be world-readable once wired.
- **Originality.** `OriginalityProvider` is bound to `FakeOriginalityProvider` in every environment (`app/Providers/AppServiceProvider.php:22`), and the contract takes and returns Eloquent models.
- **Industry partner.** The process includes partners who propose problems, give feedback and score; there is no partner entity or role. Expo "industry" feedback can be posted by any logged-in user (`app/Http/Controllers/ExpoController.php:23,41`).
- **Team formation.** Only direct creation and lecturer assignment exist; there is no invitation flow, and a user can create a team in a block without being enrolled (`app/Services/TeamService.php:16`).
- **Block configuration.** Formation mode, team size limits, consultation minimum and closing events are not configurable; defense and expo are always available.
- **Lecturer activity.** The owner wants to see which lecturers contribute during the process; no such report exists.
- **Admin.** An admin has no dashboard (`resources/js/Pages/Dashboard.vue:27,439-449`).

## Goals

- Every mandatory evidence path of the process works end to end for real users.
- Industry partners participate either directly or through the coordinator, with the source of each entry visible.
- Blocks are configured to the way each program runs PBL.
- Coordinators and heads can see lecturer contribution per block.

## Non-goals

- Milestone surveys and mandatory 360 (PRD-13).
- Curriculum management (PRD-10).
- Git providers other than GitHub (the contract stays provider-neutral).
- Changing the contribution-factor or grading formulas.
- Payment, contracts or legal agreements with partners.

## Users and roles affected

Student, lecturer, program_coordinator, kaprodi, kajur, admin and the new industry partner (active or passive).

## Requirements

### A. Repository and git identity

- FEAT-1: A team leader can link exactly one repository to the team by URL, default branch and an optional access token; the URL must be `https://github.com/<owner>/<repo>` with owner and repository matching GitHub's allowed characters.
- FEAT-2: The access token is stored with Laravel's `encrypted` cast, is listed in the model's `$hidden`, and is never sent to the browser or written to logs.
- FEAT-3: On linking, the system verifies access by calling the provider and shows a clear error if the repository is unreachable.
- FEAT-4: Each student can register one or more git identities (username and commit email) on their profile; an identity email can belong to only one user.
- FEAT-5: A scheduled job synchronizes commits of each linked repository of running blocks into `commits`, attributing each commit to a team member by registered identity; unattributed commits are listed for the team to resolve.
- FEAT-6: Logbook evidence of type commit, attached to a daily activity entry (PRD-14), is verified against synchronized commits; verification runs in a queued job, not inside the logbook submission request.
- FEAT-7: Provider calls use a timeout and handle rate limiting with retry and backoff.
- FEAT-8: The team hub Overview shows repository status, last synchronization time and commit counts per member; lecturers of the block see the same.
- FEAT-9: When a block requires git evidence (FEAT-37), a team without a linked repository is flagged on the team hub, the lecturer queue and the coordinator dashboard.

### B. Deliverable files

- FEAT-10: A team member can attach one or more files when submitting a deliverable or a new version, subject to per-deliverable-template allowed types and a size limit (default: pdf, docx, pptx, xlsx, zip, png, jpg, mp4 link as URL; 25 MB per file).
- FEAT-11: Deliverable media are stored on a private disk; no deliverable file is reachable under `/storage`.
- FEAT-12: Files are downloaded only through a route that authorizes with `DeliverablePolicy@view` and serves the file with a safe `Content-Disposition` and `X-Content-Type-Options: nosniff`.
- FEAT-13: Each version keeps its own files; earlier versions remain downloadable by authorized users.
- FEAT-14: A milestone gate cannot be passed for a team while a required deliverable of that milestone has no accepted version.

### C. Originality

- FEAT-15: `OriginalityProvider` accepts and returns plain data objects (`OriginalityRequest`, `OriginalityResult`), with no Eloquent model in its signature.
- FEAT-16: The provider binding is chosen by configuration (`ORIGINALITY_DRIVER`), and the fake provider cannot be selected when `APP_ENV=production`; with no provider configured the feature is hidden and deliverable review states "originality check not configured".
- FEAT-17: Originality checks are submitted and polled by queued jobs, and the reviewer sees status, similarity score and an `https:` report link.
- FEAT-18: At least one real provider adapter is implemented once the owner selects the service (open question 1).

### D. Industry partner

- FEAT-19: A `Partner` organization record has name, sector, contact person, contact email, contact phone and a mode of `active` or `passive`.
- FEAT-19a: A migration creates passive `Partner` records from the existing free-text columns `project_proposals.industry_partner`, `mentor_name` and `mentor_contact`, links them to their projects, and keeps the old columns until the new screens are verified.
- FEAT-19b: `projects.mentor_id` is dropped; the process has no lecturer mentor.
- FEAT-20: A coordinator can create and edit partners and convert a passive partner to active by sending an invitation.
- FEAT-21: An active partner contact has a user account with the role `industry_partner`, created only by coordinator invitation (signed, expiring link; the invitee sets a password or signs in with Google).
- FEAT-22: A project can be linked to at most one partner.
- FEAT-23: Every record a partner can produce (project brief, milestone feedback, defense score, expo assessment) stores `partner_id`, `author_id` and `entered_by_id`; when a coordinator enters it on behalf of the partner, `entered_by_id` is the coordinator and the UI labels it "entered by <name> on behalf of <partner>".
- FEAT-24: An active partner can submit a project brief for a block they were invited to; a coordinator can enter a brief on behalf of any partner.
- FEAT-25: A partner brief follows the same approval flow as other proposals and requires coordinator approval before teams can take it.
- FEAT-26: An active partner can read, for projects linked to their organization only: team name, member display names, milestone status and accepted deliverables with their files.
- FEAT-27: A partner cannot see grades, logbooks, peer assessments, contribution factors, survey responses, or contact details of students.
- FEAT-28: An active partner can give feedback on accepted deliverables of their projects; partner feedback is shown to the team and lecturers and has no effect on gates or grades.
- FEAT-29: A partner assigned to a defense or expo can submit scores with the partner rubric; partner scores are shown as feedback and never enter any grade calculation.

### E. Team self-formation

- FEAT-30: In a block with formation mode `self`, an enrolled student without a team can create a team and becomes its leader.
- FEAT-31: A leader can invite enrolled students of the same block who have no team; an invitee can accept or decline; a student can hold several pending invitations but belong to one team per block.
- FEAT-32: A team cannot exceed the block's maximum size, cannot be confirmed below the minimum size, and becomes `active` when a lecturer or coordinator of the block confirms it or, if the block allows auto-confirmation, when the minimum size is reached and the leader finalizes.
- FEAT-33: Formation closes at a block-configured date; afterwards the coordinator places remaining students.
- FEAT-34: In a block with formation mode `assigned`, only lecturers and coordinators of the block create teams and place members; students cannot create teams or send invitations.
- FEAT-35: Creating or joining a team requires enrollment in the block in both modes.
- FEAT-36: A member can leave and a leader can remove a member only while the team is `forming`; afterwards changes require a lecturer or coordinator and are logged.

### F. Block configuration

- FEAT-37: A block has the settings: `formation_mode` (`assigned`, `self`), `team_min_size`, `team_max_size`, `formation_deadline`, `auto_confirm_teams`, `min_consultations`, `require_git_evidence`, `closing_events` (`defense`, `expo`, or both), `partner_scoring_enabled`. Expo ratings and partner scores are feedback only, so no weight settings exist.
- FEAT-37a: The block settings replace today's scattered values: `teams.join_mode` (`open`, `lecturer_assign`) and `teams.max_members` are derived from the block and removed from team-level editing; `projects.max_team_size` may only narrow the block limit; a migration sets each block's `formation_mode` from its teams' current `join_mode`.
- FEAT-38: Settings are edited by the block's coordinator on the block hub Overview; `formation_mode` and size limits lock once any team is `active`, and `closing_events` locks once a defense or expo record exists.
- FEAT-39: When `closing_events` excludes defense or expo, the corresponding routes return 404 for that block and the tab is hidden.
- FEAT-40: A team that has fewer recorded held consultations than `min_consultations` is flagged on the team hub and lecturer queue, and the final milestone gate shows the shortfall as an unmet requirement.
- FEAT-41: Block clone copies all settings.

### G. Lecturer activity insight

- FEAT-42: The following lecturer actions are recorded as activity events with actor, block, team where applicable and timestamp: logbook reviewed (each review of a weekly logbook, with or without decision, together with the per-week state on time, late or missed; PRD-14 LOG-27b), deliverable accepted, rejected or sent for revision, milestone feedback given, gate decided, consultation held, assessment graded, defense score submitted, expo assessment submitted, milestone survey completed.
- FEAT-43: A report per block lists each lecturer of the block with counts per action type, the median response time from submission to lecturer action for logbooks and deliverables, and the date of last activity.
- FEAT-44: The report is visible to program_coordinator, kaprodi and kajur within their scope; a lecturer sees only their own row; students and partners cannot access it.
- FEAT-45: The report can be filtered by term, block and date range and exported to Excel with formula-injection-safe cells.
- FEAT-46: The report is computed from recorded events, not by scanning domain tables at request time.

### H. Admin dashboard

- FEAT-47: An admin sees a dashboard with staff accounts that are incomplete (no program or department) or have never signed in, settings status (SIAKAD login, originality provider, mail), failed queued jobs, time of the last reminder dispatcher run (PRD-15), last student import result and recent audit-log events.
- FEAT-48: An admin-only user never sees the "No role assigned" message.

## Acceptance criteria

- A seeded team leader links a repository, two members register identities, the sync job stores commits attributed to them, and a logbook commit evidence becomes verified without a provider call in the web request (FEAT-1 to FEAT-8).
- Linking `https://example.com/a/b` or a URL with path traversal characters is rejected (FEAT-1).
- A serialized `Repository` contains no token; no log line contains it (FEAT-2).
- A student uploads a PDF as a deliverable; an anonymous request and a request by a student of another team for the file both fail; the block lecturer can download it (FEAT-10 to FEAT-13).
- Closing a gate with a required deliverable not accepted is refused with the missing item named (FEAT-14).
- An architecture test asserts `OriginalityProvider` signatures reference no `Illuminate\Database\Eloquent\Model` subtype; booting with the fake driver in production throws (FEAT-15, FEAT-16).
- A coordinator creates a passive partner, enters a brief and feedback on its behalf, and the UI shows "entered by" attribution; converting to active sends an invitation that creates an `industry_partner` user (FEAT-19 to FEAT-25).
- Authorization tests prove a partner cannot open grades, logbooks, 360 results, survey results or another partner's projects (FEAT-26, FEAT-27).
- In a `self` block, a student creates a team, invites two students, one accepts and one declines; exceeding the maximum size is refused; in an `assigned` block the same requests return 403 (FEAT-30 to FEAT-36).
- An unenrolled user cannot create or join a team (FEAT-35).
- A block configured with `closing_events = expo` returns 404 for its defense routes and shows no Defense tab (FEAT-39).
- The lecturer activity report on the demo seed shows uneven activity matching seeded events; a lecturer sees one row; a student gets 403 (FEAT-42 to FEAT-44).
- An admin logs in and sees the admin dashboard (FEAT-47, FEAT-48).
- Every new write action has authorization tests for wrong role and wrong scope, and every new page meets the definition of done of PRD-09.

## Technical approach

- **Modules (PRD-05).** Logbook: repository, identities, commits, sync job. Submissions: files, originality. Identity: `industry_partner` role, invitations. Teams: `Partner`, project link, invitations, formation rules. PblCycle: block settings. Reporting: lecturer activity. Platform: admin dashboard.
- **Git.** `GitProvider` gains `verifyAccess(RepositoryRef)` and `listCommits(RepositoryRef, since)` using plain data objects; `GitHubProvider` validates host and segments, sets timeouts, uses conditional requests. `SyncRepositoryCommits` job is scheduled hourly for running blocks and dispatched on link. `EvidenceVerifier` reads the `commits` table.
- **Files.** Change media collections to a `deliverables` private disk; add `DeliverableFileController@download`; existing media (none expected, uploads were never wired) are migrated by a command if present.
- **Originality.** Config `config/originality.php`; `OriginalityManager` resolves drivers; jobs `SubmitOriginalityCheck` and `PollOriginalityCheck`.
- **Partner.** Tables `partners`, `partner_user`, `partner_invitations`; `projects.partner_id`; columns `partner_id` and `entered_by_id` on proposals, milestone feedback, defense scores and expo feedback. A `PartnerContext` policy helper centralizes "projects of my organization".
- **Formation.** Table `team_invitations` (team, invitee, status, expires); `TeamFormationService` enforces mode, enrollment, size and deadline; existing `TeamService::create` and `assignMember` route through it.
- **Block settings.** Typed columns on `pbl_blocks` (not a JSON blob) with a `BlockSettings` value object; `BlockCloneService` copies them; route middleware or policy checks `closing_events`.
- **Lecturer activity.** Domain events (`LogbookVerified`, `DeliverableReviewed`, and so on) dispatched by services; a listener in Reporting writes `lecturer_activity_events` (lecturer, block, team, type, subject, occurred_at, response_seconds). Report queries aggregate this table.
- **Admin dashboard.** Query class in Platform reading contracts of Identity and the queue's failed-jobs table.

## Affected files

Current locations (they move with PRD-05):

- `app/Models/Repository.php`, `GitIdentity.php`, `Commit.php`, `app/Contracts/GitProvider.php`, `app/Services/Git/GitHubProvider.php`, `FakeGitProvider.php`, `app/Services/EvidenceVerifier.php`, `app/Services/LogbookService.php:66`
- `app/Models/Deliverable.php:30`, `DeliverableVersion.php:26`, `app/Services/DeliverableService.php:48`, `app/Http/Controllers/DeliverableController.php:41-56`, `config/filesystems.php`, `config/media-library.php`
- `app/Contracts/OriginalityProvider.php`, `app/Services/Originality/*`, `app/Services/OriginalityService.php`, `app/Providers/AppServiceProvider.php:22`, `app/Http/Controllers/OriginalityController.php`
- `app/Services/TeamService.php:16,62,94-98`, `app/Http/Controllers/TeamController.php`, `app/Services/ProposalService.php`, `app/Http/Controllers/ProjectController.php`
- `app/Models/PblBlock.php`, `app/Services/PblBlockService.php`, `app/Services/BlockCloneService.php`, `app/Http/Controllers/DefenseController.php`, `ExpoController.php`, `app/Services/DefenseService.php`, `ExpoService.php`, `MilestoneService.php`, `ConsultationService.php`
- `app/Http/Controllers/DashboardController.php`, `routes/web.php`, `routes/console.php` (schedule)
- New: partner, invitation, block-settings, activity-event and commit-sync classes, migrations, factories, policies, pages under `resources/js/Pages/`
- `.env.example` (`ORIGINALITY_DRIVER`, `GITHUB_*` if an app token is used)

## Risks and mitigations

| Risk | Mitigation |
|---|---|
| Team tokens with broad scope are stored | Request fine-grained read-only tokens; document required scope; encrypted cast; consider a GitHub App later (open question 2) |
| Commit author email is spoofable | Treat commits as supporting evidence; show unattributed and suspicious patterns; do not let commit count alone change grades |
| Partner accounts widen the attack surface | Invitation-only, least-privilege policies, dedicated authorization tests, no student contact data in partner payloads |
| "On behalf of" entries are disputed | `entered_by_id` and activity log on every such record; UI always shows attribution |
| Lecturer activity read as surveillance | Report shows counts and response times only, limited to coordinators and heads, lecturer sees own data; purpose stated on the page |
| Queue becomes a requirement | Document a queue worker and scheduler in deployment; jobs are idempotent; UI shows "pending" states |
| Block settings change mid-run | Locks in FEAT-38 |

## Dependencies

- PRD-02 policies and PRD-03 user whitelisting must exist before partner access is built.
- PRD-04 private-disk and URL-validation rules.
- PRD-05 module boundaries and events.
- A queue worker and scheduler in every environment.

## Decisions

Taken by the owner on 2026-12-31 (see `DECISIONS.md` for the full list).

- Expo and partner scores are feedback only; the weight settings are removed.
- `projects.mentor_id` is unused legacy and is dropped; free-text mentor fields on proposals become the partner contact.
- Partners are the only users with email and password login (PRD-03).
- This PRD is not committed work; it is re-decided after phases 0 and 1.

## Open questions

1. Which originality service will Polinema use (Turnitin, iThenticate, Copyleaks, other, or none)?
2. Repository access: per-team personal access token, or one organization-level GitHub App installed by the department?
3. May a team link more than one repository (for example frontend and backend)? This PRD assumes one.
4. (Decided: partner feedback and scores are always advisory.)
5. Default team size limits and whether auto-confirmation is allowed.
6. Does the consultation minimum block the final gate or only raise a warning? This PRD shows it as an unmet requirement that a lecturer can override with a reason.
7. Should expo visitor feedback remain open to any logged-in user, or be limited to invited assessors?
8. From PRD-00: how many missing logbook weeks are tolerated. (Deliverable review is decided: any block lecturer.)

## Out of scope

- GitLab, Bitbucket and self-hosted git.
- Automatic code quality analysis of repositories.
- Partner self-registration and a public partner portal.
- Video hosting for demos (links only).
