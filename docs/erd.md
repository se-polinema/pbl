# Entity-Relationship Diagram

Split into 7 domain sub-diagrams for readability. Each diagram is self-contained.  
FK edges to tables in **other domains** are shown as dashed references (`}o..||`).  
JSONB columns are annotated `"jsonb"`.

---

## Domain 1 — Org & Academic

```mermaid
erDiagram
    departments {
        bigint id PK
        string code UK
        string name
        string short_name
        timestamp deleted_at
    }

    study_programs {
        bigint id PK
        bigint department_id FK
        string code UK
        string name
        string short_name
        enum level "D3|D4|S1"
        text vision
        text mission
        timestamp deleted_at
    }

    courses {
        bigint id PK
        bigint study_program_id FK
        string code UK
        string name
        int credits
        int semester
        boolean is_pbl
        timestamp deleted_at
    }

    academic_terms {
        bigint id PK
        string code UK
        string name
        enum semester_type "ganjil|genap"
        string academic_year
        date start_date
        date end_date
        boolean is_active
    }

    schedule_templates {
        bigint id PK
        string name
        int total_weeks
        boolean is_default
    }

    template_milestones {
        bigint id PK
        bigint schedule_template_id FK
        string label
        tinyint week_offset
        tinyint sort_order
        boolean is_gate
        boolean is_proposal
        boolean is_defense
        decimal weight "5,2"
    }

    cpls {
        bigint id PK
        bigint study_program_id FK
        string code
        string name
        text description
        int sort_order
        timestamp deleted_at
    }

    cpmks {
        bigint id PK
        bigint course_id FK
        string code
        string name
        text description
        int sort_order
        timestamp deleted_at
    }

    cpmk_cpl {
        bigint cpmk_id FK
        bigint cpl_id FK
    }

    users {
        bigint id PK
        string name
        string email UK
        string nim UK "nullable"
        string nip UK "nullable"
        string google_id UK "nullable"
        string avatar
        string auth_provider
        timestamp deleted_at
    }

    departments ||--o{ study_programs : "has"
    study_programs ||--o{ courses : "offers"
    study_programs ||--o{ cpls : "defines"
    courses ||--o{ cpmks : "has"
    cpmks }o--o{ cpls : "cpmk_cpl pivot"
    schedule_templates ||--o{ template_milestones : "defines"
```

---

## Domain 2 — PBL Structure

```mermaid
erDiagram
    pbl_blocks {
        bigint id PK
        bigint study_program_id FK
        bigint academic_term_id FK
        bigint schedule_template_id FK
        bigint coordinator_id FK "nullable → users"
        string name
        enum status "setup|proposal|active|grading|completed"
        int max_teams_per_project
        timestamp deleted_at
    }

    block_courses {
        bigint id PK
        bigint pbl_block_id FK
        bigint course_id FK
        decimal grade_weight "5,2"
    }

    block_lecturers {
        bigint id PK
        bigint pbl_block_id FK
        bigint user_id FK
        bigint course_id FK
        boolean is_coordinator
    }

    enrollments {
        bigint id PK
        bigint pbl_block_id FK
        bigint user_id FK
        string class_name
        timestamp enrolled_at
        timestamp deleted_at
    }

    projects {
        bigint id PK
        bigint pbl_block_id FK
        bigint proposed_by_id FK "nullable → users"
        bigint mentor_id FK "nullable → users"
        string title
        string slug UK
        enum type "internal|industry"
        enum sharing_mode "exclusive|shared"
        int max_team_size
        int max_teams
        enum status "draft|proposed|reviewing|approved|rejected|active|completed"
        enum visibility "private|public|featured"
        jsonb metadata "jsonb"
        timestamp deleted_at
    }

    project_courses {
        bigint id PK
        bigint project_id FK
        bigint course_id FK
        decimal grade_weight "5,2"
    }

    project_proposals {
        bigint id PK
        bigint project_id FK
        bigint proposer_id FK "→ users"
        string proposer_role
        enum status "draft|submitted|under_review|approved|rejected|revision_requested"
        bigint reviewer_id FK "nullable → users"
        timestamp reviewed_at
        jsonb metadata "jsonb"
        timestamp deleted_at
    }

    milestones {
        bigint id PK
        bigint pbl_block_id FK
        bigint template_milestone_id FK "nullable"
        string label
        date due_date
        tinyint week_offset
        tinyint sort_order
        boolean is_gate
        boolean is_proposal
        boolean is_defense
        boolean approval_required
        decimal weight "5,2"
        enum status "upcoming|open|closed"
    }

    pbl_blocks ||--o{ block_courses : "bundles"
    pbl_blocks ||--o{ block_lecturers : "assigns"
    pbl_blocks ||--o{ enrollments : "enrolls"
    pbl_blocks ||--o{ projects : "contains"
    pbl_blocks ||--o{ milestones : "generates"
    projects ||--o{ project_courses : "covers"
    projects ||--o{ project_proposals : "submitted as"
```

---

## Domain 3 — Teams

```mermaid
erDiagram
    teams {
        bigint id PK
        bigint pbl_block_id FK
        bigint project_id FK "nullable"
        string name
        string slug UK
        string code
        enum status "forming|active|completed"
        int max_members
        enum join_mode "open|lecturer_assign"
        timestamp deleted_at
    }

    team_members {
        bigint id PK
        bigint team_id FK
        bigint user_id FK
        enum role "leader|member"
        timestamp joined_at
    }

    teams ||--o{ team_members : "has"
    teams }o--|| pbl_blocks : "belongs to"
    teams }o--o| projects : "works on"
    team_members }o--|| users : "is"
```

---

## Domain 4 — Milestones, Kanban & Gates

```mermaid
erDiagram
    tasks {
        bigint id PK
        bigint team_id FK
        bigint milestone_id FK
        string title
        text description
        enum column "todo|in_progress|review|done"
        smallint sort_order
        bigint assigned_to_id FK "nullable → users"
        date due_date
        enum priority "low|medium|high"
        timestamp deleted_at
    }

    milestone_gates {
        bigint id PK
        bigint milestone_id FK
        bigint team_id FK
        enum status "pending|approved|rejected"
        bigint approved_by_id FK "nullable → users"
        timestamp approved_at
        text notes
    }

    deliverable_templates {
        bigint id PK
        bigint milestone_id FK
        string title
        text description
    }

    checklist_items {
        bigint id PK
        bigint deliverable_template_id FK
        string label
        text description
        tinyint sort_order
    }

    team_checklist_completions {
        bigint id PK
        bigint checklist_item_id FK
        bigint team_id FK
        bigint completed_by_id FK "nullable → users"
        timestamp completed_at
    }

    milestone_feedbacks {
        bigint id PK
        bigint milestone_id FK
        bigint team_id FK
        bigint given_by_id FK "→ users"
        text content
        enum status "open|acknowledged|resolved"
        timestamp acknowledged_at
        timestamp resolved_at
        timestamp deleted_at
    }

    milestones ||--o{ tasks : "scopes"
    milestones ||--o{ milestone_gates : "gates"
    milestones ||--o| deliverable_templates : "has template"
    milestones ||--o{ milestone_feedbacks : "receives"
    deliverable_templates ||--o{ checklist_items : "defines"
    checklist_items ||--o{ team_checklist_completions : "tracked by"
    teams ||--o{ tasks : "owns"
    teams ||--o{ milestone_gates : "gated per"
    teams ||--o{ milestone_feedbacks : "receives"
    teams ||--o{ team_checklist_completions : "completes"
```

---

## Domain 5 — Deliverables & Grading

```mermaid
erDiagram
    deliverables {
        bigint id PK
        bigint team_id FK
        bigint milestone_id FK
        string title
        enum status "draft|submitted|under_review|revision_requested|accepted|rejected"
        timestamp submitted_at
        timestamp accepted_at
        smallint version
        timestamp deleted_at
    }

    deliverable_versions {
        bigint id PK
        bigint deliverable_id FK
        smallint version
        bigint submitted_by_id FK "nullable → users"
        text notes
        enum status "submitted|revision_requested|accepted|rejected"
        bigint reviewer_id FK "nullable → users"
        text reviewer_notes
        timestamp reviewed_at
    }

    revision_requests {
        bigint id PK
        bigint deliverable_id FK
        bigint requested_by_id FK "→ users"
        text reason
        enum status "open|addressed|closed"
        timestamp addressed_at
    }

    rubrics {
        bigint id PK
        bigint course_id FK
        bigint pbl_block_id FK
        string name
        jsonb definition "jsonb — criteria[]→{id,name,cpmk_id,weight,levels[]}"
        boolean is_active
        timestamp deleted_at
    }

    assessments {
        bigint id PK
        bigint rubric_id FK
        bigint deliverable_id FK "nullable"
        bigint team_id FK
        bigint evaluator_id FK "→ users"
        jsonb scores "jsonb — {criterion_id: 1-4}"
        decimal total_score "5,2 — 0-100"
        text feedback
        timestamp graded_at
        timestamp deleted_at
    }

    cpmk_attainments {
        bigint id PK
        bigint team_id FK
        bigint cpmk_id FK
        decimal score "5,2 — 0-100"
        timestamp computed_at
    }

    cpl_attainments {
        bigint id PK
        bigint team_id FK
        bigint cpl_id FK
        decimal score "5,2 — 0-100"
        timestamp computed_at
    }

    teams ||--o{ deliverables : "submits"
    milestones ||--o{ deliverables : "receives"
    deliverables ||--o{ deliverable_versions : "versioned as"
    deliverables ||--o{ revision_requests : "has"
    deliverables ||--o{ assessments : "graded via"
    rubrics ||--o{ assessments : "applied in"
    teams ||--o{ assessments : "graded"
    teams ||--o{ cpmk_attainments : "attains"
    teams ||--o{ cpl_attainments : "attains"
```

---

## Domain 6 — Logbook & Evidence

```mermaid
erDiagram
    repositories {
        bigint id PK
        bigint team_id FK
        enum provider "github|gitlab"
        string url
        string default_branch
        text token_encrypted "nullable"
    }

    git_identities {
        bigint id PK
        bigint user_id FK
        enum provider "github|gitlab"
        string username
        string email
    }

    commits {
        bigint id PK
        bigint repository_id FK
        string hash "40 chars, UK per repo"
        string author_email
        string author_name
        text message
        timestamp committed_at
    }

    logbooks {
        bigint id PK
        bigint team_id FK
        bigint user_id FK
        bigint milestone_id FK
        tinyint week
        text activity
        decimal hours "4,1"
        enum status "draft|submitted|verified|rejected"
        timestamp submitted_at
        timestamp locked_at
        timestamp verified_at
        bigint verified_by_id FK "nullable → users"
        text rejection_reason
        timestamp deleted_at
    }

    logbook_evidences {
        bigint id PK
        bigint logbook_id FK
        enum type "git_commit|file|url|task_ref"
        string ref "nullable"
        bigint media_id "nullable — soft ref to media"
        string commit_hash "40 chars, nullable"
        string author_email
        timestamp committed_at
        enum verification_status "pending|verified|failed|manual"
        jsonb checks "jsonb — {commit_exists,author_match,in_window,duplicate}"
        bigint verified_by_id FK "nullable → users"
        timestamp verified_at
    }

    consultations {
        bigint id PK
        bigint team_id FK
        bigint milestone_id FK "nullable"
        bigint lecturer_id FK "→ users"
        timestamp scheduled_at
        timestamp held_at
        int duration_minutes
        string topic
        text notes
        jsonb action_items "jsonb — [{text,done,assigned_to}]"
        enum status "scheduled|held|cancelled"
        timestamp deleted_at
    }

    teams ||--o{ repositories : "registers"
    teams ||--o{ logbooks : "journals"
    teams ||--o{ consultations : "holds"
    users ||--o{ git_identities : "maps"
    repositories ||--o{ commits : "caches"
    logbooks ||--o{ logbook_evidences : "evidenced by"
```

---

## Domain 7 — Peer / Contribution / Analytics

```mermaid
erDiagram
    peer_assessments {
        bigint id PK
        bigint milestone_id FK
        bigint evaluator_id FK "→ users"
        bigint evaluatee_id FK "→ users"
        bigint team_id FK
        jsonb responses "jsonb — {contribution,communication,quality,comment}"
        decimal total_score "5,2 — 0-100"
        timestamp submitted_at
        timestamp deleted_at
    }

    self_assessments {
        bigint id PK
        bigint milestone_id FK
        bigint user_id FK
        bigint team_id FK
        jsonb responses "jsonb — {contribution,communication,quality,comment}"
        decimal total_score "5,2 — 0-100"
        timestamp submitted_at
        timestamp deleted_at
    }

    reflections {
        bigint id PK
        bigint milestone_id FK
        bigint user_id FK
        bigint team_id FK
        jsonb responses "jsonb — {what_went_well,what_to_improve,learning_outcome,rating}"
        timestamp submitted_at
        timestamp deleted_at
    }

    contributions {
        bigint id PK
        bigint team_id FK
        bigint user_id FK
        bigint milestone_id FK "nullable — null = overall"
        string scope "overall|per_milestone"
        decimal logbook_hours "6,2"
        int verified_commits
        int tasks_completed
        decimal peer_score "5,2 nullable"
        decimal self_score "5,2 nullable"
        decimal contribution_factor "5,4 — clamped 0.5-1.5"
        timestamp computed_at
    }

    teams ||--o{ peer_assessments : "rates within"
    teams ||--o{ self_assessments : "self-rates"
    teams ||--o{ reflections : "reflects"
    teams ||--o{ contributions : "computes"
    milestones ||--o{ peer_assessments : "at"
    milestones ||--o{ self_assessments : "at"
    milestones ||--o{ reflections : "at"
```

---

## Framework Tables (cross-cutting)

| Table | Purpose | Notable columns |
|---|---|---|
| `notifications` | Laravel DB notifications | uuid PK, morphs `notifiable`, `data` JSON, `read_at` |
| `activity_log` | Spatie audit trail | morphs `subject`/`causer`, `description`, `properties` JSON |
| `media` | Spatie MediaLibrary files | morphs `model`, `collection_name`, `disk`, `file_name` |
| `permissions` / `roles` | Spatie RBAC | 5 roles: student, lecturer, program_coordinator, kaprodi, kajur |
| `model_has_roles` | Polymorphic role pivot | model_type / model_id |
| `jobs` / `failed_jobs` | Queue | standard Laravel queue tables |
