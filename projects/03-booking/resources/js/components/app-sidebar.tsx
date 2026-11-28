import { Link } from '@inertiajs/react';
import { BookOpen, CalendarDays, Clock, ExternalLink, FolderGit2, Scissors } from 'lucide-react';
import CalendarController from '@/actions/App/Http/Controllers/Admin/CalendarController';
import ServiceController from '@/actions/App/Http/Controllers/Admin/ServiceController';
import WorkingHoursController from '@/actions/App/Http/Controllers/Admin/WorkingHoursController';
import BookingController from '@/actions/App/Http/Controllers/BookingController';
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
    { title: 'Calendar', href: CalendarController(), icon: CalendarDays },
    { title: 'Services', href: ServiceController.index(), icon: Scissors },
    { title: 'Opening hours', href: WorkingHoursController.edit(), icon: Clock },
];

const footerNavItems: NavItem[] = [
    { title: 'Booking page', href: BookingController.show().url, icon: ExternalLink },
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
    return (
        <Sidebar collapsible="icon" variant="inset">
            <SidebarHeader>
                <SidebarMenu>
                    <SidebarMenuItem>
                        <SidebarMenuButton size="lg" asChild>
                            <Link href={CalendarController()} prefetch>
                                <AppLogo />
                            </Link>
                        </SidebarMenuButton>
                    </SidebarMenuItem>
                </SidebarMenu>
            </SidebarHeader>

            <SidebarContent>
                <NavMain items={mainNavItems} />
            </SidebarContent>

            <SidebarFooter>
                <NavFooter items={footerNavItems} className="mt-auto" />
                <NavUser />
            </SidebarFooter>
        </Sidebar>
    );
}
