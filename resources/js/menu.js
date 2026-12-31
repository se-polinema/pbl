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
            { label: 'Dashboard',     routeName: 'dashboard',            icon: LayoutDashboard },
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
            { label: 'Staff accounts', routeName: 'admin.staff.index', icon: UserCog,   can: 'manageStaff' },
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

/**
 * The 4 primary destinations shown in the mobile bottom navigation bar.
 * The 5th slot is a "More" button handled by BottomNav.vue itself.
 */
export const bottomNavItems = [
    { label: 'Home',     routeName: 'dashboard',     icon: LayoutDashboard },
    { label: 'Blocks',   routeName: 'blocks.index',  icon: Boxes },
    { label: 'Projects', routeName: 'projects.index', icon: FolderKanban },
    { label: 'Teams',    routeName: 'teams.index',   icon: Users },
];
