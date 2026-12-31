# PRD-04: Platform hardening

Status: Draft
Date: 2026-12-31
Depends on: PRD-01-baseline-and-bug-fixes.md
Related: PRD-03-account-security-and-data-exposure.md, PRD-06-design-system.md, PRD-11-feature-completion.md, PRD-12-demo-seed-data.md, docs/audit/2026-12-security.md

## Problem

The audit and the dependency scanners found configuration, input-handling and dependency weaknesses that are not about who may do what.

**Dependencies (confirmed by run, 2026-12-31)**

- `composer audit` reports advisories against the locked versions of `laravel/framework` 13.22.0 (one critical, "Token-based API guard Auth Bypass", plus several high and medium), `guzzlehttp/guzzle` (2 high, 3 medium, 3 low), `guzzlehttp/psr7` (medium), `egulias/email-validator` (3 high) and `vlucas/phpdotenv` (1 medium, 2 low).
- `npm audit` reports 11 vulnerabilities: 3 critical, 6 high, 2 moderate. Affected packages include `vite` 8.0.0-8.1.6 (among others, remote code execution on a network-exposed dev server), `shell-quote` (through `concurrently`), `axios`, `@vue/server-renderer`, `follow-redirects`, `nanoid`, `source-map-js`, `qs`, `postcss-selector-parser`.
- `lucide-vue-next` is deprecated in favor of `@lucide/vue`.
- `phpoffice/phpspreadsheet` 1.30.x (legacy line pinned by `maatwebsite/excel` 3.1) parses untrusted uploads in the student import.
- `laravel/sanctum` is installed and unused; `laravel/breeze` (a scaffolding installer) sits in `require`; `package.json` lists `@tailwindcss/vite ^4` next to `tailwindcss ^3`.

**Configuration and code (confirmed by reading unless noted)**

| # | Severity | Location | Finding |
|---|---|---|---|
| H1 | High | `bootstrap/app.php:15` | `trustProxies(at: '*')`. If the origin is reachable other than through the Cloudflare tunnel, `X-Forwarded-For` can be forged, defeating every IP-based limit. Reachability of the origin is not verified (suspected). |
| H2 | High | `database/seeders/DatabaseSeeder.php:202-228` | Seeds kajur, kaprodi, lecturer, student and `admin@polinema.ac.id` accounts with literal passwords and no environment guard. |
| H3 | High | `vite.config.js:7,13` | Dev server binds `0.0.0.0` with `cors: true` and HMR through a public tunnel host. Combined with the Vite advisory above, this is the most urgent item on a developer machine. |
| H4 | Medium | `docker-compose.yml` | PostgreSQL with a hard-coded password published on port 5432, and Adminer on 8080, both on all interfaces. |
| H5 | Medium | whole app | No security headers: no CSP, `X-Frame-Options`, HSTS, `X-Content-Type-Options`, `Referrer-Policy`. `resources/views/app.blade.php:14-22` has an inline script and loads fonts from `fonts.bunny.net`. |
| H6 | Medium | `config/session.php:172`, `.env.example` | `SESSION_SECURE_COOKIE` has no default and is absent from the template; the template defaults to `APP_DEBUG=true`, `APP_ENV=local`, `LOG_LEVEL=debug`. |
| H7 | Medium | `app/Exports/LogbookReportExport.php:32-38`, `app/Exports/GradeReportExport.php:28` | Formula injection: student-written text and names are exported raw; a cell starting with `=`, `+`, `-` or `@` executes when staff open the file. |
| H8 | Medium | `resources/js/Pages/Originality/Show.vue:50` | `report_url` is bound to `href` with no scheme check (stored XSS through `javascript:` once a real provider or a user can set it). |
| H9 | Low | `app/Http/Controllers/ShowcaseCurationController.php:22` | `cover_image_url` accepts any URL and is rendered as `<img src>` and `og:image` on public pages. |
| H10 | Medium (latent) | `app/Services/Git/GitHubProvider.php:12-22` | Owner and repository are taken from the last two URL segments with no host or character validation and placed into the API path with the team's token attached. No timeout (`:21`); runs inside the logbook submit request (`app/Services/LogbookService.php:66`). |
| H11 | Medium (latent) | `app/Models/Deliverable.php:30`, `app/Models/DeliverableVersion.php:26` | Media collections use the `public` disk; once uploads are wired, submissions are world-readable under `/storage`. |
| H12 | Low | `app/Models/Repository.php:14` | `token_encrypted` is decrypted manually (`EvidenceVerifier.php:33`) and is not in `$hidden`. |
| H13 | Low | `app/Models/Setting.php` | Values are stored in plaintext; fine for the one current flag, unsafe for any future secret. |
| H14 | Low | `app/Providers/AppServiceProvider.php:38-45` | Queries the `settings` table on every boot and swallows every exception. |
| H15 | Low | `app/Http/Controllers/DefenseController.php:42`, `ExpoController.php:32,52` | `$request->all()` passed to services. `ExpoController.php:46` `responses`, `RubricController.php:25,51` `definition` and `AssessmentController.php:19` `scores` are stored without shape validation. |
| H16 | Low | `app/Http/Controllers/AuditLogController.php:20` | Unescaped `LIKE` wildcards from `subject_type`. |
| H17 | Low | 8 pagination templates | `v-html` on paginator labels (not user-controlled today). |

## Goals

- No known-vulnerable dependency in the lock files.
- Secure defaults for production, safe defaults for development.
- Every user-supplied URL, spreadsheet cell and JSON structure is validated before it is stored or rendered.
- Files and secrets are private by default.

## Non-goals

- Authorization (PRD-02) and account security (PRD-03).
- Building the upload, repository and originality features themselves (PRD-11); this PRD sets the constraints they must meet.
- Infrastructure outside the repository (Cloudflare configuration, server firewall), beyond documenting what the application assumes.

## Users and roles affected

Developers and operators mainly. Staff are protected from malicious exports; public visitors from injected content.

## Requirements

### Dependencies

- HARD-1: `composer audit` reports no advisory of severity medium or higher.
- HARD-2: `npm audit` reports no vulnerability of severity high or critical.
- HARD-3: A CI step or composer script runs both audits and fails on HARD-1 or HARD-2.
- HARD-4: `laravel/sanctum` is removed, `laravel/breeze` moves to `require-dev` or is removed, and `@tailwindcss/vite` is removed.
- HARD-5: `lucide-vue-next` is replaced by `@lucide/vue`.
- HARD-6: Spreadsheet import either runs on a maintained `phpspreadsheet` line or is replaced by a streaming reader (`openspout`) for the student import.

### Network and environment

- HARD-7: Trusted proxies are read from configuration (`TRUSTED_PROXIES`), default to none, and the documentation states the value for the cloudflared setup (loopback).
- HARD-8: The Vite dev server binds to `127.0.0.1` by default; exposure through the tunnel is opt-in through an environment variable, and `cors` is restricted to the application origin.
- HARD-9: `docker-compose.yml` binds PostgreSQL and Adminer to `127.0.0.1` and takes the database password from an environment variable.
- HARD-10: A `.env.production.example` exists with `APP_ENV=production`, `APP_DEBUG=false`, `LOG_LEVEL=warning`, `SESSION_SECURE_COOKIE=true`, `SESSION_ENCRYPT=true`.
- HARD-11: The application refuses to boot in production when `APP_DEBUG` is true.

### Headers

- HARD-12: Every HTML response carries `Content-Security-Policy`, `X-Content-Type-Options: nosniff`, `Referrer-Policy: strict-origin-when-cross-origin`, `X-Frame-Options: DENY` (or `frame-ancestors 'none'`), and, in production, `Strict-Transport-Security`.
- HARD-13: The CSP allows scripts only from the application origin with a per-request nonce, and no `unsafe-inline` for scripts.
- HARD-14: Fonts are self-hosted, so the CSP needs no third-party font origin.

### Input and output

- HARD-15: Exported spreadsheet cells whose text starts with `=`, `+`, `-`, `@`, tab or carriage return are prefixed with an apostrophe.
- HARD-16: `report_url` and `cover_image_url` are stored only if they parse as `https` URLs, and the frontend renders them only through a helper that rejects other schemes.
- HARD-17: A repository URL is accepted only if its host is `github.com` (or `gitlab.com` for that provider) and its owner and repository segments match `^[A-Za-z0-9_.-]+$`.
- HARD-18: Outbound HTTP calls to git and originality providers have a connect timeout of 5 seconds and a total timeout of 15 seconds, and run in a queued job, not in the web request.
- HARD-19: No controller passes `$request->all()` to a service; every action uses a FormRequest's `validated()` data.
- HARD-20: Rubric `definition`, assessment `scores`, expo `responses` and showcase `story` are validated against an explicit schema (keys, types, ranges, maximum sizes).
- HARD-21: `LIKE` filters escape `%` and `_` in user input.
- HARD-22: No `v-html` remains in `resources/js`.

### Files and secrets

- HARD-23: Deliverable media is stored on a private disk and served only through a route that checks `DeliverablePolicy@download`.
- HARD-24: Deliverable uploads are restricted by MIME type and size per deliverable template, with a global ceiling.
- HARD-25: The repository access token (column `repositories.token_encrypted`, to be renamed `token`) uses the `encrypted` cast, is in `$hidden`, and is never included in an Inertia prop.
- HARD-26: `Setting` supports an `is_secret` flag; secret values use an encrypted cast and are never shared with the frontend.
- HARD-27: Settings are cached, and boot does not query the database on every request.
- HARD-27a: The deployment runs the Laravel scheduler (cron entry for `schedule:run`) and a queue worker under a process supervisor; reminders (PRD-15, delivered inside the application only) and queued evidence verification depend on both. A real mailer is needed only for partner account flows (PRD-03 SEC-1a).

### Seeder

- HARD-28: Demo accounts are created only when the environment is `local` or `testing`, and their password comes from `DEMO_PASSWORD`. (Structure in PRD-12.)

## Acceptance criteria

- `composer audit` and `npm audit --audit-level=high` exit 0 (HARD-1, HARD-2); the script from HARD-3 is in `composer.json`.
- `composer.json` no longer requires `laravel/sanctum`; `package.json` no longer lists `@tailwindcss/vite` or `lucide-vue-next` (HARD-4, HARD-5).
- Test: with `TRUSTED_PROXIES` unset, a request with a forged `X-Forwarded-For` reports the socket address as `$request->ip()` (HARD-7).
- `vite.config.js` shows `host: '127.0.0.1'` unless `VITE_TUNNEL_HOST` is set (HARD-8).
- `docker compose config` shows `127.0.0.1:5432` and `127.0.0.1:8080` (HARD-9).
- `curl -I` on the login page shows the five headers; the CSP contains a nonce and no `unsafe-inline` in `script-src` (HARD-12, HARD-13).
- The built pages load no resource from `fonts.bunny.net` (HARD-14).
- Test: a logbook activity of `=HYPERLINK("http://x","y")` appears in the export as text with a leading apostrophe (HARD-15).
- Tests: `javascript:alert(1)` is rejected as `report_url` and as `cover_image_url`; `https://evil.example/a/b` is rejected as a GitHub repository URL (HARD-16, HARD-17).
- Test: logbook submission dispatches a verification job and returns without an outbound HTTP call (`Http::fake` asserts nothing sent synchronously) (HARD-18).
- `grep -rn "request->all()" app/Http` and `grep -rn "v-html" resources/js` return nothing (HARD-19, HARD-22).
- Tests reject malformed rubric definitions, out-of-range scores and oversized expo responses (HARD-20).
- Test: an unauthenticated request for a deliverable file returns 403 or a redirect to login; the file is not under `public/storage` (HARD-23).
- Test: serializing a `Repository` does not contain the token (HARD-25).
- Test: `php artisan db:seed` with `APP_ENV=production` creates no user (HARD-28).

## Technical approach

1. **Upgrades first** (smallest risk to everything after): `composer update` within major versions for `laravel/framework`, `guzzlehttp/*`, `egulias/email-validator`, `vlucas/phpdotenv`; `npm audit fix`, then bump `vite` to the first fixed 8.x release. Run both test databases and `npm run build` after each. The critical framework advisory concerns the token API guard, which this app does not use (no `routes/api.php`); it is still fixed by the upgrade.
2. **Immediate developer-machine fix**: HARD-8 and HARD-9 are one-line changes and should not wait for the rest.
3. **Headers**: one middleware, `SecurityHeaders`, appended to the web group in `bootstrap/app.php`. Use `Vite::useCspNonce()` so Vite's tags and the Ziggy and theme inline scripts receive the nonce. In local development the policy additionally allows the Vite dev origin and its websocket.
4. **Fonts**: self-hosted variable font files under `resources/fonts` (chosen in PRD-06).
5. **Exports**: a shared `SanitizesCells` trait applied in `map()` of every export class, plus an architecture test asserting every class in `Exports` uses it.
6. **URL rule**: a `SafeHttpsUrl` validation rule and a frontend `safeHref()` helper.
7. **Git provider**: parse with `parse_url`, validate host and segments in a `RepositoryUrl` value object; `Http::timeout(15)->connectTimeout(5)`; a `VerifyLogbookEvidence` queued job.
8. **Schemas**: FormRequests with nested array rules (`definition.criteria.*.cpmk_id` exists, weights sum to 100, and so on).
9. **Private files**: a `deliverables` disk (local, private) in `config/filesystems.php`; media collections switch disk; a `DeliverableDownloadController` streams after authorization. Nothing is stored yet, so no data migration is needed.
10. **Settings**: `Setting::get()` through `Cache::rememberForever` with invalidation on save; `AppServiceProvider` no longer catches every exception.

## Affected files

- `composer.json`, `composer.lock`, `package.json`, `package-lock.json`
- `bootstrap/app.php`, new `app/Http/Middleware/SecurityHeaders.php`, `config/trustedproxy.php` or env handling
- `vite.config.js`, `docker-compose.yml`, `.env.example`, new `.env.production.example`
- `resources/views/app.blade.php`, `resources/css/app.css`
- `app/Exports/*.php`, `app/Exports/Sheets/*.php`
- `resources/js/Pages/Originality/Show.vue`, pagination templates (8 files), every icon import
- `app/Http/Controllers/ShowcaseCurationController.php`, `DefenseController.php`, `ExpoController.php`, `RubricController.php`, `AssessmentController.php`, `AuditLogController.php`; new FormRequests
- `app/Services/Git/GitHubProvider.php`, `app/Services/EvidenceVerifier.php`, `app/Services/LogbookService.php`, new job
- `app/Models/Deliverable.php`, `DeliverableVersion.php`, `Repository.php`, `Setting.php`, `config/filesystems.php`
- `app/Providers/AppServiceProvider.php`
- `app/Imports/StudentsImport.php`
- `database/seeders/DatabaseSeeder.php`

## Risks and mitigations

| Risk | Mitigation |
|---|---|
| Framework or Vite upgrade breaks behavior. | Upgrade in its own commit; full suite on SQLite and PostgreSQL plus build; no feature work mixed in. |
| CSP breaks Inertia, Ziggy or HMR. | Start with `Content-Security-Policy-Report-Only` for one release in development, then enforce; nonce support comes from the Vite plugin. |
| Narrowing trusted proxies breaks HTTPS detection behind the tunnel. | Documented value for cloudflared; a test asserts `request()->isSecure()` with the forwarded header from the trusted address. |
| Queueing evidence verification needs a worker that deployments do not run yet. | `QUEUE_CONNECTION=database` plus documented `queue:work`; sync remains available for tests. |
| Apostrophe prefix changes exported data for numeric-looking negative values. | Only string cells are sanitized; numeric cells are written as numbers. |

## Dependencies

- PRD-01 for the baseline.
- PRD-03's rate limits depend on HARD-7.
- PRD-06 supplies the self-hosted font; PRD-11 builds the features constrained by HARD-17, HARD-18, HARD-23 and HARD-24; PRD-12 restructures the seeder.

## Open questions

1. Is the origin server reachable without going through the Cloudflare tunnel? This decides the real severity of H1.
2. Is there a queue worker in the target deployment?
3. Keep `maatwebsite/excel` for exports and switch only the import to a streaming reader, or replace both?
4. Should GitLab be supported (the `provider` enum has `github` and `gitlab`, but only a GitHub provider exists)?
5. What are the size and type limits for deliverable uploads?

## Out of scope

- Web application firewall and Cloudflare rules.
- Backup, monitoring and incident response.
- Penetration testing by a third party.
