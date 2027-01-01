/*
 * The overview of OversightStats as rows of one table: department, study program,
 * level, class, block, team.
 * The figure columns are the same on every level, so they can be scanned down.
 */
const DELIVERABLES = {
    draft: 'draft',
    submitted: 'submitted',
    under_review: 'under review',
    revision_requested: 'revision requested',
    accepted: 'accepted',
    rejected: 'rejected',
};

// `flag` marks a figure that asks for attention when it is above zero.
export const FIGURES = [
    { key: 'students', label: 'Students' },
    { key: 'teams', label: 'Teams' },
    { key: 'studentsWithoutTeam', label: 'Without a team', flag: true },
    { key: 'logbook', label: 'Logbook weeks' },
    { key: 'weeksWithoutReview', label: 'Weeks without review', flag: true },
    { key: 'deliverables', label: 'Deliverables', text: true },
    { key: 'milestones', label: 'Milestones done' },
    { key: 'gatesPending', label: 'Gates pending', flag: true },
    { key: 'proposalsWaiting', label: 'Proposals waiting', flag: true },
];

/** An undefined figure does not exist for this row, which is not zero (OVS-10). */
export function figures(stats) {
    return {
        students: stats.students,
        teams: stats.teams,
        studentsWithoutTeam: stats.studentsWithoutTeam,
        // No share while no week has ended or the block is not running.
        logbook: stats.logbookShare === null ? undefined : `${stats.logbookShare}% (${stats.logbookSubmitted}/${stats.logbookExpected})`,
        weeksWithoutReview: stats.weeksWithoutReview,
        deliverables: Object.entries(DELIVERABLES)
            .filter(([status]) => stats.deliverables[status])
            .map(([status, label]) => `${stats.deliverables[status]} ${label}`)
            .join(', ') || 'none',
        milestones: stats.milestonesTotal ? `${stats.milestonesDone}/${stats.milestonesTotal}` : undefined,
        gatesPending: stats.gatesPending,
        proposalsWaiting: stats.proposalsWaiting,
    };
}

const CHILDREN = { department: 'Programs', program: 'Levels', level: 'Classes', class: 'Teams', block: 'Teams' };

// Open down to the classes; their teams are shown on request.
const OPEN = ['department', 'program', 'level'];

/**
 * The rows that are shown, from the viewer's scope down. `toggled` holds the ids
 * of the rows the viewer opened or closed.
 */
export function oversightRows({ scope, tree }, toggled) {
    const roots = scope === 'program' ? tree.flatMap((department) => department.children) : tree;

    const rows = (node, id, depth) => {
        if (node.kind === 'team') {
            return [{ id, kind: 'team', depth, teamId: node.id, name: node.name, behind: node.behind, ...figures(node.stats) }];
        }

        // With one block the figures are those of the class, so they share a row.
        const only = node.kind === 'class' && node.children.length === 1 ? node.children[0] : null;
        const children = only ? only.children : node.children;
        const expanded = OPEN.includes(node.kind) !== toggled.has(id);
        const enrolled = node.children.length > 0;
        const row = {
            id,
            kind: node.kind,
            depth,
            name: node.name,
            block: node.kind === 'block' ? node : only,
            enrolled,
            childLabel: node.kind === 'class' && node.children.length > 1 ? 'Blocks' : CHILDREN[node.kind],
            childCount: children.length,
            expanded,
            ...(enrolled ? figures(node.stats) : {}),
        };

        return [row, ...(expanded ? children.flatMap((child) => rows(
            child,
            // A class is unique in the tree; blocks and teams repeat under several.
            child.kind === 'block' || child.kind === 'team' ? `${id}:${child.id}` : child.id,
            depth + 1,
        )) : [])];
    };

    return roots.flatMap((node) => rows(node, node.id, 0));
}
