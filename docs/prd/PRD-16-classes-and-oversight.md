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

- The application follows one hierarchy: department, study program, level (Tingkat), class, team.
- The coordinator has one place for what needs a decision.
- A class is a record that enrollments and teams refer to.
- Program coordinator, kaprodi and kajur see statistics grouped by class, with enough detail to follow up.
- Logbook content is readable only by its author and the lecturers who teach the block.

## Non-goals

- Attendance or timetabling for classes.
- Lecturer activity, attainment and analytics links for the heads (D72); they follow in a later change.
- Screens to manage departments, study programs and courses.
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
- CLS-7: A class has a level from 1 to 4 (Tingkat), or none. It is taken from the name when the class is created and the program coordinator can correct it. The Classes page lists classes by level (D69).

### Access

- OVS-1: Logbook content is readable by its author and by lecturers of the block whose assignment covers the team's class (CLS-6) only. This includes exports and any page, notification or log view that carries the text.
- OVS-2: Program coordinator, kaprodi and kajur do not see logbook text, 360 answers or individual scores on screen.
- OVS-3: The program coordinator keeps management actions: blocks, project approval, milestones, waivers, reminders and membership corrections. Blocks and project approval are theirs alone, not the kaprodi's (D70). Deliverable and logbook review belong to block lecturers.
- OVS-4: The defense verdict is set by the block coordinator lecturer.
- OVS-5: Program coordinator, kaprodi and kajur can export final grades only once the block is `completed`.
- OVS-6: A user who also teaches the block keeps the lecturer's rights.

### Overview

- OVS-7: Program coordinator, kaprodi and kajur have an overview as a tree of department, study program, level, class and team, limited to their study program or department. It opens at that scope with levels open and teams closed. The blocks of a class stay visible under it. Every node has the same figures, summed from its children; a student in two blocks counts once. Classes without a level sit under "No level" (D69).
- OVS-8: Per class it shows students, teams, students without a team, share of logbook weeks submitted, weeks without review, deliverables by status, milestone progress, gates pending and proposals waiting.
- OVS-9: A team row shows the same counts and the names of members who are behind; no content and no individual scores.
- OVS-10: Figures that depend on unbuilt features are omitted, not shown as zero.

### Approvals

- APR-1: Those who coordinate blocks (the program coordinator, and a block's coordinator lecturer) have one Approvals list over those blocks in the selected term, filterable by type and class in the address (D71).
- APR-2: It lists: proposals waiting (approve, reject or request a revision with a note, in the list); enrolled students without a team in a block that is taking proposals or running (assign to a forming or active team of their class with room; an active team needs a reason, D74); milestones to open (the one before is past due, or it is the first) or to close (open and past due; gates must be approved); open defense milestones without a scheduled defense; classes no lecturer's assignment reaches; and past defenses without a verdict, to follow up only (D65).
- APR-3: The page, the menu count and the dashboard take their figures from one source.
- APR-4: Kaprodi and kajur have no Approvals list, and "proposals to review" counts only what the viewer may decide.
- APR-5: The proposer is notified of a decision on a proposal. When a revision is requested they reach the edit form from the notification, the dashboard and the project list; resubmitting puts the proposal back on the Approvals list with what was asked for (D73).

## Acceptance criteria

- Two enrollments typed "3b-ti" and "3B-TI " end in one class (CLS-5).
- A student of class A cannot join a team of class B (CLS-3).
- Kaprodi is refused creating, cloning, enrolling and configuring a block and deciding a proposal, also by direct request (D70).
- Each approval item appears and disappears with its condition, and the menu count equals the list (APR-2, APR-3).
- Program coordinator, kaprodi, kajur and admin receive 403 on logbook entries and the logbook export, and no page sent to them contains the activity text of any entry (OVS-1, OVS-2).
- A program coordinator cannot accept a deliverable or set a verdict; the block coordinator lecturer can set the verdict (OVS-3, OVS-4).
- The grade export is refused to a coordinator while the block is running and allowed once completed (OVS-5).
- The overview figures match the demo data, and a coordinator of another program sees none of it (OVS-7 to OVS-10).

## Decisions

D60 to D66 and D68 to D74 in `DECISIONS.md`.

## Open questions

None.
