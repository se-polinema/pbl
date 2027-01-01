/*
 * The one map from a status value to its tone and words (PRD-06). Values are the
 * cases of the enums in app/Enums. `key` is the translation key of PRD-08;
 * `label` is the English text until then.
 */
const DOMAINS = {
    block: { setup: 'neutral', proposal: 'info', active: 'success', grading: 'warning', completed: 'neutral' },
    comment: { pending: 'warning', approved: 'success', rejected: 'danger' },
    consultation: { scheduled: 'info', held: 'success', cancelled: 'neutral' },
    defense: { scheduled: 'info', in_progress: 'warning', completed: 'success' },
    defenseVerdict: { pass: 'success', revise: 'warning', fail: 'danger' },
    deliverable: { draft: 'neutral', submitted: 'info', under_review: 'warning', revision_requested: 'warning', accepted: 'success', rejected: 'danger' },
    deliverableVersion: { submitted: 'info', revision_requested: 'warning', accepted: 'success', rejected: 'danger' },
    evidenceVerification: { pending: 'warning', verified: 'success', failed: 'danger', manual: 'info' },
    feedback: { open: 'warning', acknowledged: 'info', resolved: 'success' },
    gate: { pending: 'warning', approved: 'success', rejected: 'danger' },
    logbook: { draft: 'neutral', submitted: 'info', needs_revision: 'warning', verified: 'success' },
    logbookWeek: { empty: 'neutral', draft: 'neutral', submitted: 'info', needs_revision: 'warning', verified: 'success', no_activity: 'neutral' },
    milestone: { upcoming: 'neutral', open: 'info', closed: 'neutral' },
    obeReport: { draft: 'neutral', finalized: 'success' },
    originality: { pending: 'neutral', processing: 'info', completed: 'success', failed: 'danger' },
    project: { draft: 'neutral', proposed: 'info', reviewing: 'warning', approved: 'success', rejected: 'danger', active: 'success', completed: 'neutral' },
    proposal: { draft: 'neutral', submitted: 'info', under_review: 'warning', approved: 'success', rejected: 'danger', revision_requested: 'warning' },
    revisionRequest: { open: 'warning', addressed: 'info', closed: 'neutral' },
    student: { active: 'success', on_leave: 'warning', left: 'neutral', graduated: 'info' },
    task: { todo: 'neutral', in_progress: 'info', review: 'warning', done: 'success' },
    taskPriority: { low: 'neutral', medium: 'info', high: 'danger' },
    team: { forming: 'info', active: 'success', completed: 'neutral' },
};

const LABELS = { todo: 'To do', in_progress: 'In progress', empty: 'Empty', no_activity: 'No activity planned' };

const sentence = (value) => LABELS[value] ?? value.charAt(0).toUpperCase() + value.slice(1).replaceAll('_', ' ');

export const STATUS_DOMAINS = DOMAINS;

export function statusOf(domain, value) {
    return {
        tone: DOMAINS[domain]?.[value] ?? 'neutral',
        key: `status.${domain}.${value}`,
        label: sentence(value),
    };
}
