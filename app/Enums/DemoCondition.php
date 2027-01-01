<?php

namespace App\Enums;

/**
 * The situations a demo student can be tried in, each with the one account that
 * is in it. The demo seeder, the simulated SIAKAD chooser, the tests and the
 * table in README.md all follow this list.
 */
enum DemoCondition: string
{
    case NeverSignedIn = 'never_signed_in';
    case NameEmpty = 'name_empty';
    case NoBlock = 'no_block';
    case FinishedAndRunningBlock = 'finished_and_running_block';
    case Deactivated = 'deactivated';

    case BlockSetup = 'block_setup';
    case BlockProposal = 'block_proposal';
    case BlockActive = 'block_active';
    case BlockGrading = 'block_grading';
    case BlockCompleted = 'block_completed';

    case NoTeam = 'no_team';
    case FormingOpenTeam = 'forming_open_team';
    case LecturerAssignedTeam = 'lecturer_assigned_team';
    case TeamLeader = 'team_leader';
    case TeamMember = 'team_member';
    case OtherClass = 'other_class';

    case NoProject = 'no_project';
    case ProposalDraft = 'proposal_draft';
    case ProposalSubmitted = 'proposal_submitted';
    case ProposalUnderReview = 'proposal_under_review';
    case ProposalRevision = 'proposal_revision';
    case ProposalRejected = 'proposal_rejected';
    case ProposalApproved = 'proposal_approved';
    case IndustryProject = 'industry_project';

    case LogbookNone = 'logbook_none';
    case LogbookDraft = 'logbook_draft';
    case LogbookSubmitted = 'logbook_submitted';
    case LogbookVerified = 'logbook_verified';
    case LogbookNeedsRevision = 'logbook_needs_revision';

    case TasksEveryColumn = 'tasks_every_column';
    case TasksNone = 'tasks_none';
    case DeliverableNotSubmitted = 'deliverable_not_submitted';
    case DeliverableSubmitted = 'deliverable_submitted';
    case DeliverableRevision = 'deliverable_revision';
    case DeliverableAccepted = 'deliverable_accepted';
    case DeliverableRejected = 'deliverable_rejected';
    case GatePending = 'gate_pending';
    case GateApproved = 'gate_approved';
    case GateRejected = 'gate_rejected';

    case AssessmentDone = 'assessment_done';
    case AssessmentMissing = 'assessment_missing';
    case ContributionHigh = 'contribution_high';
    case ContributionLow = 'contribution_low';
    case GradesHidden = 'grades_hidden';
    case GradesReleased = 'grades_released';

    case ConsultationScheduled = 'consultation_scheduled';
    case ConsultationHeld = 'consultation_held';
    case ConsultationCancelled = 'consultation_cancelled';
    case DefenseScheduled = 'defense_scheduled';
    case DefensePassed = 'defense_passed';
    case DefenseRevise = 'defense_revise';
    case DefenseFailed = 'defense_failed';
    case ExpoFeedback = 'expo_feedback';
    case PublishedShowcase = 'published_showcase';

    case UnreadNotifications = 'unread_notifications';
    case NoNotifications = 'no_notifications';

    /** Number of the demo student (student{n}@demo.test) who is in this situation. */
    public function student(): int
    {
        return match ($this) {
            self::BlockActive, self::TeamLeader, self::LogbookSubmitted, self::TasksEveryColumn,
            self::DeliverableSubmitted, self::GatePending, self::AssessmentDone, self::ContributionHigh,
            self::ConsultationScheduled, self::DefenseScheduled, self::UnreadNotifications => 1,
            self::TeamMember, self::ProposalApproved, self::LogbookDraft, self::GradesHidden => 2,
            self::LogbookNeedsRevision => 3,
            self::LogbookVerified, self::TasksNone => 4,
            self::ContributionLow => 5,
            self::ConsultationHeld => 6,
            self::DeliverableRevision, self::GateRejected => 11,
            self::DeliverableRejected, self::AssessmentMissing, self::ConsultationCancelled => 16,
            self::BlockCompleted, self::DeliverableAccepted, self::GateApproved, self::GradesReleased,
            self::DefensePassed, self::ExpoFeedback, self::PublishedShowcase => 21,
            self::DefenseRevise => 33,
            self::BlockProposal, self::FormingOpenTeam, self::ProposalSubmitted => 37,
            self::LogbookNone => 38,
            self::ProposalRejected => 40,
            self::ProposalRevision => 42,
            self::LecturerAssignedTeam => 43,
            self::ProposalDraft => 46,
            self::NoTeam, self::NoProject => 47,
            self::ProposalUnderReview, self::IndustryProject => 49,
            self::BlockGrading, self::DeliverableNotSubmitted, self::DefenseFailed => 57,
            self::NeverSignedIn, self::NoNotifications => 63,
            self::NameEmpty => 64,
            self::NoBlock => 65,
            self::FinishedAndRunningBlock => 66,
            self::Deactivated => 67,
            self::BlockSetup => 68,
            self::OtherClass => 69,
        };
    }

    public function label(): string
    {
        return match ($this) {
            self::NeverSignedIn => 'Never signed in',
            self::NameEmpty => 'No name until first sign-in',
            self::NoBlock => 'Enrolled in no block',
            self::FinishedAndRunningBlock => 'In a finished and a running block',
            self::Deactivated => 'Deactivated, sign-in refused',
            self::BlockSetup => 'Block in setup',
            self::BlockProposal => 'Block taking proposals',
            self::BlockActive => 'Block active',
            self::BlockGrading => 'Block in grading',
            self::BlockCompleted => 'Block completed',
            self::NoTeam => 'No team',
            self::FormingOpenTeam => 'Forming open team',
            self::LecturerAssignedTeam => 'Lecturer-assigned team',
            self::TeamLeader => 'Team leader',
            self::TeamMember => 'Team member',
            self::OtherClass => 'Other class than the open teams, join refused',
            self::NoProject => 'No project or proposal',
            self::ProposalDraft => 'Own proposal in draft',
            self::ProposalSubmitted => 'Own proposal submitted',
            self::ProposalUnderReview => 'Own proposal under review',
            self::ProposalRevision => 'Own proposal to be revised',
            self::ProposalRejected => 'Own proposal rejected',
            self::ProposalApproved => 'Team project approved',
            self::IndustryProject => 'Industry project',
            self::LogbookNone => 'In a team, no logbook',
            self::LogbookDraft => 'Logbook draft',
            self::LogbookSubmitted => 'Logbook submitted',
            self::LogbookVerified => 'Logbooks verified',
            self::LogbookNeedsRevision => 'Logbook revision requested',
            self::TasksEveryColumn => 'Tasks in every column',
            self::TasksNone => 'No task assigned',
            self::DeliverableNotSubmitted => 'Deliverable not submitted',
            self::DeliverableSubmitted => 'Deliverable submitted',
            self::DeliverableRevision => 'Deliverable to be revised',
            self::DeliverableAccepted => 'Deliverable accepted',
            self::DeliverableRejected => 'Deliverable rejected',
            self::GatePending => 'Gate pending',
            self::GateApproved => 'Gate approved',
            self::GateRejected => 'Gate rejected',
            self::AssessmentDone => 'Peer and self assessment done',
            self::AssessmentMissing => 'Peer and self assessment missing',
            self::ContributionHigh => 'High contribution',
            self::ContributionLow => 'Low contribution',
            self::GradesHidden => 'Grades hidden',
            self::GradesReleased => 'Grades released',
            self::ConsultationScheduled => 'Consultation scheduled',
            self::ConsultationHeld => 'Consultation held',
            self::ConsultationCancelled => 'Consultation cancelled',
            self::DefenseScheduled => 'Defense scheduled',
            self::DefensePassed => 'Defense passed',
            self::DefenseRevise => 'Defense: revise',
            self::DefenseFailed => 'Defense failed',
            self::ExpoFeedback => 'Has expo feedback',
            self::PublishedShowcase => 'Published showcase',
            self::UnreadNotifications => 'Unread notifications',
            self::NoNotifications => 'No notifications',
        };
    }

    /** @return list<self> */
    public static function ofStudent(int $number): array
    {
        return array_values(array_filter(self::cases(), fn (self $condition) => $condition->student() === $number));
    }
}
