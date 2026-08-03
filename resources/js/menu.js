import {
    LayoutDashboard,
    Boxes,
    FolderKanban,
    Users,
    Bell,
    ShieldCheck,
    ScrollText,
    Settings2,
} from 'lucide-vue-next';

export const STAFF = ['lecturer', 'program_coordinator', 'kaprodi', 'kajur'];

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
        roles: STAFF,
        items: [
            { label: 'Moderation', routeName: 'showcase.moderation', icon: ShieldCheck },
            { label: 'Audit Log',  routeName: 'audit-log.index',     icon: ScrollText },
        ],
    },
    {
        heading: 'Admin',
        roles: ['admin'],
        items: [
            { label: 'Settings', routeName: 'admin.settings', icon: Settings2 },
        ],
    },
];

/**
 * Filter menu groups + items by the current user's role list.
 * @param {string[]} roles
 * @returns {Array}
 */
export function visibleGroups(roles) {
    return menuGroups
        .filter(g => !g.roles || g.roles.some(r => roles.includes(r)))
        .map(g => ({
            ...g,
            items: g.items.filter(i => !i.roles || i.roles.some(r => roles.includes(r))),
        }))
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
