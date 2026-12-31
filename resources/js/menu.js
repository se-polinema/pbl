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
} from '@lucide/vue';

export const menuGroups = [
    {
        heading: 'Main',
        items: [
            { label: 'Dashboard', short: 'Home', routeName: 'dashboard',            icon: LayoutDashboard },
            { label: 'Blocks',        routeName: 'blocks.index',         icon: Boxes },
            { label: 'Projects',      routeName: 'projects.index',       icon: FolderKanban },
            { label: 'Teams',         routeName: 'teams.index',          icon: Users },
            { label: 'Notifications', routeName: 'notifications.index',  icon: Bell },
        ],
    },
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
    return menuGroups
        .map(g => ({ ...g, items: g.items.filter(i => !i.can || can[i.can]) }))
        .filter(g => g.items.length > 0);
}

/** The three pages beside Home in the bottom bar; the first matching role wins. */
const PRIMARY = [
    ['admin', ['blocks.index', 'admin.staff.index', 'admin.settings']],
    ['program_coordinator', ['blocks.index', 'classes.index', 'projects.index']],
    ['kaprodi', ['blocks.index', 'projects.index', 'teams.index']],
    ['kajur', ['blocks.index', 'projects.index', 'teams.index']],
    ['lecturer', ['blocks.index', 'teams.index', 'projects.index']],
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
