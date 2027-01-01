# PRD-16: Classes and the oversight view

Status: Accepted
Date: 2026-12-31
Depends on: PRD-02-authorization.md
Related: PRD-07-navigation-and-shell.md, PRD-12-demo-seed-data.md, PRD-13-milestone-surveys-and-360.md, PRD-14-logbook-daily-and-multi-review.md, DECISIONS.md

## Problem

- A class exists only as free text on an enrollment (`enrollments.class_name`), so the same class can be typed in several ways and nothing can be grouped by it reliably.
- The program coordinator, the heads and the admin can read every logbook entry and see individual results, which is more than their role needs. They need to see how the work is going, not its content.
- There is no single view that shows where classes and teams are falling behind.

## Goals

- A class is a record that enrollments and teams refer to.
- Program coordinator, kaprodi and kajur see statistics grouped by class, with enough detail to follow up.
- Logbook content is readable only by its author and the lecturers who teach the block.

## Non-goals

- Attendance or timetabling for classes.
- Statistics for features that do not exist yet (surveys, 360 obligations, weekly logbook review states).

## Users and roles affected

Program coordinator, kaprodi, kajur, admin, block coordinator lecturer, block lecturers, students.

## Requirements

### Classes

- CLS-1: A class belongs to one study program and one academic term; its name is unique within them.
- CLS-2: An enrollment refers to a class; free-text class names are removed.
- CLS-3: A team belongs to exactly one class. A student of another class cannot create, join or be assigned to it.
- CLS-4: A block can hold several classes.
- CLS-5: Admin and program coordinator manage classes. Student import may create a class by name, ignoring differences in case and spacing.
- CLS-6: A lecturer's course assignment in a block may name classes of the block's program and term. Reviewing logbooks and deliverables, deciding gates, grading, the logbook export and reading logbook text follow the assignment; without named classes it covers all of them, as does being the block coordinator lecturer. A class named in an assignment cannot be deleted (D68).

### Access

- OVS-1: Logbook content is readable by its author and by lecturers of the block whose assignment covers the team's class (CLS-6) only. This includes exports and any page, notification or log view that carries the text.
- OVS-2: Program coordinator, kaprodi and kajur do not see logbook text, 360 answers or individual scores on screen.
- OVS-3: The program coordinator keeps management actions: blocks, project approval, milestones, waivers, reminders and membership corrections. Deliverable and logbook review belong to block lecturers.
- OVS-4: The defense verdict is set by the block coordinator lecturer.
- OVS-5: Program coordinator, kaprodi and kajur can export final grades only once the block is `completed`.
- OVS-6: A user who also teaches the block keeps the lecturer's rights.

### Overview

- OVS-7: Program coordinator, kaprodi and kajur have an overview that lists classes, then blocks, then teams, limited to their study program or department.
- OVS-8: Per class it shows students, teams, students without a team, share of logbook weeks submitted, weeks without review, deliverables by status, milestone progress, gates pending and proposals waiting.
- OVS-9: A team row shows the same counts and the names of members who are behind; no content and no individual scores.
- OVS-10: Figures that depend on unbuilt features are omitted, not shown as zero.

## Acceptance criteria

- Two enrollments typed "3b-ti" and "3B-TI " end in one class (CLS-5).
- A student of class A cannot join a team of class B (CLS-3).
- Program coordinator, kaprodi, kajur and admin receive 403 on logbook entries and the logbook export, and no page sent to them contains the activity text of any entry (OVS-1, OVS-2).
- A program coordinator cannot accept a deliverable or set a verdict; the block coordinator lecturer can set the verdict (OVS-3, OVS-4).
- The grade export is refused to a coordinator while the block is running and allowed once completed (OVS-5).
- The overview figures match the demo data, and a coordinator of another program sees none of it (OVS-7 to OVS-10).

## Decisions

D60 to D66 and D68 in `DECISIONS.md`.

## Open questions

None.
