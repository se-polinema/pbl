# PRD-15: Reminders

Status: Draft (not committed work; re-decided after phase 1, see README)
Date: 2026-12-31
Depends on: PRD-05-modular-monolith.md, PRD-07-navigation-and-shell.md, PRD-13-milestone-surveys-and-360.md, PRD-14-logbook-daily-and-multi-review.md
Related: PRD-03-account-security-and-data-exposure.md, PRD-04-platform-hardening.md, PRD-08-internationalization.md, PRD-11-feature-completion.md, PRD-12-demo-seed-data.md

## Problem

Nothing in the application reminds anyone that something is due.

- Only two notification classes exist, `app/Notifications/LogbookVerified.php` and `ConsultationScheduled.php`, and both use the `database` channel only. They report that something happened; none says that something is waiting.
- `routes/console.php` schedules nothing, so no time-based job runs.
- `.env.example` sets `MAIL_MAILER=log`; no email is sent.
- The process now depends on people acting on time: daily logbook entries and weekly submission (PRD-14), surveys and 360 assessment that block the person and, for deliverables, the whole team (PRD-13), reviews by lecturers who are equals and may each wait for another (PRD-14), and coordinator approvals.

## Goals

- Every user is told, in time and in one place, what they still have to complete.
- Reminders, the dashboard "To complete" list and the sidebar counts never disagree, because they read the same source.
- Reminders stop when the item is done and do not become noise.
- Staff receive a digest, not a stream.

## Non-goals

- A general messaging or chat feature.
- Announcements written by staff to a class (may follow later).
- Chat channels (WhatsApp, Telegram) and browser push in this version.

## Users and roles affected

All roles receive reminders. Lecturers and coordinators can also send a manual reminder. Coordinators set timing per block; admins set platform defaults.

## Requirements

### What is reminded

- REM-1: The system sends the reminders in the table below, at the default timing shown, each for as long as the item is outstanding.

| Recipient | Reminder | Default timing |
|---|---|---|
| Student | Today has no activity entry and no day mark | Working days, 19:00 |
| Student | Unaccounted days this week; week not submitted | Friday 16:00; due day 08:00 |
| Student | Weekly logbook needs revision | When requested, then every 2 days until resubmitted |
| Student | Pending milestone survey or 360 | When the milestone closes, then daily while pending |
| Student | Deliverable due | 3 days before, 1 day before and on the due day |
| Student | Team submission refused because of a pending form | At each refused attempt, to the pending members and the team leader |
| Student | Consultation tomorrow; consultations below the block minimum | 1 day before; weekly |
| Lecturer | Weekly logbooks, deliverables and gates waiting longer than the staleness threshold (default 3 days) | Daily digest, 07:00 |
| Lecturer | Own pending survey; grading still open before the grade deadline | When the milestone closes, then daily; 3 days before the deadline |
| Lecturer | Consultation request; defense or expo scoring assigned | Immediately; 1 day before the event |
| Coordinator | Proposals awaiting approval; waiver requests; teams and lecturers blocked by pending obligations; students without a team; milestone to open or close today | Daily digest, 07:00 |
| Kaprodi | Projects to approve; OBE report to finalize | Weekly digest |
| Partner (active) | Feedback or scores requested | When requested, then 2 days before the event |

- REM-2: The set of outstanding items used for reminders is the same set shown in the dashboard "To complete" list and counted in the sidebar badges (PRD-07).

### Rules

- REM-3: A reminder is sent only if the item is still outstanding at the moment of sending; completing or waiving the item cancels its future reminders.
- REM-4: At most one reminder per item, recipient and channel is sent per day.
- REM-5: Reminders to lecturers, coordinators and kaprodi are grouped into one digest per recipient per sending time, listing items by block.
- REM-6: After a configured number of reminders without the item being completed (default 3), the item appears in the queue of the next level (student items to the block's lecturers, lecturer items to the coordinator); no other automatic action follows.
- REM-7: No reminder is sent during quiet hours (default 21:00 to 06:00), or on days the block calendar marks as without scheduled activity (PRD-14 LOG-19); times are in the block's timezone, default Asia/Jakarta.
- REM-8: Every reminder links to the exact form or item, the same link as the corresponding dashboard row.
- REM-9: A lecturer or coordinator can send a manual reminder about one outstanding item to its owner or team from the queue row; this is limited to once per item per sender per day and recorded with the sender.
- REM-10: Every reminder sent is recorded with recipient, type, subject, channel and time, and the record is readable by the coordinator of the block and by admins.

### Channels and preferences

- REM-11: Every reminder is delivered in the application (notification list and top-bar bell with unread count).
- REM-12: Digests, deadline reminders and reminders about blocking items are also sent by email.
- REM-13: A user can switch email off per reminder category on a preferences page; in-application reminders for blocking items (pending survey, pending 360, revision requested) cannot be switched off.
- REM-14: A coordinator can change, per block, the sending hours, the lead days before deadlines and the staleness threshold; platform defaults are admin settings.
- REM-15: Reminder text uses the recipient's locale (PRD-08) and contains no personal data of other people beyond names the recipient may already see (PRD-03).
- REM-16: Opening the linked item marks the reminder as read; a user can mark all as read.

## Acceptance criteria

All verified with a faked notification channel, a faked mailer and time travel.

- For each row of the REM-1 table a test creates the outstanding item, advances time to the default timing and asserts one reminder to the right recipient with a link to the item (REM-1, REM-8).
- The items in a user's reminders equal the rows of that user's dashboard "To complete" list and the sidebar counts on the demo seed (REM-2).
- Completing a survey before the next run sends no further reminder; a waived obligation sends none (REM-3).
- Running the dispatcher twice in one day sends one reminder, not two (REM-4).
- A lecturer with five stale items in two blocks receives one digest listing five items under two block headings (REM-5).
- After three reminders for an unsubmitted week, the item appears in the block lecturers' queue (REM-6).
- A reminder due at 22:00 is not sent until 06:00; none is sent on a day marked without scheduled activity (REM-7).
- A manual reminder is delivered, recorded with the sender and refused on a second attempt the same day; a student cannot send one (REM-9).
- The reminder log lists sent reminders to a coordinator of the block and returns 403 to a student (REM-10).
- A reminder appears in the bell with unread count; digests and blocking reminders also produce an email; a category switched off produces no email but still appears in the application (REM-11 to REM-13).
- Changing the block's reminder hour moves the sending time for that block only (REM-14).
- A user with locale `en` receives English text; a reminder naming pending teammates shows names only (REM-15).
- Opening the link marks the reminder read (REM-16).

## Technical approach

1. **One source of outstanding items.** Contract `Platform\Contracts\OutstandingItemsProvider` with `itemsFor(User): Collection<OutstandingItem>`; each module registers one provider (Logbook, Survey, Submissions, PblCycle, Teams, Workspace, Assessment, Showcase). `OutstandingItem` is a data object: type, subject, owner, block, due time, blocking flag, link. The dashboard queue, sidebar badges and reminders all call the same aggregator. Until the modules exist (PRD-05), providers are plain classes under `app/Services/Outstanding/` bound in `AppServiceProvider`.
2. **Rules.** Enum `ReminderType` with, per case, category, default schedule (relative to due time, fixed hour, or immediate), digest flag and channels. Block overrides in block settings; platform defaults in `settings`.
3. **Log.** Table `reminder_logs`: `user_id`, `type`, `subject_type`, `subject_id`, `channel`, `sent_at`, `sent_by_id` nullable (manual), `read_at`. Used for de-duplication (REM-4), escalation counting (REM-6) and audit (REM-10). Rows older than one term are pruned.
4. **Dispatch.** Command `reminders:dispatch` scheduled every 15 minutes in `routes/console.php`; it selects due rules, loads outstanding items per user, filters by log, quiet hours and calendar, and queues notifications on the existing `database` queue. Immediate reminders are sent by listeners on domain events (PRD-05 MOD-13b).
5. **Notifications.** One class per category plus `DigestNotification`, each with `database` and `mail` channels chosen from the user's preferences; Markdown mail templates in both locales.
6. **Preferences.** Table `reminder_preferences` (`user_id`, `category`, `email_enabled`) and a section on the profile page.
7. **Deployment.** Needs the scheduler cron entry, a queue worker and a real mailer; added to the checklist of PRD-04.

## Affected files

- New: `app/Console/Commands/DispatchReminders.php`, `app/Notifications/Reminders/*`, `app/Services/Outstanding/*` (later `app/Modules/Platform/...`), `app/Enums/ReminderType.php`, models and migrations for `reminder_logs` and `reminder_preferences`
- `routes/console.php` (first scheduled entry)
- `app/Providers/AppServiceProvider.php` (provider bindings)
- `app/Http/Controllers/DashboardController.php`, `app/Http/Middleware/HandleInertiaRequests.php` (counts from the aggregator)
- `resources/js/Pages/Notifications/Index.vue`, profile preferences section, queue row action
- `resources/views/vendor/mail` templates; `lang/id`, `lang/en`
- `.env.example` (mailer settings)

## Risks and mitigations

| Risk | Mitigation |
|---|---|
| Reminder fatigue; users ignore everything | One per item per day (REM-4); digests for staff (REM-5); quiet hours (REM-7); stops when done (REM-3) |
| Students do not read email | In-application delivery for everything (REM-11); dashboard list is the primary surface; chat channel is an open question |
| Reminders and dashboard disagree | Single aggregator (REM-2) with a test comparing both on the demo seed |
| Scheduler or worker not running in deployment | Admin dashboard shows the time of the last dispatcher run and failed jobs (PRD-11 FEAT-47); documented in PRD-04 |
| Campus mail blocks or throttles messages | Digests keep volume low; queued sending with retry; sending domain configured with SPF and DKIM (PRD-04) |
| Escalation feels like surveillance to students | Escalation only lists the item for lecturers who can already see it; no extra data is exposed |
| Dispatcher becomes slow with many users | Runs per block with chunked users; outstanding items cached per user and invalidated by events |

## Dependencies

- PRD-07 for the bell, dashboard list and sidebar counts.
- PRD-13 and PRD-14 for the obligation and logbook items; PRD-11 for partner and consultation-minimum items.
- PRD-04 for scheduler, worker and mail configuration; PRD-08 for message translation.

## Decisions

Taken by the owner on 2026-12-31 (see `DECISIONS.md`).

- The platform has a reminder feature.

Assumed by the author and open to change: in-application and email channels; the default timings in REM-1; digests for staff; escalation by listing only.

## Open questions

1. Should students also be reminded through a chat channel (WhatsApp or Telegram), given that they read chat more than email?
2. Are the default hours right (19:00 daily logbook, 07:00 staff digest, quiet hours 21:00 to 06:00)?
3. Should escalation notify the next level or only list the item in their queue (assumed: list only)?
4. May a student switch off the daily logbook reminder in the application, or only its email (assumed: only email)?
5. Which mail service will the campus provide for sending?
6. Should kajur receive any digest, being read-only (assumed: none)?

## Out of scope

- Chat and push channels.
- Staff-written announcements.
- Calendar file export of deadlines.
