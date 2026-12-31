# System Architecture

> **Superseded.** This document is out of date. See `docs/audit/2026-12-architecture.md` for the current state and `docs/prd/README.md` for planned changes.

## Layered Architecture Overview

```mermaid
flowchart TD
    subgraph PUBLIC["Public (unauthenticated)"]
        PUB_ROUTES["/ · /projects · /projects/{slug}"]
    end

    subgraph AUTH_ROUTES["Authenticated Routes (middleware: auth)"]
        R_BLOCK["Blocks\n/blocks/**"]
        R_PROJ["Projects & Proposals\n/projects/** · /proposals/**"]
        R_TEAM["Teams\n/teams/**"]
        R_TASK["Kanban Tasks\n/teams/{team}/tasks/**"]
        R_MILE["Milestones & Gates\n/milestones/** · /milestone-gates/**"]
        R_DELIV["Deliverables\n/teams/{team}/deliverables/**"]
        R_RUB["Rubrics\n/blocks/{block}/rubrics/**"]
        R_ASSESS["Assessments & Attainments\n/teams/{team}/assessments|attainments"]
        R_LOG["Logbook\n/teams/{team}/logbooks/**\n/logbooks/{logbook}/**"]
        R_CONSULT["Consultations\n/teams/{team}/consultations/**"]
        R_NOTIF["Notifications\n/notifications/**"]
    end

    subgraph CONTROLLERS["Controllers (app/Http/Controllers/)"]
        C_BLOCK["BlockController"]
        C_PROJ["ProjectController"]
        C_TEAM["TeamController"]
        C_TASK["TaskController"]
        C_MILE["MilestoneController"]
        C_DELIV["DeliverableController"]
        C_RUB["RubricController"]
        C_ASSESS["AssessmentController"]
        C_LOG["LogbookController"]
        C_CONSULT["ConsultationController"]
        C_NOTIF["NotificationController"]
    end

    subgraph SERVICES["Services (app/Services/)"]
        S_BLOCK["PblBlockService\ncreateWithTimeline · generateMilestones · enrollStudents"]
        S_PROP["ProposalService\npropose · review · approve"]
        S_TEAM["TeamService\ncreate · join · assignMember · removeMember\ntransferLeadership · assignProject"]
        S_TASK["TaskService\ncreate · move · reorder · assign · delete"]
        S_MILE["MilestoneService\nopenMilestone · closeMilestone\napproveGate · rejectGate\ntoggleChecklist · addFeedback"]
        S_DELIV["DeliverableService\nsubmit · requestRevision · accept · reject"]
        S_GRADE["GradingService\ngrade · computeTotalScore\nrecomputeAttainments · integratedProjectScore"]
        S_LOG["LogbookService\ncreate · addEvidence · submit · verify · reject"]
        S_EVID["EvidenceVerifier\nverifyGitCommit · verifyLogbook"]
        S_GIT["GitProvider (contract)\n↳ GitHubProvider (prod)\n↳ FakeGitProvider (tests)"]
        S_CONSULT["ConsultationService\nschedule · markHeld · cancel"]
        S_PEER["PeerAssessmentService ⚠️\nsubmitPeer · submitSelf · submitReflection\ncomputeScore · completionStatus"]
        S_CONTRIB["ContributionService ⚠️\nrecompute · individualGrade"]
        S_ANALYTICS["AnalyticsService ⚠️\nblockSummary · programSummary · departmentSummary"]
    end

    subgraph MODELS["Models / Database"]
        M_ORG["Org/Academic\nDepartment · StudyProgram · Course\nAcademicTerm · ScheduleTemplate\nCpl · Cpmk · User"]
        M_BLOCK["PBL Structure\nPblBlock · BlockCourse · BlockLecturer\nEnrollment · Project · ProjectProposal\nMilestone"]
        M_TEAM["Teams\nTeam · TeamMember"]
        M_KANBAN["Kanban & Gates\nTask · MilestoneGate\nDeliverableTemplate · ChecklistItem\nTeamChecklistCompletion · MilestoneFeedback"]
        M_GRADE["Deliverables & Grading\nDeliverable · DeliverableVersion\nRevisionRequest · Rubric · Assessment\nCpmkAttainment · CplAttainment"]
        M_LOG["Logbook & Evidence\nRepository · GitIdentity · Commit\nLogbook · LogbookEvidence · Consultation"]
        M_PEER["Peer / Contribution\nPeerAssessment · SelfAssessment\nReflection · Contribution"]
    end

    R_BLOCK --> C_BLOCK --> S_BLOCK --> M_BLOCK
    R_PROJ --> C_PROJ --> S_PROP --> M_BLOCK
    R_TEAM --> C_TEAM --> S_TEAM --> M_TEAM
    R_TASK --> C_TASK --> S_TASK --> M_KANBAN
    R_MILE --> C_MILE --> S_MILE --> M_KANBAN
    R_DELIV --> C_DELIV --> S_DELIV --> M_GRADE
    R_RUB --> C_RUB --> S_GRADE --> M_GRADE
    R_ASSESS --> C_ASSESS --> S_GRADE --> M_GRADE
    R_LOG --> C_LOG --> S_LOG --> M_LOG
    C_LOG --> S_EVID --> S_GIT
    R_CONSULT --> C_CONSULT --> S_CONSULT --> M_LOG
    R_NOTIF --> C_NOTIF --> M_ORG

    style S_PEER fill:#ffcccc,stroke:#cc0000
    style S_CONTRIB fill:#ffcccc,stroke:#cc0000
    style S_ANALYTICS fill:#ffcccc,stroke:#cc0000
```

> ⚠️ **Red nodes** = Sprint 6 orphaned services — implemented but have no controller or routes wired.

---

## Feature Area → Layer Mapping

| Feature | Route prefix | Controller | Service(s) | Key models |
|---|---|---|---|---|
| **Semester setup** | `/blocks` | `BlockController` | `PblBlockService` | PblBlock, BlockCourse, Milestone |
| **Project proposals** | `/projects`, `/proposals` | `ProjectController` | `ProposalService` | Project, ProjectProposal |
| **Team formation** | `/teams` | `TeamController` | `TeamService` | Team, TeamMember, Enrollment |
| **Kanban board** | `/teams/{team}/tasks` | `TaskController` | `TaskService` | Task, Milestone |
| **Milestone gates** | `/milestones`, `/milestone-gates`, `/checklist-items`, `/milestone-feedbacks` | `MilestoneController` | `MilestoneService` | Milestone, MilestoneGate, ChecklistItem, MilestoneFeedback |
| **Deliverable submissions** | `/teams/{team}/deliverables`, `/deliverables` | `DeliverableController` | `DeliverableService` | Deliverable, DeliverableVersion, RevisionRequest |
| **Rubrics & grading** | `/blocks/{block}/rubrics`, `/rubrics` | `RubricController` | `GradingService` | Rubric, Assessment |
| **CPMK/CPL attainments** | `/teams/{team}/assessments`, `/attainments` | `AssessmentController` | `GradingService` | CpmkAttainment, CplAttainment |
| **Evidence logbook** | `/teams/{team}/logbooks`, `/logbooks` | `LogbookController` | `LogbookService`, `EvidenceVerifier` | Logbook, LogbookEvidence, Repository, GitIdentity |
| **Consultations** | `/teams/{team}/consultations`, `/consultations` | `ConsultationController` | `ConsultationService` | Consultation |
| **Notifications** | `/notifications` | `NotificationController` | — (DB channel) | notifications table |
| **Peer/self/reflection** | ❌ not wired | ❌ missing | `PeerAssessmentService` ⚠️ | PeerAssessment, SelfAssessment, Reflection |
| **Contribution tracking** | ❌ not wired | ❌ missing | `ContributionService` ⚠️ | Contribution |
| **Analytics dashboards** | ❌ not wired | ❌ missing | `AnalyticsService` ⚠️ | CpmkAttainment, CplAttainment, PblBlock |

---

## Cross-cutting Concerns

```mermaid
flowchart LR
    subgraph AUTH["Authorization"]
        A1["spatie/laravel-permission\nHasRoles on User"]
        A2["DomainException in Services\n(no Policy classes)"]
    end

    subgraph MEDIA["File Storage"]
        MM["spatie/laravel-medialibrary\nDeliverable → deliverable_files\nDeliverableVersion → version_files"]
    end

    subgraph AUDIT["Audit Trail"]
        LA["spatie/laravel-activitylog\nUser · Project · Team"]
    end

    subgraph GIT["Git Verification"]
        GC["GitProvider contract\n↳ GitHubProvider (HTTP::get GitHub API)\n↳ FakeGitProvider (tests)\nBound in AppServiceProvider"]
    end

    subgraph NOTIF["Notifications"]
        N1["LogbookVerified"]
        N2["ConsultationScheduled"]
        N3["⚠️ Never dispatched\n(no notify() call sites)"]
        N1 --- N3
        N2 --- N3
    end

    subgraph STATE["State Machines"]
        SM1["Deliverable: draft→submitted→accepted/rejected/revision_requested"]
        SM2["Logbook: draft→submitted→verified/rejected (locks on submit)"]
        SM3["Milestone: upcoming→open→closed (gate approval required)"]
        SM4["Proposal/Project: proposed→approved/rejected"]
        SM5["Team: forming→active"]
        SM6["Consultation: scheduled→held/cancelled"]
    end
```

---

## Container Bindings (`AppServiceProvider`)

```php
// Only one explicit binding:
$this->app->bind(
    \App\Contracts\GitProvider::class,
    \App\Services\Git\GitHubProvider::class
);
// Tests swap: $this->app->bind(GitProvider::class, fn() => new FakeGitProvider());
```

All other services resolve via Laravel's auto-wiring (constructor injection).
