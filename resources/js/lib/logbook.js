/* Words for logbook values; the values are the cases of the enums in app/Enums. */
export const REASONS = [
    { value: 'full_class_day', label: 'Full class day' },
    { value: 'sick', label: 'Sick' },
    { value: 'leave', label: 'Leave' },
    { value: 'other', label: 'Other (write a note)' },
];

export const reasonLabel = (value) => ({ full_class_day: 'Full class day', sick: 'Sick', leave: 'Leave', other: 'Other' })[value] ?? value;

/** "Sick 2, Leave 1" from {sick: 2, leave: 1, other: 0}. */
export const markSummary = (marks) => Object.entries(marks ?? {})
    .filter(([, count]) => count > 0)
    .map(([reason, count]) => `${reasonLabel(reason)} ${count}`)
    .join(', ');

/** The week strip: a word short enough for a narrow cell, and the full one for its name. */
export const STRIP = {
    empty: { short: 'Empty', full: 'empty', cell: 'border-border-strong text-muted' },
    draft: { short: 'Started', full: 'in progress', cell: 'border-border-strong bg-surface-sunken text-text' },
    submitted: { short: 'Sent', full: 'submitted', cell: 'border-transparent bg-info-subtle text-info-text' },
    needs_revision: { short: 'Revise', full: 'needs revision', cell: 'border-transparent bg-warning-subtle text-warning-text' },
    verified: { short: 'Verified', full: 'verified', cell: 'border-transparent bg-success-subtle text-success-text' },
    no_activity: { short: 'Off', full: 'no activity planned', cell: 'border-dashed border-border text-subtle' },
};

export const stripName = (week) => `Week ${week.number}: ${STRIP[week.status].full}${week.late ? ', late' : ''}`;

export const coverageText = ({ reviewed, expected }) => `${reviewed} of ${expected} ${expected === 1 ? 'lecturer' : 'lecturers'} reviewed`;
