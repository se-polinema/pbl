# Entity-Relationship Diagram

Split into 7 domain sub-diagrams for readability. Each diagram is self-contained.  
FK edges to tables in **other domains** are shown as dashed references (`}o..||`).  
JSONB columns are annotated `"jsonb"`.

## Keys

`users` and every domain table have a `uuid` primary key holding a UUIDv7, so that no id in a URL can be guessed from another; columns that reference them, polymorphic ones included, are `uuid` too. A UUIDv7 does reveal when the record was made.

- A model uses `HasUuids`. A many-to-many relation over a pivot table with its own `id` adds `->using(UuidPivot::class)`, because `attach()` cannot fill a UUID otherwise.
- Validate an id as `bail|uuid|exists:…`, and pass any other id from a request through `App\Support\Uuid`: PostgreSQL raises an error when a `uuid` column is compared with something else.
- Do not use `latestOfMany()` or `ofMany()`: they aggregate the key with `MAX`, which PostgreSQL has not for `uuid`.
- Every foreign key column has an index that starts with it (PostgreSQL creates none); `SchemaConstraintTest` fails when one is missing.
- Deleting an academic term, study program or schedule template that a PBL block uses is refused, and so is a hard delete of a user who has grades (assessments, defense scores), logbooks or peer or self assessments. Accounts are soft deleted.
- Integer keys remain only where nothing domain-specific addresses them: `roles`, `permissions`, queue tables, `activity_log.id` and `media.id`. Files are stored and addressed by `media.uuid`.

---

## Domain 1 — Org & Academic

```mermaid
erDiagram
    departments {
        uuid id PK
        string code UK
        string name
        string short_name
        timestamp deleted_at
    }

    study_programs {
        uuid id PK
        uuid department_id FK
        string code UK
        string name
        string short_name
        enum level "D3|D4|S1"
        text vision
        text mission
        timestamp deleted_at
    }

    courses {
        uuid id PK
        uuid study_program_id FK
        string code UK
        string name
        int credits
        int semester
        boolean is_pbl
        timestamp deleted_at
    }

    academic_terms {
        uuid id PK
        string code UK
        string name
        enum semester_type "ganjil|genap"
        string academic_year
        date start_date
        date end_date
        boolean is_active
    }

    schedule_templates {
        uuid id PK
        string name
        int total_weeks
        boolean is_default
    }

    template_milestones {
        uuid id PK
        uuid schedule_template_id FK
        string label
        tinyint week_offset
        tinyint sort_order
        boolean is_gate
        boolean is_proposal
        boolean is_defense
        decimal weight "5,2"
    }

    cpls {
        uuid id PK
        uuid study_program_id FK
        string code
        string name
        text description
        int sort_order
        timestamp deleted_at
    }

    cpmks {
        uuid id PK
        uuid course_id FK
        string code
        string name
        text description
        int sort_order
        timestamp deleted_at
    }

    cpmk_cpl {
        uuid cpmk_id FK
        uuid cpl_id FK
    }

    users {
        uuid id PK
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
        uuid id PK
        uuid study_program_id FK
        uuid academic_term_id FK
        uuid schedule_template_id FK
        uuid coordinator_id FK "nullable → users"
        string name
        enum status "setup|proposal|active|grading|completed"
        int max_teams_per_project
        timestamp deleted_at
    }

    block_courses {
        uuid id PK
        uuid pbl_block_id FK
        uuid course_id FK
        decimal grade_weight "5,2"
    }

    block_lecturers {
        uuid id PK
        uuid pbl_block_id FK
        uuid user_id FK
        uuid course_id FK
        boolean is_coordinator
    }

    enrollments {
        uuid id PK
        uuid pbl_block_id FK
        uuid user_id FK
        string class_name
        timestamp enrolled_at
        timestamp deleted_at
    }

    projects {
        uuid id PK
        uuid pbl_block_id FK
        uuid proposed_by_id FK "nullable → users"
        uuid mentor_id FK "nullable → users"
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
        uuid id PK
        uuid project_id FK
        uuid course_id FK
        decimal grade_weight "5,2"
    }

    project_proposals {
        uuid id PK
        uuid project_id FK
        uuid proposer_id FK "→ users"
        string proposer_role
        enum status "draft|submitted|under_review|approved|rejected|revision_requested"
        uuid reviewer_id FK "nullable → users"
        timestamp reviewed_at
        jsonb metadata "jsonb"
        timestamp deleted_at
    }

    milestones {
        uuid id PK
        uuid pbl_block_id FK
        uuid template_milestone_id FK "nullable"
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
        uuid id PK
        uuid pbl_block_id FK
        uuid project_id FK "nullable"
        string name
        string slug UK
        string code
        enum status "forming|active|completed"
        int max_members
        enum join_mode "open|lecturer_assign"
        timestamp deleted_at
    }

    team_members {
        uuid id PK
        uuid team_id FK
        uuid user_id FK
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
        uuid id PK
        uuid team_id FK
        uuid milestone_id FK
        string title
        text description
        enum column "todo|in_progress|review|done"
        smallint sort_order
        uuid assigned_to_id FK "nullable → users"
        date due_date
        enum priority "low|medium|high"
        timestamp deleted_at
    }

    milestone_gates {
        uuid id PK
        uuid milestone_id FK
        uuid team_id FK
        enum status "pending|approved|rejected"
        uuid approved_by_id FK "nullable → users"
        timestamp approved_at
        text notes
    }

    deliverable_templates {
        uuid id PK
        uuid milestone_id FK
        string title
        text description
    }

    checklist_items {
        uuid id PK
        uuid deliverable_template_id FK
        string label
        text description
        tinyint sort_order
    }

    team_checklist_completions {
        uuid id PK
        uuid checklist_item_id FK
        uuid team_id FK
        uuid completed_by_id FK "nullable → users"
        timestamp completed_at
    }

    milestone_feedbacks {
        uuid id PK
        uuid milestone_id FK
        uuid team_id FK
        uuid given_by_id FK "→ users"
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
        uuid id PK
        uuid team_id FK
        uuid milestone_id FK
        string title
        enum status "draft|submitted|under_review|revision_requested|accepted|rejected"
        timestamp submitted_at
        timestamp accepted_at
        smallint version
        timestamp deleted_at
    }

    deliverable_versions {
        uuid id PK
        uuid deliverable_id FK
        smallint version
        uuid submitted_by_id FK "nullable → users"
        text notes
        enum status "submitted|revision_requested|accepted|rejected"
        uuid reviewer_id FK "nullable → users"
        text reviewer_notes
        timestamp reviewed_at
    }

    revision_requests {
        uuid id PK
        uuid deliverable_id FK
        uuid requested_by_id FK "→ users"
        text reason
        enum status "open|addressed|closed"
        timestamp addressed_at
    }

    rubrics {
        uuid id PK
        uuid course_id FK
        uuid pbl_block_id FK
        string name
        jsonb definition "jsonb — criteria[]→{id,name,cpmk_id,weight,levels[]}"
        boolean is_active
        timestamp deleted_at
    }

    assessments {
        uuid id PK
        uuid rubric_id FK
        uuid deliverable_id FK
        uuid team_id FK
        uuid evaluator_id FK "→ users"
        jsonb scores "jsonb — {criterion_id: 1-4}"
        decimal total_score "5,2 — 0-100"
        text feedback
        timestamp graded_at
        timestamp deleted_at
    }

    cpmk_attainments {
        uuid id PK
        uuid team_id FK
        uuid cpmk_id FK
        decimal score "5,2 — 0-100"
        timestamp computed_at
    }

    cpl_attainments {
        uuid id PK
        uuid team_id FK
        uuid cpl_id FK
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

Unique keys: `deliverables` (team_id, milestone_id); `deliverable_versions` (deliverable_id, version); `rubrics` (course_id, pbl_block_id); `assessments` (rubric_id, deliverable_id, evaluator_id), so a grade belongs to one deliverable and grading it again replaces it; `cpmk_attainments` (team_id, cpmk_id); `cpl_attainments` (team_id, cpl_id).

---

## Domain 6 — Logbook & Evidence

```mermaid
erDiagram
    repositories {
        uuid id PK
        uuid team_id FK
        enum provider "github|gitlab"
        string url
        string default_branch
        text token_encrypted "nullable"
    }

    git_identities {
        uuid id PK
        uuid user_id FK
        enum provider "github|gitlab"
        string username
        string email
    }

    commits {
        uuid id PK
        uuid repository_id FK
        string hash "40 chars, UK per repo"
        string author_email
        string author_name
        text message
        timestamp committed_at
    }

    logbooks {
        uuid id PK
        uuid team_id FK
        uuid user_id FK
        uuid milestone_id FK
        tinyint week
        text activity
        decimal hours "4,1"
        enum status "draft|submitted|verified|rejected"
        timestamp submitted_at
        timestamp locked_at
        timestamp verified_at
        uuid verified_by_id FK "nullable → users"
        text rejection_reason
        timestamp deleted_at
    }

    logbook_evidences {
        uuid id PK
        uuid logbook_id FK
        enum type "git_commit|file|url|task_ref"
        string ref "nullable"
        uuid media_uuid "nullable — soft ref to media.uuid"
        string commit_hash "40 chars, nullable"
        string author_email
        timestamp committed_at
        enum verification_status "pending|verified|failed|manual"
        jsonb checks "jsonb — {commit_exists,author_match,in_window,duplicate}"
        uuid verified_by_id FK "nullable → users"
        timestamp verified_at
    }

    consultations {
        uuid id PK
        uuid team_id FK
        uuid milestone_id FK "nullable"
        uuid lecturer_id FK "→ users"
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

Unique keys: `repositories` (team_id, provider, url); `git_identities` (user_id, provider); `commits` (repository_id, hash).

---

## Domain 7 — Peer / Contribution / Analytics

```mermaid
erDiagram
    peer_assessments {
        uuid id PK
        uuid milestone_id FK
        uuid evaluator_id FK "→ users"
        uuid evaluatee_id FK "→ users"
        uuid team_id FK
        jsonb responses "jsonb — {contribution,communication,quality,comment}"
        decimal total_score "5,2 — 0-100"
        timestamp submitted_at
        timestamp deleted_at
    }

    self_assessments {
        uuid id PK
        uuid milestone_id FK
        uuid user_id FK
        uuid team_id FK
        jsonb responses "jsonb — {contribution,communication,quality,comment}"
        decimal total_score "5,2 — 0-100"
        timestamp submitted_at
        timestamp deleted_at
    }

    reflections {
        uuid id PK
        uuid milestone_id FK
        uuid user_id FK
        uuid team_id FK
        jsonb responses "jsonb — {what_went_well,what_to_improve,learning_outcome,rating}"
        timestamp submitted_at
        timestamp deleted_at
    }

    contributions {
        uuid id PK
        uuid team_id FK
        uuid user_id FK
        uuid milestone_id FK "nullable — null = overall"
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

Unique keys: `peer_assessments` (milestone_id, evaluator_id, evaluatee_id); `self_assessments` and `reflections` (milestone_id, user_id, team_id); `contributions` has two partial keys, (team_id, user_id) where `milestone_id` is null and (team_id, user_id, milestone_id) where it is not.

---

## Framework Tables (cross-cutting)

| Table | Purpose | Notable columns |
|---|---|---|
| `notifications` | Laravel DB notifications | uuid PK, morphs `notifiable`, `data` JSON, `read_at` |
| `activity_log` | Spatie audit trail | morphs `subject`/`causer`, `description`, `properties` JSON |
| `media` | Spatie MediaLibrary files | integer `id`, `uuid` (path and URL), morphs `model`, `collection_name`, `disk`, `file_name` |
| `permissions` / `roles` | Spatie RBAC | 5 roles: student, lecturer, program_coordinator, kaprodi, kajur |
| `model_has_roles` | Polymorphic role pivot | model_type / model_id |
| `jobs` / `failed_jobs` | Queue | standard Laravel queue tables |
