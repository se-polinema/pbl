# Security audit, December 2026

Scope: the whole application at commit `f7ef201`. Method: full code reading, then a run of the test suite, a production build, `composer audit`, `npm audit` and targeted probes against an in-memory database.

Evidence levels used below:

- **Run**: reproduced by running code.
- **Read**: read directly in the source; not exercised.
- **Suspected**: plausible, not verified.

Fixes are specified in `docs/prd/PRD-02-authorization.md`, `PRD-03-account-security-and-data-exposure.md` and `PRD-04-platform-hardening.md`.

## Summary

The application has almost no authorization layer. Any logged-in account can read and change nearly everything, and `/register` is open, so anyone on the internet can obtain such an account. Three further problems make this worse: lecturer accounts can be taken over through Google account linking, password hashes are written to an audit log that every user can read, and the public showcase exposes students' personal data without login.

## Top 10

| # | Finding | Severity | Evidence |
|---|---|---|---|
| 1 | No policies, gates or role middleware; role checks exist in a handful of places and none are scoped to a block or team | Critical | Read |
| 2 | Lecturer account takeover: open registration plus Google link-by-email | Critical | Read |
| 3 | Password hashes stored in `activity_log`, which any logged-in user can read | Critical | Run |
| 4 | Grading integrity: students can set defense verdicts, accept deliverables, verify logbooks, rewrite rubrics | Critical | Read |
| 5 | Student import open to any user; mass account creation and mass enrollment | Critical | Read |
| 6 | Public showcase leaks team members' email, NIM, phone and `google_id` | High | Read |
| 7 | Reports, exports, analytics, grades and contributions readable by any user; Excel formula injection | High | Read |
| 8 | Vulnerable dependencies, including a critical framework advisory and a critical Vite dev-server advisory while the dev server binds to all interfaces | High | Run |
| 9 | Demo accounts with hard-coded passwords (including admin) seeded in every environment; Postgres and Adminer published on all interfaces | High | Read |
| 10 | `trustProxies('*')`, weak login throttling, SKKM response bodies in logs, no security headers | High to Medium | Read |

## 1. Authorization

### Structure

- `app/Policies/` does not exist. There are no `Gate::` definitions, no `$this->authorize()` calls and no `role:` or `can:` middleware in `routes/web.php`.
- The only checks in the application:
  - `StoreBlockRequest:15`, `EnrollStudentsRequest:15` (staff roles), `ApproveProposalRequest:15` (lecturer and above), `StoreProjectRequest:15` (any role).
  - `Admin/SettingsController.php:16,26` (`isAdmin()`).
  - Role checks in `GradingService:43`, `TeamService:94`, `MilestoneService:62,78,168`.
  - Membership checks in `LogbookService:15`, `PeerAssessmentService:46,81`, `MilestoneService:154`.
- Every role check is global. Nothing scopes a lecturer to their block or a student to their team.
- `/register` (`routes/auth.php:15-18`) creates a role-less user who is logged in at once (`RegisteredUserController.php:40-48`).
- `User` does not implement `MustVerifyEmail` (`User.php:5` is commented out), so the `verified` middleware on `/dashboard` has no effect.
- The `admin` prefix group at `routes/web.php:211` has no middleware; a future admin route is unprotected by default.

### Routes without authentication

- `routes/web.php:36-37`: Google redirect and callback (expected; missing `guest` and `throttle`).
- `routes/web.php:44-46`: public showcase pages (expected).
- `routes/web.php:47-48`: `POST /showcase/{project}/clap` and `POST /showcase/{project}/comments`, unauthenticated writes with no throttle.

### Mutating actions open to any logged-in user (Read)

| Severity | Location | Action |
|---|---|---|
| Critical | `DefenseController.php:32,51,75` | Schedule a defense, submit panel scores, set the verdict for any team |
| Critical | `DeliverableController.php:58,67,74` | Accept, reject or request revision on any deliverable, including one's own |
| Critical | `LogbookController.php:67,73` | Verify or reject any logbook, including one's own |
| Critical | `RubricController.php:20,47` | Create or rewrite rubrics for any block |
| Critical | `StudentImportController.php:22` | Bulk-create accounts; with `class_name`, enroll every not-yet-enrolled SIAKAD user into the block (lines 38-47) |
| High | `MilestoneController.php:41,52` | Open or close any milestone |
| High | `MilestoneController.php:89` | Toggle checklist items for any team (`team_id` from the body) |
| High | `MilestoneController.php:99` | Post lecturer feedback on any team |
| High | `TeamController.php:54,117,128,141` | Create a team in any block without enrollment; remove any member; assign a project; transfer leadership |
| High | `TaskController.php:35,58,73,89,106` | Create, edit, move or delete tasks on any team's board |
| High | `ObeReportController.php:23,38` | Generate or finalize OBE reports |
| High | `BlockCloneController.php:14` | Clone any block |
| High | `ShowcaseCurationController.php:15,32,45,64,70` | Publish, feature, approve or reject comments |
| High | `ConsultationController.php:28,42,56` | Create a consultation as lecturer, mark held, cancel |
| Medium | `LogbookController.php:47,61` | Add evidence to or submit another student's logbook |
| Medium | `OriginalityController.php:24,36` | Submit or poll checks for any team; `{check}` not scoped to `{team}` |
| Medium | `ExpoController.php:23,41` | Unlimited visitor or industry feedback, including on one's own team |
| Medium | `TeachingEvaluationController.php:28,47` | Evaluate any lecturer or block without enrollment |
| Medium | `PeerAssessmentController.php:41-90` | `{milestone}` not scoped to the team on `index` |
| Medium | `TaskController.php:44,65` | Any user id accepted as assignee; `TaskService::assign()` and its membership check are never called |

### Read actions open to any logged-in user (Read)

| Severity | Location | Data |
|---|---|---|
| High | `AuditLogController.php:11` | Entire activity log with causer and subject models |
| High | `AssessmentController.php:38,50`, `ContributionController.php:17` | Any team's grades, feedback, contribution factors, individual grades |
| High | `ReportController.php:28,35,42` | Grade and logbook Excel, OBE PDF for any block or team |
| High | `AnalyticsController.php:15,23,31` | Block, program and department analytics |
| Medium | Deliverable, Logbook, Consultation, Defense, Originality, Task, Milestone index and show actions | Any team's work, defense scores with panelist identities, consultation notes |
| Medium | `BlockController.php:55` | Full enrollment list with complete user objects |
| Medium | `TeamController.php:22,67`, `ProjectController.php:19,55` | All teams and projects with related user objects |
| Medium | `ShowcaseCurationController.php:51` | Moderation queue |
| Low | `BlockController.php:36` | Create form lists all lecturers with NIP |

Correctly scoped to the current user: `NotificationController`, `ProfileController`, `SemesterController`, `ProjectFollowController`.

## 2. Accounts and authentication

| Severity | Evidence | Location | Finding |
|---|---|---|---|
| Critical | Read | `Auth/GoogleController.php:31-33,46-56`, `RegisteredUserController.php:36-48` | An attacker registers a lecturer's `@polinema.ac.id` address with their own password (no verification). When the lecturer later signs in with Google, the callback links to the attacker's row and marks it verified; the attacker's password still works. |
| High | Read | `routes/auth.php:15-18` | Open self-registration, no domain restriction, no verification, no role |
| Medium | Read | `Auth/GoogleController.php:26,45` | Every `@polinema.ac.id` Google account becomes `lecturer`; string-suffix check only; `hd` claim and `email_verified` not checked |
| Medium | Read | `Auth/SiakadLoginController.php:33-35,49` | Rate limit keyed on NIM only: lock-out of a known NIM by anyone, unlimited spraying across NIMs; routes at `web.php:40-41` have no `throttle` |
| Medium | Read | `Services/Siakad/HttpSiakadClient.php:27-32` | `Log::debug` writes the username and full upstream response body on every login; `LOG_LEVEL` defaults to `debug` |
| Low | Read | `Auth/GoogleController.php:58` | `remember: true` forced for staff |
| Low | Read | `Console/Commands/SiakadTestCommand.php:28,37` | `--endpoint` posts real credentials to an arbitrary URL and dumps the response |

Checked and fine: OAuth state check is on; TLS verification is on in both HTTP clients; the SKKM password is neither stored nor logged and uses `#[\SensitiveParameter]`; email login regenerates the session and throttles on email plus IP; `Auth::login()` regenerates the session id for the Google and SIAKAD paths (`SessionGuard.php:588`, verified).

## 3. Data exposure

| Severity | Evidence | Location | Finding |
|---|---|---|---|
| Critical | Run | `app/Models/User.php:40` | `logFillable()` with `password` in `$fillable`: creating a user writes the bcrypt hash into the `activity_log` row. Combined with the open audit log, any user can collect hashes. |
| High | Read | `Showcase/ShowcaseController.php:34-48` | Public page receives `teams.users` whole: email, NIM, phone, `google_id` of every team member |
| Medium | Read | `HandleInertiaRequests.php:34-56` | `auth.user` is the full model (email, nim, nip, phone, google_id, auth_provider, timestamps) |
| Medium | Read | `User.php:28` | `$hidden` is only `password` and `remember_token`, so every serialized relation to a user carries the fields above |
| Low | Read | `app.blade.php:25` | Ziggy publishes the complete route table, including admin routes, to anonymous visitors |
| Low | Read | `Repository.php:14` | `token_encrypted` has no `encrypted` cast and is not hidden; the ciphertext leaks if repositories are ever eager-loaded to the client |

## 4. Input handling

- No `$guarded = []`, no `$request->all()` passed straight to `create` or `update`.
- Low: `$request->all()` handed to services at `DefenseController.php:42` and `ExpoController.php:32,52`; services pick explicit keys.
- Low: unvalidated array shapes stored at `ExpoController.php:46` (`responses`) and `RubricController.php:25,51` (`definition`).
- Low: `User::$fillable` includes `google_id`, `auth_provider`, `nim`, `nip`; status-like fields are fillable on `Logbook`, `Deliverable`, `Defense`, `MilestoneGate`, `Project`, `ObeReport`. No current path feeds them from the request.
- SQL: no `DB::raw`, `whereRaw` or `orderByRaw`. Showcase sort uses a whitelist (`ShowcaseService.php:175-180`). `AuditLogController.php:20` builds an unescaped `LIKE` (wildcards only, still bound).
- `v-html`: 8 uses, all for paginator labels generated by Laravel.
- Medium: `resources/js/Pages/Originality/Show.vue:50` binds `report_url` to `href` with no scheme check.
- Low: `ShowcaseCurationController.php:22` stores any URL as `cover_image_url`, rendered as `img src` and `og:image` on public pages.
- Medium: Excel formula injection. `LogbookReportExport.php:32-38` and `GradeReportExport.php:28` export student-written text and names raw.
- Blade has no unescaped output. dompdf has remote and PHP disabled and a chroot set.

## 5. Files and external services

- Only upload endpoint: `StudentImportController.php:25`, validated `mimes:xlsx,xls,csv|max:5120`.
- `DeliverableController::store` (`:41-56`) never passes files, so deliverable upload is not implemented. Latent Medium: `Deliverable.php:30` and `DeliverableVersion.php:26` target the `public` disk; once wired, submissions would be world-readable.
- No webhooks, no CSRF exemptions.
- Latent Medium: `GitHubProvider.php:12-22` takes owner and repository from the last two URL segments with no host or character validation; no timeout (`:21`); runs inside the logbook submit request.
- Low: `EvidenceVerifier.php:43-44` trusts the commit author email, which is self-declared.

## 6. Configuration and infrastructure

| Severity | Evidence | Location | Finding |
|---|---|---|---|
| High | Read | `bootstrap/app.php:15` | `trustProxies(at: '*')`; forwarded headers are spoofable if the origin is reachable outside the tunnel, defeating IP-based throttles |
| High | Read | `database/seeders/DatabaseSeeder.php:202-228` | Demo accounts for every role including `admin@polinema.ac.id`, literal passwords, no environment gate |
| Medium | Read | `vite.config.js:7,13` | Dev server on `0.0.0.0` with `cors: true`, HMR through the public tunnel host |
| Medium | Read | `docker-compose.yml` | Postgres with a hard-coded password on `5432` and Adminer on `8080`, all interfaces |
| Medium | Read | `config/session.php:172` | `SESSION_SECURE_COOKIE` has no default and is missing from `.env.example` |
| Medium | Read | whole app | No security headers or CSP; inline script in `app.blade.php:14-22`; fonts from a third-party host |
| Low | Read | `.env.example` | `APP_DEBUG=true`, `LOG_LEVEL=debug` as template defaults |
| Low | Read | `AppServiceProvider.php:38-45` | Queries `settings` on every boot and swallows all exceptions |

`.env` is not tracked. `same_site=lax` and `http_only=true` are set.

## 7. Dependencies (Run, 2026-12-31)

`composer audit` against the lock file:

| Package | Advisories |
|---|---|
| `laravel/framework` 13.22.0 | 1 critical (token-based API guard authentication bypass), several high (denial of service through JSON body and numeric validation) and medium (validation bypasses, mass-assignment guard bypass, IP spoofing in TrustProxies) |
| `guzzlehttp/guzzle`, `guzzlehttp/psr7` | 2 high, 4 medium, 3 low (host-check bypass, proxy handling) |
| `egulias/email-validator` | 3 high (SMTP command injection through CRLF, quadratic CPU) |
| `vlucas/phpdotenv` | 1 medium, 2 low |

`npm audit`: 11 vulnerabilities (3 critical, 6 high, 2 moderate).

| Package | Note |
|---|---|
| `vite` 8.0.0 to 8.1.6 | Critical: network-exposed dev server permits remote code execution. Directly relevant, the dev server binds to all interfaces and is reached through a public tunnel. |
| `shell-quote` via `concurrently` | Critical, development only |
| `axios`, `follow-redirects`, `@vue/server-renderer`, `nanoid`, `source-map-js` | High |
| `qs`, `postcss-selector-parser` | Moderate |

Also: `phpoffice/phpspreadsheet` is on the legacy 1.x line (pinned by `maatwebsite/excel` 3.1) and parses untrusted uploads; `laravel/sanctum` is installed and unused; `laravel/breeze` sits in `require`; `package.json` mixes `tailwindcss ^3` with `@tailwindcss/vite ^4`; `lucide-vue-next` is deprecated in favor of `@lucide/vue`.

The token-guard advisory needs checking against this application: no API routes or token guard are configured, so exposure is probably nil, but the upgrade is required regardless.

## Not verified

- Whether students hold `@polinema.ac.id` Google accounts; if so they would receive the lecturer role.
- Whether the origin is reachable outside the Cloudflare tunnel.
- Production values of `APP_DEBUG` and `SESSION_SECURE_COOKIE`.
- Whether any deployed database already holds password hashes in `activity_log`. Any environment that has created users does.
