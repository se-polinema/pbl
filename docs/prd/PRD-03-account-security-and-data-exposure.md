# PRD-03: Account security and data exposure

Status: Draft
Date: 2026-12-31
Depends on: PRD-01-baseline-and-bug-fixes.md
Related: PRD-02-authorization.md, PRD-04-platform-hardening.md, PRD-07-navigation-and-shell.md, PRD-12-demo-seed-data.md, docs/audit/2026-12-security.md

## Problem

Independently of the missing policies (PRD-02), the audit found ways to take over accounts and places where personal data and credentials leak.

| # | Severity | Location | Finding | Evidence |
|---|---|---|---|---|
| S1 | Critical | `app/Http/Controllers/Auth/GoogleController.php:31-33,46-56`, `app/Http/Controllers/Auth/RegisteredUserController.php:36-48`, `routes/auth.php:15-18` | Account takeover. Anyone can register a lecturer's `@polinema.ac.id` address with their own password (no email verification). When the lecturer later signs in with Google, the callback links to that row by email and marks it verified; the attacker's password keeps working. | Confirmed by reading |
| S2 | Critical | `app/Models/User.php:40` | `logFillable()` includes `password`, so the bcrypt hash is written to `activity_log` on user create and update. | Confirmed by run (row contains `password` key and `$2y$` hash) |
| S3 | High | `app/Http/Controllers/AuditLogController.php:11` | The audit log, including the hashes of S2, is readable by any logged-in user. | Confirmed by reading; access rule fixed in PRD-02, data fixed here |
| S4 | High | `routes/auth.php:15-18`, `RegisteredUserController.php:40-48` | Open self-registration: no domain restriction, no verification, no role; the new user is logged in immediately. `User` does not implement `MustVerifyEmail` (`User.php:5` commented out), so `verified` middleware does nothing. | Confirmed by reading |
| S5 | High | `app/Http/Controllers/Showcase/ShowcaseController.php:34-48` | The public project page eager-loads `teams.users` and sends whole user models to anonymous visitors: email, NIM, phone, `google_id`. | Confirmed by reading |
| S6 | Medium | `app/Models/User.php:28` | `$hidden` is only `password` and `remember_token`; every serialized user carries email, `nim`, `nip`, phone, `google_id`, avatar. Affects `BlockController.php:55`, `TeamController.php:22,67`, `ProjectController.php:19,55` and others. | Confirmed by reading |
| S7 | Medium | `app/Http/Middleware/HandleInertiaRequests.php:34-56` | `auth.user` is the full model. Ziggy (`resources/views/app.blade.php:25`) exposes the full route table, including admin routes, to anonymous visitors. | Confirmed by reading |
| S8 | Medium | `GoogleController.php:26,45` | Every `@polinema.ac.id` Google account is auto-created as `lecturer`; the check is a string suffix; the `hd` claim and `email_verified` are not checked. | Confirmed by reading |
| S9 | Medium | `app/Http/Controllers/Auth/SiakadLoginController.php:33-35,49`, `routes/web.php:41-42` | SIAKAD login is rate-limited by NIM only: anyone can lock out a known NIM, and spraying one password across NIMs is unlimited. No `throttle` middleware. | Confirmed by reading |
| S10 | Medium | `app/Services/Siakad/HttpSiakadClient.php:27-32` | `Log::debug` writes the username and the full SKKM response body on every login; `LOG_LEVEL` defaults to `debug`. | Confirmed by reading |
| S11 | Medium | `routes/web.php:48-49` | Unauthenticated POST routes for clap and comment have no throttle. | Confirmed by reading |
| S12 | Critical (with PRD-02) | `app/Http/Controllers/StudentImportController.php:22-47` | Any user can bulk-create accounts and bulk-enroll students. | Confirmed by reading; logic fixed in PRD-01, access in PRD-02, validation here |
| S13 | Low | `GoogleController.php:58` | `remember: true` is forced for staff accounts. | Confirmed by reading |
| S14 | Low | `routes/web.php:37-38` | Google routes lack `guest` and `throttle`. | Confirmed by reading |
| S15 | Low | `app/Console/Commands/SiakadTestCommand.php:28,37` | `--endpoint` posts real credentials to an arbitrary URL and dumps the raw response. | Confirmed by reading |

Dropped after verification: session fixation on Google and SIAKAD login. `Auth::login()` regenerates the session (`vendor/laravel/framework/src/Illuminate/Auth/SessionGuard.php:588`, confirmed by run).

## Goals

- No path lets one person gain access to another person's account.
- No credential material is stored outside the `users.password` column.
- Personal data leaves the server only where a role needs it, field by field.
- Login endpoints resist guessing and lockout abuse.

## Non-goals

- Role and scope rules for actions (PRD-02).
- Headers, proxies, dependencies, infrastructure (PRD-04).
- Multi-factor authentication.

## Users and roles affected

All users. Lecturers are most exposed (S1, S8). Students' personal data is exposed publicly (S5). Admins gain an account-provisioning responsibility.

## Requirements

### Registration and account linking

- SEC-1: The `/register` routes and `RegisteredUserController` are removed; accounts are created only by student import, by an admin, or by partner invitation (PRD-11). Google sign-in never creates an account.
- SEC-1a: Students authenticate only through SIAKAD and staff only through Google. Email and password login exists only for invited industry partners and one break-glass admin; forgot-password, reset and email-verification flows are available to partners only.
- SEC-1b: The break-glass admin is created and has its password reset only by an artisan command (`php artisan admin:create`), never by a seeder outside the local environment and never by email.
- SEC-2: The Google callback finds a user by `google_id` first.
- SEC-3: When no `google_id` match exists, the callback links to an existing row by email only if that row was pre-created by an admin, holds a staff role and has a null password; otherwise it refuses with an error telling the user to contact an admin.
- SEC-4: The Google callback accepts an account only if the ID token's `hd` claim equals the configured staff domain and `email_verified` is true.
- SEC-5: An admin pre-creates each staff user with email, role and study program or department; there is no allow-list table, no approval queue and no automatically assigned role.
- SEC-6: Student-domain Google accounts (`@student.polinema.ac.id`) never receive a staff role.
- SEC-7: Google sign-in does not set the remember-me cookie unless the user asked for it.
- SEC-8: Google and SIAKAD login routes carry `guest` middleware.
- SEC-9: (Dropped: the application holds no production accounts.)
- SEC-10: `User` implements `MustVerifyEmail`, enforced for partner accounts, the only ones with email and password login.

### Credential and audit data

- SEC-11: `User` activity logging uses an explicit `logOnly([...])` list that excludes `password`, `remember_token` and `google_id`.
- SEC-12: A migration removes `password` keys from the stored change data of every existing `activity_log` row (both the `properties` and `attribute_changes` columns).
- SEC-13: A test iterates every model that logs activity and fails if a logged attribute is named `password`, `token`, `token_encrypted`, `secret` or `remember_token`.
- SEC-14: (Dropped: no production accounts exist. Any environment that was ever exposed is reseeded instead.)

### Personal data

- SEC-15: `User::$hidden` includes `email`, `nim`, `nip`, `phone`, `google_id`, `auth_provider`, `email_verified_at`; code that needs these fields reads them explicitly.
- SEC-16: Every user sent to the client goes through one of three API Resources: `PublicUserResource` (name, avatar), `MemberUserResource` (adds NIM or NIP for staff and teammates), `SelfUserResource` (own profile fields).
- SEC-17: The public showcase responses contain only `PublicUserResource` fields for team members.
- SEC-18: `auth.user` in Inertia shared props is a `SelfUserResource` whitelist (id, name, email, avatar, locale).
- SEC-19: The Ziggy route list sent to guests contains only public and auth routes; authenticated users receive the routes of their role group.
- SEC-20: The block enrollment list, team pages and project pages send `MemberUserResource` only to block lecturers, coordinators and above, and `PublicUserResource` to students outside the team.

### Login abuse

- SEC-21: SIAKAD login is limited per NIM plus IP (5 attempts per minute) and per IP (20 attempts per minute); a per-NIM-only lockout no longer exists.
- SEC-22: Google redirect and callback, SIAKAD login, showcase clap and showcase comment routes carry `throttle` middleware with named limiters.
- SEC-23: Showcase comments require a logged-in user of any role and stay in moderation before display; claps stay anonymous and throttled per IP.

### Logging and tooling

- SEC-24: `HttpSiakadClient` logs only the HTTP status, a success flag and a hashed NIM; it never logs the response body or the password.
- SEC-25: `SiakadTestCommand` refuses to run outside the `local` environment and has no `--endpoint` option.

### Student import

- SEC-26: The import validates each row (NIM format, unique email, name length), caps the row count per file, and reports rejected rows without creating partial data for them.
- SEC-27: Imported accounts have no usable password (random, never shown) and authenticate through SIAKAD only.

## Acceptance criteria

- `GET /register` and `POST /register` return 404 (SEC-1).
- Test: a pre-existing unverified row with a password and a lecturer's email is not linked on Google callback; the response is an error and the row is unchanged (SEC-2, SEC-3).
- Test: a callback whose token lacks the staff `hd` claim or has `email_verified=false` is rejected (SEC-4).
- Test: a Google sign-in for an email with no pre-created staff row is refused and creates no user (SEC-1, SEC-5).
- Test: a student or staff account cannot log in with email and password; a partner can (SEC-1a).
- Test: an anonymous comment request is rejected; an anonymous clap is accepted (SEC-23).
- Test (confirms the fix for the run-confirmed finding): after `User::create([... 'password' => ...])`, the JSON of the newest `activity_log` row contains neither `password` nor `$2y$` (SEC-11).
- Migration test: rows seeded with a `password` key lose it; other keys remain (SEC-12).
- The sensitive-attribute test passes for all models (SEC-13).
- Test: the JSON of `GET /showcase/{slug}` contains no `email`, `nim`, `phone`, `google_id` (SEC-17).
- Test: Inertia `auth.user` has exactly the whitelisted keys (SEC-18).
- Test: the Ziggy payload for a guest contains no route name starting with `admin.`, `audit-log.` or `students.` (SEC-19).
- Test: the sixth SIAKAD attempt for one NIM from one IP is throttled, while the same NIM from another IP is not locked out (SEC-21).
- Test: the 61st clap from one IP within a minute returns 429 (SEC-22).
- Test: after a faked SIAKAD login, the log contains no response body text (SEC-24).
- `php artisan siakad:test` exits with an error when `APP_ENV=production` (SEC-25).

## Technical approach

1. **Order of deployment:** SEC-11 and SEC-12 first (stop and purge the hash leak), then SEC-1 to SEC-9 (takeover), then personal data, then throttling and logging.
2. **Activity log purge.** The table has both `properties` and `attribute_changes` JSON columns (confirmed by run). The migration iterates rows where `subject_type` is the user alias and unsets `password` under `attributes` and `old` in both columns. It is irreversible by design; `down()` is a no-op with a comment.
3. **Google callback.** Use Socialite's user object raw claims (`$googleUser->user['hd']`, `['email_verified']`). Extract provisioning into `GoogleAccountLinker` service (Identity module later) with the decision table of SEC-2 to SEC-6 unit-tested.
4. **Staff provisioning.** An admin screen to create staff users (email, role, program or department); bulk creation from a spreadsheet reuses the import pipeline.
5. **Resources.** `app/Http/Resources/User/*Resource.php`. Controllers stop passing Eloquent models with loaded `users` relations straight to Inertia; a test helper asserts no Inertia prop anywhere in the test suite contains the keys `google_id` or `remember_token`.
6. **Ziggy.** Define route groups in `config/ziggy.php` (`public`, `app`, `staff`, `admin`) and emit the groups that match the user in `app.blade.php`.
7. **Rate limiters.** Named limiters in a service provider: `siakad-login`, `oauth`, `showcase-clap`, `showcase-comment`. They rely on a correct client IP, which depends on the trusted-proxy fix in PRD-04.
8. **Password login scope.** The email login form is shown only on the partner and admin login path; `LoginRequest` rejects users whose role is not `industry_partner` or `admin`.

## Affected files

- `routes/auth.php`, `routes/web.php`
- `app/Http/Controllers/Auth/GoogleController.php`, `RegisteredUserController.php` (deleted), `SiakadLoginController.php`
- `resources/js/Pages/Auth/Register.vue` (deleted), `Login.vue`
- `app/Models/User.php`
- New migrations: purge activity log passwords
- New: `app/Console/Commands/CreateAdminCommand.php`, staff user management screen
- `app/Http/Controllers/Showcase/ShowcaseController.php`, `BlockController.php`, `TeamController.php`, `ProjectController.php`, and other controllers returning users
- New `app/Http/Resources/User/*`
- `app/Http/Middleware/HandleInertiaRequests.php`, `resources/views/app.blade.php`, `config/ziggy.php`
- `app/Services/Siakad/HttpSiakadClient.php`, `app/Console/Commands/SiakadTestCommand.php`
- `app/Http/Controllers/StudentImportController.php`, `app/Imports/StudentsImport.php`
- `app/Providers/AppServiceProvider.php` (rate limiters)
- `tests/Feature/Auth/RegistrationTest.php` (removed), new tests under `tests/Feature/Identity/`

## Risks and mitigations

| Risk | Mitigation |
|---|---|
| Existing lecturers were auto-created by email and cannot sign in after SEC-3. | SEC-9 migration reports affected accounts; admin can link them; rows already carrying a `google_id` keep working. |
| Hiding user fields breaks pages that silently relied on them. | Resource classes introduced page by page with Inertia prop assertions; the frontend rebuild (PRD-09) consumes the resources. |
| Whether students have `@polinema.ac.id` Google accounts is unknown. | SEC-5 allow-list makes the answer irrelevant for role assignment. |
| The purge migration misses hashes in backups or logs. | Documented in the rollout note; SEC-14 forces resets so leaked hashes lose value. |
| Stricter throttling blocks a campus network behind one IP. | Limits are per NIM plus IP first; the per-IP ceiling is configurable. |

## Dependencies

- PRD-01 (green baseline, morph alias for the user subject type used in the purge).
- PRD-02 restricts who can open the audit log and run the import.
- PRD-04 fixes trusted proxies, on which IP-based limits depend.

## Decisions

Taken by the owner on 2026-12-31 (see `DECISIONS.md` for the full list).

- Not in production: the forced password reset and the legacy-account migration are dropped.
- Students log in only through SIAKAD, staff only through Google; password login is kept for invited partners and one break-glass admin created by artisan command.
- Staff accounts are pre-created by an admin; Google sign-in links to them and never creates accounts.
- Showcase comments require login; claps stay anonymous.
- Teammates see each other's name, avatar and NIM only.

## Open questions

1. (Decided: admin pre-creation.)
2. (Decided: password login only for partners and one break-glass admin.)
3. Do students have Google accounts on `@polinema.ac.id` or on a student subdomain?
4. (Decided: name, avatar and NIM; no phone or email.)
5. (Decided: logged-in users only.)

## Out of scope

- Encrypting settings values and repository tokens (PRD-04).
- Private storage for deliverable files (PRD-04 and PRD-11).
