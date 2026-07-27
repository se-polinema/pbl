# Eloquent Domain Model

Class diagrams grouped by domain. Arrows show Eloquent relationship type.  
Trait legend: `SD` = SoftDeletes · `LA` = LogsActivity · `MM` = InteractsWithMedia · `HR` = HasRoles · `HF` = HasFactory

---

## Domain 1 — Org & Academic Core

```mermaid
classDiagram
    class Department {
        +SD HF
        string code
        string name
        studyPrograms() HasMany
    }

    class StudyProgram {
        +SD HF
        string code
        string name
        enum level
        department() BelongsTo
        courses() HasMany
        cpls() HasMany
    }

    class Course {
        +SD HF
        string code
        string name
        bool is_pbl
        studyProgram() BelongsTo
        cpmks() HasMany
        rubrics() HasMany
    }

    class AcademicTerm {
        +HF
        string code
        date start_date
        date end_date
        bool is_active
    }

    class Cpl {
        +SD
        string code
        string name
        studyProgram() BelongsTo
        cpmks() BelongsToMany
    }

    class Cpmk {
        +SD
        string code
        string name
        course() BelongsTo
        cpls() BelongsToMany
        attainments() HasMany
    }

    class User {
        +SD HF HR LA
        string email
        string nim
        string nip
        string google_id
        string auth_provider
        gitIdentities() HasMany
        logbooks() HasMany
        peerAssessmentsGiven() HasMany
        peerAssessmentsReceived() HasMany
        selfAssessments() HasMany
        reflections() HasMany
        contributions() HasMany
        isStudent() bool
        isLecturer() bool
    }

    class ScheduleTemplate {
        +HF
        string name
        int total_weeks
        bool is_default
        milestones() HasMany
    }

    class TemplateMilestone {
        string label
        int week_offset
        bool is_gate
        bool is_proposal
        bool is_defense
        decimal weight
        template() BelongsTo
    }

    Department "1" --> "*" StudyProgram : studyPrograms
    StudyProgram "1" --> "*" Course : courses
    StudyProgram "1" --> "*" Cpl : cpls
    Course "1" --> "*" Cpmk : cpmks
    Cpmk "*" --> "*" Cpl : cpmk_cpl pivot
    ScheduleTemplate "1" --> "*" TemplateMilestone : milestones
```

---

## Domain 2 — PBL Block Structure

```mermaid
classDiagram
    class PblBlock {
        +SD
        string name
        enum status
        int max_teams_per_project
        studyProgram() BelongsTo
        academicTerm() BelongsTo
        scheduleTemplate() BelongsTo
        coordinator() BelongsTo
        blockCourses() HasMany
        blockLecturers() HasMany
        enrollments() HasMany
        milestones() HasMany
        projects() HasMany
        teams() HasMany
        courses() BelongsToMany
        rubrics() HasMany
    }

    class BlockCourse {
        decimal grade_weight
        pblBlock() BelongsTo
        course() BelongsTo
    }

    class BlockLecturer {
        bool is_coordinator
        pblBlock() BelongsTo
        user() BelongsTo
        course() BelongsTo
    }

    class Enrollment {
        +SD
        string class_name
        timestamp enrolled_at
        pblBlock() BelongsTo
        user() BelongsTo
    }

    class Project {
        +SD LA
        string title
        string slug
        enum type
        enum sharing_mode
        int max_team_size
        int max_teams
        enum status
        enum visibility
        array metadata
        pblBlock() BelongsTo
        proposedBy() BelongsTo
        mentor() BelongsTo
        projectCourses() HasMany
        proposals() HasMany
        latestProposal() HasOne
        teams() HasMany
    }

    class ProjectProposal {
        +SD
        string proposer_role
        enum status
        array metadata
        project() BelongsTo
        proposer() BelongsTo
        reviewer() BelongsTo
    }

    class Milestone {
        +HF
        string label
        date due_date
        bool is_gate
        bool is_proposal
        bool is_defense
        decimal weight
        enum status
        pblBlock() BelongsTo
        gate() HasOne
        template() HasOne
        feedbacks() HasMany
        gates() HasMany
        deliverables() HasMany
    }

    PblBlock "1" --> "*" BlockCourse : blockCourses
    PblBlock "1" --> "*" BlockLecturer : blockLecturers
    PblBlock "1" --> "*" Enrollment : enrollments
    PblBlock "1" --> "*" Project : projects
    PblBlock "1" --> "*" Milestone : milestones
    Project "1" --> "*" ProjectProposal : proposals
```

---

## Domain 3 — Team (Hub)

> `Team` is the central hub with 20 outbound relationships.

```mermaid
classDiagram
    class Team {
        +SD HF LA
        string name
        string slug
        string code
        enum status
        int max_members
        enum join_mode
        block() BelongsTo
        project() BelongsTo
        members() HasMany
        leader() HasOne
        users() BelongsToMany
        tasks() HasMany
        gates() HasMany
        feedbacks() HasMany
        deliverables() HasMany
        assessments() HasMany
        cpmkAttainments() HasMany
        cplAttainments() HasMany
        repositories() HasMany
        logbooks() HasMany
        consultations() HasMany
        peerAssessments() HasMany
        selfAssessments() HasMany
        reflections() HasMany
        contributions() HasMany
        isFull() bool
    }

    class TeamMember {
        +HF
        enum role
        timestamp joined_at
        team() BelongsTo
        user() BelongsTo
    }

    Team "1" --> "*" TeamMember : members
    Team "*" --> "*" User : users via team_members
```

---

## Domain 4 — Kanban, Gates & Checklists

```mermaid
classDiagram
    class Task {
        +SD HF
        string title
        enum column
        int sort_order
        enum priority
        date due_date
        team() BelongsTo
        milestone() BelongsTo
        assignedTo() BelongsTo
    }

    class MilestoneGate {
        +HF
        enum status
        timestamp approved_at
        text notes
        milestone() BelongsTo
        team() BelongsTo
        approvedBy() BelongsTo
    }

    class DeliverableTemplate {
        +HF
        string title
        milestone() BelongsTo
        items() HasMany
    }

    class ChecklistItem {
        +HF
        string label
        int sort_order
        template() BelongsTo
        completions() HasMany
    }

    class TeamChecklistCompletion {
        +HF
        timestamp completed_at
        item() BelongsTo
        team() BelongsTo
        completedBy() BelongsTo
    }

    class MilestoneFeedback {
        +SD HF
        text content
        enum status
        timestamp acknowledged_at
        timestamp resolved_at
        milestone() BelongsTo
        team() BelongsTo
        givenBy() BelongsTo
    }

    Milestone "1" --> "*" Task : scopes
    Milestone "1" --> "*" MilestoneGate : gates
    Milestone "1" --> "0..1" DeliverableTemplate : template
    Milestone "1" --> "*" MilestoneFeedback : feedbacks
    DeliverableTemplate "1" --> "*" ChecklistItem : items
    ChecklistItem "1" --> "*" TeamChecklistCompletion : completions
```

---

## Domain 5 — Deliverables & Grading Engine

```mermaid
classDiagram
    class Deliverable {
        +SD HF MM
        string title
        enum status
        int version
        timestamp submitted_at
        timestamp accepted_at
        team() BelongsTo
        milestone() BelongsTo
        versions() HasMany
        latestVersion() HasOne
        revisionRequests() HasMany
        assessments() HasMany
    }

    class DeliverableVersion {
        +HF MM
        int version
        text notes
        enum status
        text reviewer_notes
        deliverable() BelongsTo
        submittedBy() BelongsTo
        reviewer() BelongsTo
    }

    class RevisionRequest {
        +HF
        text reason
        enum status
        timestamp addressed_at
        deliverable() BelongsTo
        requestedBy() BelongsTo
    }

    class Rubric {
        +SD HF
        string name
        array definition
        bool is_active
        course() BelongsTo
        block() BelongsTo
        assessments() HasMany
    }

    class Assessment {
        +SD HF
        array scores
        decimal total_score
        text feedback
        timestamp graded_at
        rubric() BelongsTo
        deliverable() BelongsTo
        team() BelongsTo
        evaluator() BelongsTo
    }

    class CpmkAttainment {
        +HF
        decimal score
        timestamp computed_at
        team() BelongsTo
        cpmk() BelongsTo
    }

    class CplAttainment {
        +HF
        decimal score
        timestamp computed_at
        team() BelongsTo
        cpl() BelongsTo
    }

    Deliverable "1" --> "*" DeliverableVersion : versions
    Deliverable "1" --> "*" RevisionRequest : revisionRequests
    Deliverable "1" --> "*" Assessment : assessments
    Rubric "1" --> "*" Assessment : applied in
    Team "1" --> "*" CpmkAttainment : cpmkAttainments
    Team "1" --> "*" CplAttainment : cplAttainments
```

---

## Domain 6 — Logbook & Evidence

```mermaid
classDiagram
    class Repository {
        +HF
        enum provider
        string url
        string default_branch
        text token_encrypted
        team() BelongsTo
        commits() HasMany
    }

    class GitIdentity {
        +HF
        enum provider
        string username
        string email
        user() BelongsTo
    }

    class Commit {
        +HF
        string hash
        string author_email
        string author_name
        timestamp committed_at
        repository() BelongsTo
    }

    class Logbook {
        +SD HF
        int week
        text activity
        decimal hours
        enum status
        timestamp locked_at
        timestamp verified_at
        text rejection_reason
        team() BelongsTo
        user() BelongsTo
        milestone() BelongsTo
        evidences() HasMany
        verifiedBy() BelongsTo
    }

    class LogbookEvidence {
        +HF
        enum type
        string ref
        string commit_hash
        enum verification_status
        array checks
        logbook() BelongsTo
        verifiedBy() BelongsTo
    }

    class Consultation {
        +SD HF
        timestamp scheduled_at
        string topic
        text notes
        array action_items
        enum status
        team() BelongsTo
        milestone() BelongsTo
        lecturer() BelongsTo
    }

    Repository "1" --> "*" Commit : caches
    Logbook "1" --> "*" LogbookEvidence : evidenced by
```

---

## Domain 7 — Peer / Contribution / Analytics

```mermaid
classDiagram
    class PeerAssessment {
        +SD HF
        array responses
        decimal total_score
        timestamp submitted_at
        milestone() BelongsTo
        evaluator() BelongsTo
        evaluatee() BelongsTo
        team() BelongsTo
    }

    class SelfAssessment {
        +SD HF
        array responses
        decimal total_score
        timestamp submitted_at
        milestone() BelongsTo
        user() BelongsTo
        team() BelongsTo
    }

    class Reflection {
        +SD HF
        array responses
        timestamp submitted_at
        milestone() BelongsTo
        user() BelongsTo
        team() BelongsTo
    }

    class Contribution {
        +HF
        string scope
        decimal logbook_hours
        int verified_commits
        int tasks_completed
        decimal peer_score
        decimal self_score
        decimal contribution_factor
        timestamp computed_at
        team() BelongsTo
        user() BelongsTo
        milestone() BelongsTo
    }
```
