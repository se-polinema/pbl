# PRD-17: Roster management

Status: Accepted
Date: 2027-01-01
Depends on: PRD-02-authorization.md, PRD-16-classes-and-oversight.md
Related: PRD-12-demo-seed-data.md, DECISIONS.md

## Problem

A student is in a class only through a block enrollment, one term at a time. Nothing holds a class list, moves students up a level, or records academic leave (Cuti Akademik). Each new term some classes are reshuffled and some stay together.

## Goals

- A class has a list of students, and a student has a status in each term.
- The coordinator fills a new term from the classes of an earlier one or from a file, and sees what changes before saving.
- A student on leave is out of the running work and its figures, and nothing they handed in is lost.
- Whoever forms teams sees who worked together before.

## Non-goals

- Reading status or class lists from SIAKAD.
- Repeating a course, moving between study programs, alumni features.

## Users and roles affected

Program coordinator (own study program), students, and everyone who reads the overview and the Approvals list.

## Requirements

### Class lists and status

- ROS-1: A student is on the list of at most one class per term. The list is filled from existing enrollments and follows enrollment, student import and moving a class.
- ROS-2: A student has a status per term: `active`, `on_leave`, `left` or `graduated`, with a note and who set it. No record means active. Changes are logged.
- ROS-3: The coordinator of the program adds, moves, removes and sets the status of students on the class page. Admin sees the page. A student enrolled with the class cannot be removed from its list, and a student in a team is not moved.
- ROS-4: A block enrolls a whole class from its list. Students who are not active in the term are named as left out.

### A new term

- ROS-5: Rolling up makes, for each chosen class of an earlier term, the class of the next level in the selected term and carries its active students. Students on leave, gone or already placed are listed as left out. The highest level (4, or 3 for a D3 program) is marked graduated in the term it finished.
- ROS-6: An upload has the columns NIM, name, class and status. The preview lists new students, class changes, status changes, refused rows and students missing from the file. Nothing is written until confirmed, and missing students are only listed. An empty status keeps what is recorded.

### Leave during a block

- ROS-7: Setting `on_leave` or `left` takes the student out of their teams and enrollments in the unfinished blocks of that term. The coordinator may name the new leader; otherwise the earliest member leads. Completed blocks are untouched.
- ROS-8: Logbooks, tasks, deliverables and assessments stay. The student drops out of "behind", the logbook figures, weeks without review, the Review queue and contribution, whose stored factors are recomputed for the team.
- ROS-9: The student signs in and reads their own record under My history. They cannot be enrolled or join a team until set `active` again, after which the coordinator enrolls and places them.

### Who worked together before

- ROS-10: The team page and the pickers that place students (team page, Approvals) show earlier shared teams with their term. It blocks nothing. A student sees only teams they were in.

## How leave affects work in progress

| Work | Effect |
|---|---|
| Milestone gates and deliverables | Belong to the team; unchanged. An emptied team keeps them. |
| Logbook entries | Kept. Submitted entries leave the Review queue; a lecturer can still decide them on the team's logbook page. |
| Tasks | Stay assigned to the student until the team reassigns them. |
| Peer assessment | The student is no longer asked and cannot submit. Ratings already given, both ways, are kept and still count for the others. |
| Contribution and individual grade | The team's factors are recomputed without the student, who has none and is not in the grade export of that block. |
| Proposal waiting for a decision | Stays waiting. The proposer cannot revise it while not enrolled. |

## Acceptance criteria

- One class per student per term after enrollment, move, roll up and upload.
- Roll up carries only active students; the upload preview changes nothing.
- A student put on leave leaves the team and the counts, their work stays, and they can return.
- Only the program's coordinator can change a list or a status.

## Decisions

D75 to D80 in `DECISIONS.md`.

## Open questions

- Whether `left` should carry into later terms; today each term stands alone, so such a student is offered again when lists of a later term are edited by hand.
