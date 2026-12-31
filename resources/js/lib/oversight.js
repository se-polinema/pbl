/*
 * The overview of OversightStats as rows of one table: class, block, team.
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

/** `open` holds the ids of the rows whose teams are shown. */
export function oversightRows(classes, open) {
    return classes.flatMap((group) => {
        // With one block the figures are those of the class, so they share a row.
        const only = group.blocks.length === 1 ? group.blocks[0] : null;

        const withTeams = (row, block, id) => {
            const expanded = open.has(id);

            return [
                { ...row, id, teamCount: block.teams.length, expanded },
                ...(expanded ? block.teams.map((team) => ({
                    id: `${id}:${team.id}`,
                    kind: 'team',
                    teamId: team.id,
                    name: team.name,
                    behind: team.behind,
                    ...figures(team.stats),
                })) : []),
            ];
        };

        const head = {
            kind: 'class',
            name: group.name,
            program: group.program,
            block: only,
            enrolled: group.blocks.length > 0,
            ...(group.blocks.length ? figures(group.stats) : {}),
        };

        if (only) return withTeams(head, only, group.id);

        return [
            { ...head, id: group.id },
            ...group.blocks.flatMap((block) => withTeams(
                { kind: 'block', block, ...figures(block.stats) },
                block,
                `${group.id}:${block.id}`,
            )),
        ];
    });
}
