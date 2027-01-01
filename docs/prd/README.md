# Product requirement documents

Change plans for PBL Polinema, written December 2026 after the audit in `docs/audit/`. PRD-00b and PRD-01 are implemented (see the notes below); all others are drafts for owner review.

## Current state

- 230 tests, 866 assertions (2026-12-31), passing on SQLite and PostgreSQL; no `.env` needed.
- 53 Eloquent models, 60 migrations, 26 service files.
- Sprint 12 files do not exist in the repository.
- Domain terms are defined in the [glossary](PRD-00b-conventions-and-glossary.md#glossary).
- From PRD-00b, the `{pblBlock}` parameter rename and sprint-named test files wait for PRD-05, string translation for PRD-08, and new Sprint 12 names for PRD-10.

## Start here

1. `docs/audit/2026-12-security.md`, `2026-12-architecture.md`, `2026-12-frontend.md`, `2026-12-conventions.md`: what was found and how it was verified.
2. `PRD-00-pbl-process.md`: the agreed end-to-end process. Every other PRD refers to it.
3. The table below, in order.

## Documents

| PRD | Subject | Depends on |
|---|---|---|
| [PRD-00](PRD-00-pbl-process.md) | PBL process: actors, stages, states, rules | none |
| [PRD-00b](PRD-00b-conventions-and-glossary.md) | English code convention and domain glossary | none |
| [PRD-01](PRD-01-baseline-and-bug-fixes.md) | Test baseline, confirmed bugs, morph map | 00b |
| [PRD-02](PRD-02-authorization.md) | Policies, role-by-action matrix, route groups | 00, 01 |
| [PRD-03](PRD-03-account-security-and-data-exposure.md) | Registration, Google linking, personal data, audit log | 01 |
| [PRD-04](PRD-04-platform-hardening.md) | Headers, proxies, exports, infrastructure, dependencies | 01 |
| [PRD-05](PRD-05-modular-monolith.md) | Module layout, boundaries, extraction order | 01, 02 |
| [PRD-06](PRD-06-design-system.md) | Tokens, typography, `ui/` components | none |
| [PRD-07](PRD-07-navigation-and-shell.md) | Layout, hubs, dashboards, toasts | 02, 06 |
| [PRD-08](PRD-08-internationalization.md) | Indonesian default, English switch, term table | 06 |
| [PRD-09](PRD-09-page-migration.md) | Page-by-page redesign | 02, 05, 06, 07, 08 |
| [PRD-10](PRD-10-curriculum-obe.md) | Curriculum and OBE (former Sprint 12), academic data management | 05 |
| [PRD-11](PRD-11-feature-completion.md) | Repository linking, file upload, industry partner, block configuration, lecturer activity | 00, 02, 05 |
| [PRD-12](PRD-12-demo-seed-data.md) | Demo data covering every feature, status and role | 01; extended by each later PRD |
| [PRD-13](PRD-13-milestone-surveys-and-360.md) | Milestone surveys, mandatory 360 assessment, progress gate | 00, 02, 05 |
| [PRD-14](PRD-14-logbook-daily-and-multi-review.md) | Daily logbook, no-activity days, late flags, weekly review by several lecturers | 00, 02, 05 |
| [PRD-15](PRD-15-reminders.md) | In-app reminders (notifications) for everything a user still has to complete | 05, 07, 13, 14 |
| [PRD-16](PRD-16-classes-and-oversight.md) | Classes as records, class-grouped oversight view, narrowed access for coordinator, heads and admin | 02 |
| [PRD-17](PRD-17-roster-management.md) | Class lists per term, filling a new term, academic leave, who worked together before | 02, 16 |

## Order of work

| Phase | PRDs | Why this position |
|---|---|---|
| 0. Safety net | 00b, 01, 12 (existing features) | A reliable test baseline, fixed bugs, a morph map and demo data come before any move |
| 1. Close the holes | 02, 03, 04 | Any logged-in user can currently change grades and read everything; this cannot wait for the restructure |
| 2. Restructure | 05 | Policies and authorization tests from phase 1 are the safety net for moving code. Starts only after PRD-11 and PRD-13 are designed; new modules are built in module form first |
| 3. Interface | 06, 07, 08, then 09 | Foundation can start alongside phase 2; page migration follows module names |
| 4. New capability | 10, 11, 13, 14, 15 | Built inside the new modules with the new components |

## Commitment

Decided 2026-12-31: only phases 0 and 1 are committed work (PRD-00b, 01, 02, 03, 04, and PRD-12 for existing features). Every other PRD stays a draft and is re-decided after phase 1 ships. The application is not in production, so no incident response is needed, but it must not be exposed publicly before phase 1 is done.

All decisions from the review session are listed in [DECISIONS.md](DECISIONS.md).

## Decisions already taken by the owner

- Hand-rolled modules under `app/Modules/<Context>`; no module package.
- Incremental delivery, one module at a time, tests green after each step.
- Authorization fixes first, on the current structure.
- Own design tokens plus Reka UI primitives; institutional, dense look.
- Indonesian by default with an English switch; a term stays in English when its Indonesian form is harder to understand.
- Placeholder brand (neutral base, navy accent, text wordmark) until official assets arrive.
- Sprint 12 is treated as not started.
- Code, comments, commits and documents are in English.
- Industry partners are active (own login) or passive (coordinator enters data for them).
- Closing events are configurable per block: defense, expo or both.
- Milestone surveys and 360 assessment are mandatory and block the next step per person.

## Format

Every PRD has the same sections: Problem, Goals, Non-goals, Users and roles affected, Requirements, Acceptance criteria, Technical approach, Affected files, Risks and mitigations, Dependencies, Open questions, Out of scope. Requirements carry an id with a prefix per document (for example `AUTH-3`) so tests and commits can refer to them.

Open questions in each PRD need an owner decision before that PRD is implemented.
