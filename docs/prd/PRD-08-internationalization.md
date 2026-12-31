# PRD-08: Internationalization

Status: Draft
Date: 2026-12-31
Depends on: PRD-06-design-system.md, PRD-07-navigation-and-shell.md
Related: PRD-00b-conventions-and-glossary.md, PRD-09-page-migration.md, docs/audit/2026-12-frontend.md, docs/audit/2026-12-conventions.md

## Problem

User-facing text is a mix of English and Indonesian with no translation mechanism (confirmed by reading and by a convention scan run on 2026-12-31):

- There is no `lang/` directory and no `vue-i18n`; `APP_LOCALE=en`, so every page declares `lang="en"` even when its text is Indonesian.
- 32 of 76 frontend files contain Indonesian text; the rest are English. Dashboard, Blocks, Projects, Logbook, Notifications, Admin, auth and profile are mostly English; Teams, Deliverables, Tasks, Defense, Analytics, Reports, Moderation and the public showcase are mostly Indonesian. The login page mixes both ("Forgot your password?" next to "Masuk dengan Google Polinema").
- Flash messages and exception messages are hard-coded in both languages inside controllers and services (for example `app/Services/TeamService.php`, `app/Http/Controllers/TeamController.php`, `app/Services/MilestoneService.php`, `app/Http/Controllers/ShowcaseCurationController.php`).
- Raw enum values such as `under_review` and `forming` are shown to users.
- Code identifiers are already English; the problem is limited to strings.

## Goals

- One language per screen: Indonesian by default, English available through a switch.
- All user-facing strings live in translation files, none in components, controllers or services.
- Indonesian text that Polinema users actually understand: established English product and technical terms are kept, not replaced by forced Indonesian coinages.
- Enum values are displayed through one translated label map.

## Non-goals

- Languages other than Indonesian and English.
- Translating user-generated content (project titles, logbook entries, feedback, survey answers).
- Translating code, comments, commit messages, documentation or PRDs; these are English (PRD-00b).
- Translating domain acronyms (CPL, CPMK, RPS, OBE, PBL, SIAKAD, NIM, NIP).

## Users and roles affected

All roles and anonymous showcase visitors. Translators and developers maintain the files.

## Requirements

### Mechanism

- I18N-1: The application supports exactly two locales, `id` and `en`; `id` is the default and the fallback is `en`.
- I18N-2: The active locale is resolved in this order: authenticated user's stored `locale`, session value, `id`.
- I18N-3: A locale switch is available in the user menu, on the login page and in the public header; changing it stores the choice on the user record (when logged in) and in the session, and re-renders the current page in the new locale.
- I18N-4: `<html lang>` equals the active locale on every response, including server-side rendered pages.
- I18N-5: Frontend strings are in `lang/id.json` and `lang/en.json` and are rendered through `vue-i18n`; only the active locale's messages are sent to the browser.
- I18N-6: Backend strings (validation, flash, exceptions shown to users, notifications, mail, PDF and Excel headings) are produced with `__()` or `trans_choice()` from `lang/{id,en}/*.php` or the JSON files.
- I18N-7: No user-facing string literal remains in `.vue` templates, controllers, services, form requests, notifications or exports; a lint check fails on violations.
- I18N-8: Every key present in `lang/en.json` is present in `lang/id.json` and the reverse; a test fails on a missing key.
- I18N-9: Translation keys are English, grouped by module and screen (for example `teams.show.transfer_leadership`), and shared actions live under `common.*`.
- I18N-10: Dates, times and numbers are formatted with the active locale (`Intl` on the client, Carbon locale on the server), using day-month-year order and comma decimal in `id`.
- I18N-11: Pluralized and interpolated messages use ICU-style placeholders, never string concatenation.

### Enum labels

- I18N-12: Every status, role, verdict and type value shown to users has a label under `enums.<domain>.<value>` in both locales, and `StatusBadge` (PRD-06) and server-side exports use the same keys.
- I18N-13: No raw enum value (for example `under_review`) is rendered on any page or export.

### Translation rule: clarity over purity

- I18N-14: In the `id` locale a term stays in English when the Indonesian form would be harder to understand or is not the word Polinema users use; the term table below is the single reference.
- I18N-15: A term not listed in the table defaults to English in the `id` locale until the owner decides and the table is updated.
- I18N-16: Forced coinages are not used in the `id` locale; in particular "Dasbor", "Unggah", "Unduh", "Luaran", "Tonggak", "Surel", "Kata sandi" as a replacement for Password, "Tautan", "Rubrik penilaian sejawat" and "Repositori" do not appear.
- I18N-17: Ordinary sentences, instructions, validation messages and empty-state text in the `id` locale are written in natural Indonesian around the kept English terms (for example "Logbook minggu ini belum diisi", "Upload deliverable sebelum milestone ditutup").
- I18N-18: The `id` locale uses a consistent register: neutral formal ("Anda"), no slang, sentence case, no exclamation marks in system messages.

### Term table

"Form in `id` locale" is what the Indonesian interface shows. "Review" marks decisions the owner should confirm.

| Term | Form in `id` locale | Reason | Review |
|---|---|---|---|
| Dashboard | Dashboard | Universally used; "Dasbor" is rarely used by users | |
| Logbook | Logbook | Term used in Polinema PBL practice | |
| No PBL activity; full class day; sick; leave | Tidak ada kegiatan PBL; Kuliah penuh; Sakit; Izin | Day-mark reasons of PRD-14; plain Indonesian is clearer here | |
| Reminder | Pengingat | PRD-15 | |
| Deliverable | Deliverable | No short natural equivalent; "Luaran" is ambiguous | |
| Milestone | Milestone | Established project term; "Tonggak" is not used | |
| Task | Task | Kept to match the board vocabulary and avoid clash with "tugas" meaning coursework assignment | yes |
| Board | Board | Product term, paired with Task | |
| Showcase | Showcase | Product name of the public area | |
| Rubric | Rubrik | Common, well-understood loanword in assessment | |
| Peer Assessment | Peer Assessment | Established term among lecturers and students | |
| 360 Assessment | Penilaian 360 | "Penilaian" is natural and "360" carries the meaning | yes |
| Survey | Survei | Standard Indonesian spelling, fully understood | |
| Repository | Repository | Technical term; "Repositori" adds nothing | |
| Commit | Commit | Git term, never translated | |
| Upload | Upload | Common in everyday use; "Unggah" is formal and less familiar | |
| Download | Download | Same reasoning as Upload | |
| Login | Login | Common; used as noun and button label | |
| Logout | Logout | Paired with Login | |
| Email | Email | Universal | |
| Password | Password | Universal in login forms | |
| Feedback | Feedback | Commonly used as is; "Umpan balik" is longer and stiffer | yes |
| Expo | Expo | Event name used on campus | |
| Defense | Sidang | The word students and lecturers use for the event | |
| Block | Blok PBL | Natural loanword; qualified to avoid ambiguity | yes |
| Team | Tim | Natural | |
| Project | Proyek | Natural | |
| Proposal | Proposal | Same word in Indonesian | |
| Grade | Nilai | Natural | |
| Lecturer | Dosen | Natural | |
| Student | Mahasiswa | Natural | |
| Coordinator | Koordinator | Natural | |
| Industry partner | Mitra industri | Standard institutional term | |
| Consultation | Konsultasi | Natural; "Bimbingan" is an alternative | yes |
| Course | Mata kuliah | Natural | |
| Report | Laporan | Natural | |
| Analytics | Analitik | Understood; short | yes |
| Settings | Pengaturan | Natural | |
| Notification | Notifikasi | Natural loanword | |
| Audit log | Audit log | Technical, admin-only | |
| Save | Simpan | Natural | |
| Cancel | Batal | Natural | |
| Delete | Hapus | Natural | |
| Edit | Ubah | Natural | |
| Search | Cari | Natural | |
| Filter | Filter | Same word in common use | |
| Submit | Kirim | Natural for sending a form or work | |
| Approve | Setujui | Natural | |
| Reject | Tolak | Natural | |
| Verify | Verifikasi | Natural loanword | |
| Revision | Revisi | Natural loanword | |
| Draft | Draft | Common; "Draf" is the formal spelling but less used | yes |
| Deadline | Deadline | Common; "Tenggat" is unfamiliar to many | yes |
| CPL, CPMK, Sub-CPMK, RPS, OBE, PBL, NIM, NIP, SIAKAD | unchanged | Indonesian or domain acronyms, proper nouns | |

## Acceptance criteria

- With locale `id`, a walk through every page (PRD-09 checklist) shows no English sentence other than terms the table keeps in English; with locale `en`, no Indonesian text appears outside user-generated content (I18N-1, I18N-7, I18N-14).
- A test compares the key sets of `lang/en.json` and `lang/id.json` and the PHP language files and passes (I18N-8).
- A lint check over `resources/js` and `app/` reports no hard-coded user-facing string (I18N-7).
- Switching locale on the login page, in the user menu and on the public header changes the language immediately and survives logout and login (I18N-2, I18N-3).
- `<html lang>` matches the locale in a feature test for both locales (I18N-4).
- A test greps `lang/id*` for each banned coinage in I18N-16 and finds none.
- Every enum value defined in migrations or PHP enums has a label in both locales; a test enumerates them (I18N-12, I18N-13).
- A grade export and the OBE PDF generated under each locale show headings in that locale (I18N-6).
- A validation error on any form is shown in the active locale (I18N-6).

## Technical approach

1. Add a nullable `locale` column to `users`; add `SetLocale` middleware (web group) implementing I18N-2 and calling `App::setLocale` and `Carbon::setLocale`.
2. Add `POST /locale` (guest and authenticated, throttled) to switch.
3. Install `vue-i18n`; in `resources/js/app.js` and `ssr.js` create the instance from `page.props.locale` and `page.props.translations`. `HandleInertiaRequests` shares the active locale's JSON once per full page load (Inertia partial reloads skip it; cache the decoded file).
4. Publish Laravel's default language files for `en`; add `id` validation, auth, pagination and passwords files.
5. Extraction happens page by page inside PRD-09 (each page's definition of done includes translation); backend strings are extracted module by module at the same time as the pages that show them.
6. Enum labels: introduce PHP backed enums per status where missing (PRD-05 modules own them) with a `label()` method reading `enums.*`; the frontend status map in `resources/js/lib/status.js` references the same keys.
7. Lint: a script flags text nodes and string attributes (`placeholder`, `title`, `aria-label`, `alt`) in `.vue` files that are not `t()` calls, and `->with('success', '...')` or `throw ... Exception('...')` literals in PHP.
8. The term table in this document is mirrored as `docs/glossary-ui-terms.md` only if PRD-00b's glossary does not already carry it; there must be one copy.

## Affected files

- New: `lang/en.json`, `lang/id.json`, `lang/en/*.php`, `lang/id/*.php`, `app/Http/Middleware/SetLocale.php`, a migration adding `users.locale`, a locale controller and route, `scripts/lint-i18n.mjs`, `tests/Feature/Platform/LocaleTest.php`
- Changed: `app/Http/Middleware/HandleInertiaRequests.php`, `bootstrap/app.php`, `config/app.php` (`locale`, `fallback_locale`), `.env.example`, `resources/js/app.js`, `resources/js/ssr.js`, `resources/views/app.blade.php`, `package.json`
- Changed as strings are extracted: every file under `resources/js/Pages/`, `resources/js/Components/`, `resources/js/Layouts/`; controllers, services, form requests, notifications and exports that produce user-facing text; `resources/views/pdf/obe-report.blade.php`

## Risks and mitigations

| Risk | Mitigation |
|---|---|
| Disagreement over which terms stay English | Term table with explicit review marks; default-to-English rule (I18N-15); owner signs off the table before extraction starts |
| Inconsistent Indonesian wording across pages | Shared `common.*` keys, the term table, and one reviewer for `lang/id.json` |
| Translation payload grows | Send only the active locale; split by module later if the JSON exceeds a measured budget |
| Keys drift between locales | Key-parity test (I18N-8) in CI |
| Tests assert on literal English messages | Tests assert on translation keys or use the `en` locale explicitly |
| SSR renders a different locale than the client | Locale comes from the same shared prop on both sides |

## Dependencies

- `vue-i18n` (new package).
- PRD-06 `StatusBadge`; PRD-07 user menu and public header for the switch; PRD-09 for page-by-page extraction.

## Open questions

1. Owner confirmation of the rows marked "Review" (Task, Penilaian 360, Feedback, Blok PBL, Konsultasi, Analitik, Draft, Deadline).
2. Are role names shown translated (Dosen, Mahasiswa, Koordinator) while Kaprodi and Kajur stay as they are? Assumed yes.
3. Should notifications and emails be sent in the recipient's stored locale rather than the sender's active locale? Assumed recipient's.
4. Should the public showcase default to `id` regardless of browser language? Assumed yes.

## Out of scope

- A translation management interface or external translation service.
- Right-to-left support.
- Per-block or per-program language settings.
