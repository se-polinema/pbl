# PRD-15: Reminders

Status: Draft (not committed work; re-decided after phase 1, see README)
Date: 2026-12-31
Depends on: PRD-05-modular-monolith.md, PRD-07-navigation-and-shell.md, PRD-13-milestone-surveys-and-360.md, PRD-14-logbook-daily-and-multi-review.md
Related: PRD-03-account-security-and-data-exposure.md, PRD-04-platform-hardening.md, PRD-08-internationalization.md, PRD-11-feature-completion.md, PRD-12-demo-seed-data.md

## Problem

Nothing in the application reminds anyone that something is due.

- Only two notification classes exist, `app/Notifications/LogbookVerified.php` and `ConsultationScheduled.php`, both on the `database` channel. They report that something happened; none says that something is waiting.
- `routes/console.php` schedules nothing, so no time-based job runs.
- The process now depends on people acting on time: daily logbook entries and weekly submission (PRD-14), surveys and 360 assessment that block the person and, for deliverables, the whole team (PRD-13), weekly reviews expected from every lecturer of a block (PRD-14), and coordinator approvals.

Reminders are delivered inside the web application only, as notifications. Email is not used for reminders (`.env.example` has `MAIL_MAILER=log`, and mail stays limited to partner account flows, PRD-03). The consequence is that a reminder reaches a user only when they open the application, so the dashboard "To complete" list, the bell, escalation to staff and manual reminders together carry the whole feature.

## Goals

- Every user is told, in time and in one place, what they still have to complete.
- All reminders stay inside the web application.
- Reminders, the dashboard "To complete" list and the sidebar counts never disagree, because they read the same source.
- Reminders stop when the item is done and do not become noise.
- Staff receive one grouped notification, not a stream.
- A user who does not open the application becomes visible to the people who can act on it.

## Non-goals

- Email reminders, chat channels (WhatsApp, Telegram) and browser push notifications.
- A general messaging or chat feature.
- Announcements written by staff to a class (may follow later).

## Users and roles affected

All roles receive reminders. Lecturers and coordinators can also send a manual reminder. Coordinators set timing per block; admins set platform defaults.

## Requirements

### What is reminded

- REM-1: The system creates the reminders in the table below, at the default timing shown, each for as long as the item is outstanding.

| Recipient | Reminder | Default timing |
|---|---|---|
| Student | Today has no activity entry and no day mark | Working days, 19:00 |
| Student | Unaccounted days this week; week not submitted | Friday 16:00; due day 08:00 |
| Student | Weekly logbook needs revision | When requested, then every 2 days until resubmitted |
| Student | Pending milestone survey or 360 | When the milestone closes, then daily while pending |
| Student | Deliverable due | 3 days before, 1 day before and on the due day |
| Student | Team submission refused because of a pending form | At each refused attempt, to the pending members and the team leader |
| Student | Consultation tomorrow; consultations below the block minimum | 1 day before; weekly |
| Lecturer | Weekly logbooks I have not reviewed for 3 days or more (review counts as missed after 7 days, PRD-14 LOG-27b); deliverables and gates waiting 3 days or more | Grouped notification, daily 07:00 |
| Lecturer | Own pending survey; grading still open before the grade deadline | When the milestone closes, then daily; 3 days before the deadline |
| Lecturer | Consultation request; defense or expo scoring assigned | Immediately; 1 day before the event |
| Coordinator | Proposals awaiting approval; waiver requests; teams and lecturers blocked by pending obligations; lecturers with missed logbook reviews; students without a team; milestone to open or close today | Grouped notification, daily 07:00 |
| Kaprodi | Projects to approve; OBE report to finalize | Grouped notification, weekly |
| Partner (active) | Feedback or scores requested | When requested, then 2 days before the event |

- REM-2: The set of outstanding items used for reminders is the same set shown in the dashboard "To complete" list and counted in the sidebar badges (PRD-07).

### Rules

- REM-3: A reminder is created only if the item is still outstanding at that moment; completing or waiving the item cancels its future reminders.
- REM-4: At most one reminder per item and recipient is created per day.
- REM-5: Reminders to lecturers, coordinators and kaprodi are grouped into one notification per recipient per sending time, listing the items by block.
- REM-6: After 3 reminders (configurable) without the item being completed, the item appears in the queue of the next level (student items to the block's lecturers, lecturer items to the coordinator); no other automatic action follows.
- REM-7: No reminder is created during quiet hours (default 21:00 to 06:00), so that unread counts do not build up overnight, nor on days the block calendar marks as without scheduled activity (PRD-14 LOG-19); times are in the block's timezone, default Asia/Jakarta.
- REM-8: Every reminder links to the exact form or item, the same link as the corresponding dashboard row.
- REM-9: A lecturer or coordinator can send a manual reminder about one outstanding item to its owner or team from the queue row; this is limited to once per item per sender per day and recorded with the sender.
- REM-10: Every reminder created is recorded with recipient, type, subject and time, and the record is readable by the coordinator of the block and by admins.

### Delivery and preferences

- REM-11: Every reminder is a notification inside the application: it appears in the top-bar bell with the unread count, in the notification list, and corresponds to a row of the dashboard "To complete" list. No reminder is sent by email or any channel outside the application.
- REM-11a: While the user has the application open, the bell count and list refresh without navigation, by polling at a fixed interval (default 60 seconds).
- REM-11b: A user who logs in with blocking or overdue items sees them first on the dashboard (PRD-07 NAV-12b); no dialog that must be dismissed is shown.
- REM-13: A user can mute reminder categories on a preferences page, except reminders about blocking items (pending survey, pending 360, revision requested, team submission refused), which cannot be muted.
- REM-14: A coordinator can change, per block, the reminder hours, the lead days before deadlines and the staleness threshold; platform defaults are admin settings.
- REM-15: Reminder text uses the recipient's locale (PRD-08) and contains no personal data of other people beyond names the recipient may already see (PRD-03).
- REM-16: Opening the linked item marks the reminder as read; a user can mark all as read.

(REM-12, email delivery, was removed by owner decision.)

## Acceptance criteria

All verified with a faked notification channel and time travel.

- For each row of the REM-1 table a test creates the outstanding item, advances time to the default timing and asserts one reminder to the right recipient with a link to the item (REM-1, REM-8).
- The items in a user's reminders equal the rows of that user's dashboard "To complete" list and the sidebar counts on the demo seed (REM-2).
- Completing a survey before the next run creates no further reminder; a waived obligation creates none (REM-3).
- Running the dispatcher twice in one day creates one reminder, not two (REM-4).
- A lecturer with five stale items in two blocks receives one grouped notification listing five items under two block headings (REM-5).
- After three reminders for an unsubmitted week, the item appears in the block lecturers' queue (REM-6).
- A reminder due at 22:00 is not created until 06:00; none is created on a day marked without scheduled activity (REM-7).
- A manual reminder is delivered, recorded with the sender and refused on a second attempt the same day; a student cannot send one (REM-9).
- The reminder log lists reminders to a coordinator of the block and returns 403 to a student (REM-10).
- A reminder appears in the bell with the unread count and in the list; an architecture test asserts that every class under `Notifications/Reminders` returns only `database` from `via()`, and a test with a faked mailer asserts no mail is sent by the dispatcher (REM-11).
- With the page open and no navigation, a new reminder raises the bell count after the polling interval (REM-11a).
- A user with a pending survey logs in and the survey row is first on the dashboard, with no dialog (REM-11b).
- A muted category creates no notification; a pending-survey reminder is still created for the same user (REM-13).
- Changing the block's reminder hour moves the time for that block only (REM-14).
- A user with locale `en` receives English text; a reminder naming pending teammates shows names only (REM-15).
- Opening the link marks the reminder read (REM-16).

## Technical approach

1. **One source of outstanding items.** Contract `Platform\Contracts\OutstandingItemsProvider` with `itemsFor(User): Collection<OutstandingItem>`; each module registers one provider (Logbook, Survey, Submissions, PblCycle, Teams, Workspace, Assessment, Showcase). `OutstandingItem` is a data object: type, subject, owner, block, due time, blocking flag, link. The dashboard list, sidebar badges and reminders all call the same aggregator. Until the modules exist (PRD-05), providers are plain classes under `app/Services/Outstanding/` bound in `AppServiceProvider`.
2. **Rules.** Enum `ReminderType` with, per case, category, default schedule (relative to due time, fixed hour, or immediate), grouping flag and blocking flag. Block overrides in block settings; platform defaults in `settings`.
3. **Log.** Table `reminder_logs`: `user_id`, `type`, `subject_type`, `subject_id`, `sent_at`, `sent_by_id` nullable (manual). Used for de-duplication (REM-4), escalation counting (REM-6) and audit (REM-10). Rows older than one term are pruned. Read state lives on the notification row.
4. **Dispatch.** Command `reminders:dispatch` scheduled every 15 minutes in `routes/console.php`; it selects due rules, loads outstanding items per user, filters by log, mute preferences, quiet hours and calendar, and queues notifications on the existing `database` queue. Immediate reminders are created by listeners on domain events (PRD-05 MOD-13b).
5. **Notifications.** One class per category plus `GroupedReminderNotification`, all on the `database` channel only (the channel the two existing notifications already use). No mail templates.
6. **Bell refresh.** The shell polls with an Inertia partial reload (`router.reload({ only: ['notifications'] })`) at the configured interval and pauses when the tab is hidden. No websocket server.
7. **Preferences.** Table `reminder_preferences` (`user_id`, `category`, `muted`) and a section on the profile page.
8. **Deployment.** Needs the scheduler cron entry and a queue worker (PRD-04 HARD-27a); no mailer.

## Affected files

- New: `app/Console/Commands/DispatchReminders.php`, `app/Notifications/Reminders/*`, `app/Services/Outstanding/*` (later `app/Modules/Platform/...`), `app/Enums/ReminderType.php`, models and migrations for `reminder_logs` and `reminder_preferences`
- `routes/console.php` (first scheduled entry)
- `app/Providers/AppServiceProvider.php` (provider bindings)
- `app/Http/Controllers/DashboardController.php`, `app/Http/Middleware/HandleInertiaRequests.php` (counts and the `notifications` prop from the aggregator)
- `resources/js/Layouts/AuthenticatedLayout.vue` (bell polling), `resources/js/Pages/Notifications/Index.vue`, profile preferences section, queue row action
- `lang/id`, `lang/en`

## Risks and mitigations

| Risk | Mitigation |
|---|---|
| A user who never opens the application is never reminded | Escalation to the next level's queue (REM-6); manual reminder (REM-9); teammates see who is pending when a submission is refused (PRD-13 SURV-19c); coordinator views of blocked students and lecturers; lecturers can raise it in class |
| Reminder fatigue; users ignore the bell | One per item per day (REM-4); grouped notifications for staff (REM-5); quiet hours (REM-7); stops when done (REM-3); muting of non-blocking categories (REM-13) |
| Reminders and dashboard disagree | Single aggregator (REM-2) with a test comparing both on the demo seed |
| Scheduler or worker not running in deployment | Admin dashboard shows the time of the last dispatcher run and failed jobs (PRD-11 FEAT-47); documented in PRD-04 |
| Polling adds load | Partial reload of one small prop; 60-second interval; paused on hidden tabs; counts cached per user |
| Escalation feels like surveillance to students | Escalation only lists the item for lecturers who can already see it; no extra data is exposed |
| Dispatcher becomes slow with many users | Runs per block with chunked users; outstanding items cached per user and invalidated by events |

## Dependencies

- PRD-07 for the bell, dashboard list and sidebar counts.
- PRD-13 and PRD-14 for the obligation and logbook items; PRD-11 for partner and consultation-minimum items.
- PRD-04 for scheduler and worker; PRD-08 for message translation.

## Decisions

Taken by the owner on 2026-12-31 (see `DECISIONS.md`).

- The platform has a reminder feature.
- Reminders are delivered in the web application as notifications; no email, chat or browser push. Absent users are handled by escalation to the staff queue and manual reminders.
- Defaults: student logbook reminder at 19:00; staff grouped notification at 07:00; nothing created from 21:00 to 06:00; escalation after 3 unanswered reminders, by listing the item in the next level's queue.

## Open questions

1. Should kajur, being read-only, receive any grouped notification (assumed: none)?
2. Should a channel outside the application be added later if in-app reminders prove insufficient in the pilot?

## Out of scope

- Email, chat and push channels.
- Staff-written announcements.
- Calendar file export of deadlines.
