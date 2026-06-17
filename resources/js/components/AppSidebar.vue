<script setup lang="ts">
// import NavFooter from '@/components/NavFooter.vue';
import NavMain from '@/components/NavMain.vue';
// import NavUser from '@/components/NavUser.vue';
import { Sidebar, SidebarContent, SidebarHeader, SidebarMenu, SidebarMenuButton, SidebarMenuItem } from '@/components/ui/sidebar';
import {
    dashboard,
    client,
    users,
    logout,
    change_password,
    service_category,
    purchase,
    bank,
    // sales,
    chart_of_accounts,
    journal_entries,
    ledger_report,
    loan,
    invoice,
    index as paymentReport,
    clientOutstanding
} from '@/routes';
import { type NavItem } from '@/types';
import { Link } from '@inertiajs/vue3';
import { LayoutGrid, BadgeCheck,
    Users, LogOut as LogoutIcon,
    Lock, Settings, LucideShoppingBag,
    TrendingUp, BookOpen ,
    BarChart,Landmark,
    Store, BarChart3, FileBarChart} from 'lucide-vue-next';
import AppLogo from './AppLogo.vue';

const mainNavItems: NavItem[] = [
    {
        title: 'Dashboard',
        href: dashboard(),
        icon: LayoutGrid,
    },

    {
        title: 'Clients',
        href: client(),
        icon: BadgeCheck,
    },

    {
        title: 'Vendor',
        href: '/vendor',
        icon: Store,

    },

    {
        title: 'Settings',
        href: service_category(),
        icon: Settings,
    },

    {
        title: 'Bank Settings',
        href: bank(),
        icon: Settings,
    },

    {
        title: 'Finance Management',
        href: loan(),
        icon: Landmark,
    },

    {
        title: 'Purchase',
        href: purchase(),
        icon: LucideShoppingBag,
    },

    // {
    //     title: 'Sales',
    //     href: sales(),
    //     icon: TrendingUp,
    // },

    {
        title: 'Sales Invoice',
        href: invoice(),
        icon: TrendingUp,
    },

    {
        title: 'Client Report',
        href: clientOutstanding(),
        icon: FileBarChart,
    },

    {
        title: 'Payment Report',
        href: paymentReport(),
        icon: BarChart3,
    },

    {
        title: 'Chart of Account',
        href: chart_of_accounts(),
        icon: Settings,
    },

    {
        title: 'Journal Entries',
        href: journal_entries(),
        icon: BookOpen,
    },

    {
        title: 'Account Reports',
        href: ledger_report(),
        icon: BarChart,
    },

    {
        title: 'Admin Users',
        href: users(),
        icon: Users,
    },


    {
        title: 'Change Password',
        href: change_password(),
        icon: Lock,
    },

    {
        title: 'Log out',
        href: logout(),
        icon: LogoutIcon,
    },

];
</script>

<template>
    <Sidebar collapsible="icon" variant="inset" class="bg-gray-700">
        <SidebarHeader class="bg-gray-100 px-6">
            <SidebarMenu>
                <SidebarMenuItem>
                    <SidebarMenuButton size="lg" as-child>
                        <Link :href="dashboard()">
                            <AppLogo />
                        </Link>
                    </SidebarMenuButton>
                </SidebarMenuItem>
            </SidebarMenu>
        </SidebarHeader>

        <SidebarContent class="bg-gray-700">
            <NavMain :items="mainNavItems" class="text-white mt-5" />
        </SidebarContent>

    </Sidebar>
    <slot />
</template>
