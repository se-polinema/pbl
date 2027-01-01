import {
    LayoutDashboard,
    Boxes,
    FolderKanban,
    Users,
    Bell,
    ShieldCheck,
    ScrollText,
    Settings2,
    UserCog,
    GraduationCap,
    ClipboardCheck,
    NotebookPen,
    ListTodo,
    ListChecks,
} from '@lucide/vue';

const ITEMS = {
    dashboard:     { label: 'Dashboard', short: 'Home', routeName: 'dashboard', icon: LayoutDashboard },
    review:        { label: 'Review queue', short: 'Review', routeName: 'review.index', icon: ClipboardCheck, badge: 'reviewCount' },
    approvals:     { label: 'Approvals', routeName: 'approvals.index', icon: ListChecks, badge: 'approvalCount' },
    logbook:       { label: 'Logbook', routeName: 'my.logbook', icon: NotebookPen, match: ['my.logbook', 'logbooks.index'] },
    tasks:         { label: 'Tasks', routeName: 'my.tasks', icon: ListTodo, match: ['my.tasks', 'tasks.index'] },
    myTeam:        { label: 'My team', short: 'Team', routeName: 'my.team', icon: Users, match: ['my.team', 'teams.*', 'milestones.index'] },
    blocks:        { label: 'Blocks', routeName: 'blocks.index', icon: Boxes },
    projects:      { label: 'Projects', routeName: 'projects.index', icon: FolderKanban },
    teams:         { label: 'Teams', routeName: 'teams.index', icon: Users },
    notifications: { label: 'Notifications', routeName: 'notifications.index', icon: Bell },
};

/** The main menu by what the viewer does here: review, work in a team, or neither. */
function mainItems(can) {
    const keys = can.ownTeam
        ? ['dashboard', 'logbook', 'tasks', 'myTeam', 'projects', 'notifications', 'blocks']
        : can.review
            ? ['dashboard', 'review', 'blocks', 'teams', 'projects', 'notifications']
            : ['dashboard', 'blocks', 'projects', 'teams', 'notifications'];

    // Those who coordinate find what waits on them right after their first pages.
    if (can.approvals) keys.splice(keys[1] === 'review' ? 2 : 1, 0, 'approvals');

    return keys.map((key) => ITEMS[key]);
}

const OTHER_GROUPS = [
    {
        heading: 'Staff',
        items: [
            { label: 'Classes',    routeName: 'classes.index',       icon: GraduationCap, can: 'manageClasses' },
            { label: 'Moderation', routeName: 'showcase.moderation', icon: ShieldCheck, can: 'moderateShowcase' },
            { label: 'Audit Log',  routeName: 'audit-log.index',     icon: ScrollText,  can: 'viewAuditLog' },
        ],
    },
    {
        heading: 'Admin',
        items: [
            { label: 'Staff accounts', short: 'Staff', routeName: 'admin.staff.index', icon: UserCog,   can: 'manageStaff' },
            { label: 'Settings',       routeName: 'admin.settings',    icon: Settings2, can: 'manageSettings' },
        ],
    },
];

/**
 * Hide the items the server says the current user may not open (`auth.can`).
 * @param {Object<string, boolean>} can
 * @returns {Array}
 */
export function visibleGroups(can) {
    return [{ heading: 'Main', items: mainItems(can) }, ...OTHER_GROUPS]
        .map(g => ({ ...g, items: g.items.filter(i => !i.can || can[i.can]) }))
        .filter(g => g.items.length > 0);
}

/** The three pages beside Home in the bottom bar; the first matching role wins. */
const PRIMARY = [
    ['admin', ['blocks.index', 'admin.staff.index', 'admin.settings']],
    ['program_coordinator', ['blocks.index', 'classes.index', 'projects.index']],
    ['kaprodi', ['blocks.index', 'projects.index', 'teams.index']],
    ['kajur', ['blocks.index', 'projects.index', 'teams.index']],
    ['lecturer', ['review.index', 'blocks.index', 'teams.index']],
    ['student', ['my.logbook', 'my.tasks', 'my.team']],
];

const OTHERS = ['teams.index', 'projects.index', 'blocks.index'];

/**
 * @param {string[]} roles the viewer's role names (`auth.roles`)
 * @param {Object<string, boolean>} can
 * @returns {Array} menu items, the dashboard first
 */
export function primaryItems(roles, can) {
    const items = visibleGroups(can).flatMap((group) => group.items);
    const names = PRIMARY.find(([role]) => roles.includes(role))?.[1] ?? OTHERS;

    return ['dashboard', ...names].map((name) => items.find((item) => item.routeName === name)).filter(Boolean);
}

/** Whether the item stands for the page being shown. */
export function isCurrent(item) {
    return (item.match ?? [item.routeName]).some((name) => route().current(name));
}
