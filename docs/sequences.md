# Sequence Diagrams

Four key flows traced from the real service implementations.

---

## 1. Multi-Subject Grading → CPMK → CPL Rollup

Source: `app/Services/GradingService.php` — `grade()` → `recomputeAttainments()`

```mermaid
sequenceDiagram
    actor Lecturer
    participant AssessmentController
    participant GradingService
    participant Rubric
    participant Assessment
    participant CpmkAttainment
    participant CplAttainment

    Lecturer->>AssessmentController: POST /teams/{team}/assessments\n{rubric_id, scores: {c1:4, c2:3}, feedback}

    AssessmentController->>GradingService: grade(rubric, team, evaluator, scores, feedback)

    GradingService->>GradingService: validate evaluator role\n(lecturer|program_coordinator|kaprodi|kajur)
    GradingService->>Rubric: load definition['criteria']
    GradingService->>GradingService: validate each criterion id in scores
    GradingService->>GradingService: validate each score in 1..4

    GradingService->>GradingService: computeTotalScore(rubric, scores)\n= (Σ score×weight / Σ weight) × 25 → 0-100

    GradingService->>Assessment: updateOrCreate\n[rubric_id, team_id, evaluator_id]\n→ {scores, total_score, graded_at}

    GradingService->>GradingService: recomputeAttainments(team)

    note over GradingService: CPMK Rollup
    GradingService->>Assessment: load all assessments for team\n(with rubric)
    loop per assessment
        loop per cpmk_id in rubric.definition
            GradingService->>GradingService: score = (Σ score×weight / Σ weight) × 25\nover the criteria mapped to this CPMK only
        end
    end
    loop per cpmk_id
        GradingService->>CpmkAttainment: updateOrCreate\n[team_id, cpmk_id]\n→ {score: mean over assessments, computed_at: now()}
    end
    GradingService->>CpmkAttainment: delete the team's rows nothing feeds any more

    note over GradingService: CPL Rollup
    GradingService->>CpmkAttainment: load all CpmkAttainments with cpmk.cpls
    loop per CPL
        GradingService->>GradingService: avg all CPMK scores mapping to this CPL
        GradingService->>CplAttainment: updateOrCreate\n[team_id, cpl_id] → {score, computed_at}
    end
    GradingService->>CplAttainment: delete the team's rows nothing feeds any more

    GradingService-->>AssessmentController: Assessment
    AssessmentController-->>Lecturer: redirect back with flash
```

---

## 2. Milestone Gate: Open → Approve → Close

Source: `app/Services/MilestoneService.php`

```mermaid
sequenceDiagram
    actor Coordinator
    actor Lecturer
    participant MilestoneController
    participant MilestoneService
    participant Milestone
    participant MilestoneGate
    participant Team

    note over Coordinator: Open milestone (sets status open,\ncreates pending gates per team)
    Coordinator->>MilestoneController: POST /milestones/{milestone}/open
    MilestoneController->>MilestoneService: openMilestone(milestone)
    MilestoneService->>Milestone: update status = 'open'
    alt is_gate = true
        MilestoneService->>Team: load all teams in block
        loop per team
            MilestoneService->>MilestoneGate: firstOrCreate\n[milestone_id, team_id]\n→ {status: 'pending'}
        end
    end
    MilestoneService-->>Coordinator: milestone (open)

    note over Lecturer: Approve a team's gate
    Lecturer->>MilestoneController: POST /milestone-gates/{gate}/approve\n{notes}
    MilestoneController->>MilestoneService: approveGate(gate, approver, notes)
    MilestoneService->>MilestoneService: validate approver role\n(lecturer|program_coordinator|kaprodi|kajur)
    MilestoneService->>MilestoneGate: update {status: 'approved',\napproved_by_id, approved_at, notes}
    MilestoneService-->>Lecturer: gate (approved)

    note over Coordinator: Close milestone (all gates must be approved)
    Coordinator->>MilestoneController: POST /milestones/{milestone}/close
    MilestoneController->>MilestoneService: closeMilestone(milestone)
    MilestoneService->>MilestoneGate: load all gates for milestone
    alt any gate not 'approved'
        MilestoneService-->>MilestoneController: DomainException\n"Milestone cannot be closed: X teams not approved"
        MilestoneController-->>Coordinator: redirect back with error
    else all gates approved
        MilestoneService->>Milestone: update status = 'closed'
        MilestoneService-->>Coordinator: milestone (closed)
    end
```

---

## 3. Evidence-Backed Logbook Submit + Git Auto-Verify

Source: `app/Services/LogbookService.php` · `app/Services/EvidenceVerifier.php` · `app/Contracts/GitProvider.php`

```mermaid
sequenceDiagram
    actor Student
    participant LogbookController
    participant LogbookService
    participant EvidenceVerifier
    participant GitProvider
    participant Logbook
    participant LogbookEvidence
    participant GitIdentity

    Student->>LogbookController: POST /teams/{team}/logbooks\n{milestone_id, week, activity, hours}
    LogbookController->>LogbookService: create(team, student, milestone, data)
    LogbookService->>LogbookService: validate student is team member
    LogbookService->>Logbook: create {status: 'draft'}
    LogbookService-->>Student: logbook

    Student->>LogbookController: POST /logbooks/{logbook}/evidence\n{type: 'git_commit', commit_hash: 'abc123'}
    LogbookController->>LogbookService: addEvidence(logbook, evidence)
    LogbookService->>LogbookService: check logbook not locked
    LogbookService->>LogbookService: if type=git_commit: require commit_hash
    LogbookService->>LogbookEvidence: create {type, commit_hash, verification_status: 'pending'}
    LogbookService-->>Student: evidence

    Student->>LogbookController: POST /logbooks/{logbook}/submit
    LogbookController->>LogbookService: submit(logbook, evidenceVerifier)
    LogbookService->>LogbookService: check status='draft'
    LogbookService->>LogbookEvidence: count evidences
    alt no evidence
        LogbookService-->>LogbookController: DomainException "At least one evidence required"
    else has evidence
        LogbookService->>Logbook: update {status:'submitted', submitted_at, locked_at: now()}
        LogbookService->>EvidenceVerifier: verifyLogbook(logbook)
        loop per pending git_commit evidence
            EvidenceVerifier->>EvidenceVerifier: load team.repositories.first()
            alt no repository registered
                EvidenceVerifier->>LogbookEvidence: update {verification_status:'failed'}
            else repo exists
                EvidenceVerifier->>GitProvider: getCommit(repo.url, hash, token)
                alt commit not found
                    EvidenceVerifier->>LogbookEvidence: update {verification_status:'failed',\nchecks:{commit_exists:false,...}}
                else commit found
                    EvidenceVerifier->>GitIdentity: load student's mapped emails
                    EvidenceVerifier->>EvidenceVerifier: check author_match\ncheck in_window (due_date-6d → due_date)\ncheck duplicate (same hash, same team)
                    EvidenceVerifier->>LogbookEvidence: update {verification_status,\nauthor_email, committed_at, checks}
                end
            end
        end
        LogbookService-->>Student: logbook (submitted, locked)
    end
```

---

## 4. Dual-Source Proposal → Review → Approve

Source: `app/Services/ProposalService.php`

```mermaid
sequenceDiagram
    actor Proposer
    actor Reviewer
    participant ProjectController
    participant ProposalService
    participant Project
    participant ProjectProposal

    note over Proposer: Proposer = lecturer OR student
    Proposer->>ProjectController: POST /projects\n{title, description, type, sharing_mode,\nblock_id, problem_statement, ...}

    ProjectController->>ProposalService: propose(block, proposer, data)

    note over ProposalService: DB transaction
    ProposalService->>Project: create {\nblock_id, title, slug (auto),\ntype, sharing_mode, max_team_size,\nstatus:'proposed', visibility:'private',\nproposed_by_id, proposed_by_role\n}
    loop per block_course
        ProposalService->>ProjectCourse: mirror block_course → project_course
    end
    ProposalService->>ProjectProposal: create {\nproject_id, proposer_id, proposer_role,\ntitle, description, problem_statement,\nstatus:'submitted', submitted_at\n}

    ProposalService-->>ProjectController: proposal
    ProjectController-->>Proposer: redirect to projects.show

    note over Reviewer: Reviewer approves (lecturer/coordinator/kaprodi/kajur)
    Reviewer->>ProjectController: POST /proposals/{proposal}/approve\n{reviewer_notes}

    ProjectController->>ProposalService: approve(proposal, reviewer, notes)\n→ calls review(..., 'approved', notes)

    ProposalService->>ProjectProposal: update {\nstatus:'approved', reviewer_id,\nreviewed_at: now(), reviewer_notes\n}
    ProposalService->>Project: update {status:'approved'}

    ProposalService-->>ProjectController: proposal (approved)
    ProjectController-->>Reviewer: redirect back with flash "Proposal approved"
```
