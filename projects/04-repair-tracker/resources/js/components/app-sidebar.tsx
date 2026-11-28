import { Link, usePage } from '@inertiajs/react';
import { BookOpen, ClipboardList, ExternalLink, FolderGit2, Plus, Users } from 'lucide-react';
import TeamController from '@/actions/App/Http/Controllers/TeamController';
import TicketController from '@/actions/App/Http/Controllers/TicketController';
import TrackingController from '@/actions/App/Http/Controllers/TrackingController';
import AppLogo from '@/components/app-logo';
import { NavFooter } from '@/components/nav-footer';
import { NavMain } from '@/components/nav-main';
import { NavUser } from '@/components/nav-user';
import {
    Sidebar,
    SidebarContent,
    SidebarFooter,
    SidebarHeader,
    SidebarMenu,
    SidebarMenuButton,
    SidebarMenuItem,
} from '@/components/ui/sidebar';
import type { NavItem } from '@/types';

const mainNavItems: NavItem[] = [
    { title: 'Repair tickets', href: TicketController.index(), icon: ClipboardList },
    { title: 'New ticket', href: TicketController.create(), icon: Plus },
];

// Menu items shown to admins only
const adminNavItems: NavItem[] = [{ title: 'Team', href: TeamController.index(), icon: Users }];

const footerNavItems: NavItem[] = [
    { title: 'Customer tracking page', href: TrackingController.lookup().url, icon: ExternalLink },
    {
        title: 'Book repository',
        href: 'https://github.com/barisertugrul/laravel-react-book-en',
        icon: FolderGit2,
    },
    {
        title: 'Documentation',
        href: 'https://laravel.com/docs/starter-kits#react',
        icon: BookOpen,
    },
];

export function AppSidebar() {
    const { auth } = usePage().props;
    const items = auth.user.role === 'admin' ? [...mainNavItems, ...adminNavItems] : mainNavItems;

    return (
        <Sidebar collapsible="icon" variant="inset">
            <SidebarHeader>
                <SidebarMenu>
                    <SidebarMenuItem>
                        <SidebarMenuButton size="lg" asChild>
                            <Link href={TicketController.index()} prefetch>
                                <AppLogo />
                            </Link>
                        </SidebarMenuButton>
                    </SidebarMenuItem>
                </SidebarMenu>
            </SidebarHeader>

            <SidebarContent>
                <NavMain items={items} />
            </SidebarContent>

            <SidebarFooter>
                <NavFooter items={footerNavItems} className="mt-auto" />
                <NavUser />
            </SidebarFooter>
        </Sidebar>
    );
}
