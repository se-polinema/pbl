/*
 * The kinds of item on the Approvals list, in its order; `key` is a case of
 * App\Enums\ApprovalType. `row` names the dashboard row, `action` the link of an
 * item that is done on another page.
 */
export const APPROVAL_TYPES = [
    { key: 'proposals', label: 'Proposals', row: 'Proposals to review' },
    { key: 'students', label: 'Without a team', row: 'Students without a team' },
    { key: 'milestones', label: 'Milestones', row: 'Milestones to open or close' },
    { key: 'defenses', label: 'Defenses to schedule', row: 'Defenses to schedule', action: 'Schedule' },
    { key: 'classes', label: 'Classes without a lecturer', row: 'Classes no lecturer covers', action: 'Assign lecturers' },
    {
        key: 'verdicts', label: 'Verdicts missing', row: 'Defenses without a verdict', action: 'View defense',
        description: 'The block coordinator lecturer sets the verdict; this is to follow up.',
    },
];
