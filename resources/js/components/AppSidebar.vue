<script setup lang="ts">
import NavMain from '@/components/NavMain.vue';
import {
    Sidebar,
    SidebarContent,
    SidebarFooter,
    SidebarHeader,
    SidebarMenu,
    SidebarMenuButton,
    SidebarMenuItem,
} from '@/components/ui/sidebar';
import {
    dashboard,logout
} from '@/routes';
import { type NavItem } from '@/types';
import { Link } from '@inertiajs/vue3';
import {
    LayoutGrid,
    BadgeCheck,
    Users,
    LogOut as LogoutIcon,
    Lock,
    Settings,
    LucideShoppingBag,
    TrendingUp,
    BookOpen,
    ArrowLeftRight,
    BarChart,
    Landmark,
    Store,
    BarChart3,
    FileBarChart,
    UsersRound,
    Building2,
    Award,
    BriefcaseBusiness,
    FileText,
    Globe,
    Wallet,

} from 'lucide-vue-next';
import AppLogo from './AppLogo.vue';

const mainNavItems: NavItem[] = [
    {
        title: 'Dashboard',
        href: route('dashboard'),
        icon: LayoutGrid,
    },


    {
        title: 'Client Management',
        href: "#",
        icon: BadgeCheck,
        children: [
            {
                title: 'Clients',
                href: route('client'),
                icon: Building2,
            },
            {
                title: 'Client Report',
                href: route('clientOutstanding'),
                icon: FileBarChart,
            },

        ],
    },
    {
        title: 'Vendor',
        href: route('vendor'),
        icon: Store,
    },
    {
        title: 'Settings',
        href: route('service_category'),
        icon: Settings,
        matchPaths: ['/category', '/items'],
    },

    // ── Bank Settings — stays active on both /bank and /bank-branch tabs ──
    {
        title: 'Bank Settings',
        href: route('bank'),          // default tab: /bank
        icon: Settings,
        matchPaths: ['/bank', '/bank-branch'],  // also active on Branch tab
    },
    // ─────────────────────────────────────────────────────────────────────

    {
        title: 'Finance Management',
        href: route('loan'),
        icon: Landmark,
        matchPaths: ['/loan', '/microfinance-institute', '/investor'],
    },
    {
        title: 'Purchase',
        href: route('purchase'),
        icon: LucideShoppingBag,
    },
    {
        title: 'Invoice',
        href: route('invoice'),
        icon: TrendingUp,
    },
    {
        title: 'Invoice Items Report',
        href: '/invoice-wise-service-report',
        icon: FileBarChart,
        matchPaths: ['/invoice-wise-service-report'],
    },
    {
        title: 'Items Report',
        href: '/service-report',
        icon: BarChart3,
        matchPaths: ['/service-report'],
    },
    {
        title: 'Remittance Report',
        href: '/remittance-report',
        icon: ArrowLeftRight,
        matchPaths: ['/remittance-report'],
    },
    {
        title: 'Domain & Hosting',
        href: '/domain-hosting',
        icon: Globe,
        matchPaths: ['/domain-hosting'],
    },

    {
        title: 'Receipt Report',
        href: route('index'),
        icon: BarChart3,
    },
    {
        title: 'Chart of Account',
        href: route('chart_of_accounts'),
        icon: Settings,
    },
    {
        title: 'Journal Entries',
        href: route('journal_entries'),
        icon: BookOpen,
    },
    {
        title: 'Contra Voucher',
        href: route('contra'),
        icon: ArrowLeftRight,
        matchPaths: ['/contra'],
    },
    {
        title: 'Account Reports',
        href: route('ledger_report'),
        icon: BarChart,
        matchPaths: ['/reports/ledger', '/reports/trial-balance', '/reports/profit-loss', '/reports/balance-sheet'],
    },

    // ── Freelancer & Outsourcing Management ─────────────────────────────
    {
        title: 'Freelancer & Outsourcing Management',
        href: '#',
        icon: BriefcaseBusiness,
        children: [
            {
                title: 'Freelancer List',
                href: route('freelancer.index'),
                icon: FileBarChart,
                exact: true,
            },
            {
                title: 'Payment Freelancer',
                href: route('freelancer.payment'),
                icon: Wallet,
            },
            {
                title: 'Freelancer Payment Report',
                href: route('freelancer.payment-report'),
                icon: FileText,
            },
        ],
    },

    // ── HR collapsible group ─────────────────────────────────────────────
    {
        title: 'Employee Management',
        href: '#',
        icon: UsersRound,
        children: [
            {
                title: 'Department',
                href: route('hr.department.index'),
                icon: Building2,
            },

            {
                title: 'Designation',
                href: route('hr.designation.index'),
                icon: BadgeCheck,
            },

            {
                title: 'Salary Grade',
                href: route('hr.salary-grade.index'),
                icon: BadgeCheck,
            },

            {
                title: 'Employee',
                href: route('hr.employee.index'),
                icon: Users,
            },

        ],
    },

    // {
    //     title: 'Leave Management',
    //     href: '#',
    //     icon: UsersRound,
    //     children: [
    //         {
    //             title: 'Leave Type',
    //             href: '/leave/leave-type',
    //             icon: Building2,
    //         },
    //         {
    //             title: 'Leave Application',
    //             href: '/leave/leave-application',
    //             icon: Award,
    //         },
    //         {
    //             title: 'Leave Report',
    //             href: '/leave/leave-report',
    //             icon: Users,
    //         },
    //     ],
    // },

    {
        title: 'Payroll',
        href: "#",
        icon: BriefcaseBusiness,
        children: [
            {
                title: 'Payroll List',
                href: route('payroll.index'),
                icon: Building2,
            },
            {
                title: 'PF Policies',
                href: route('pf-policies.index'),
                icon: Award,
            },
            {
                title: 'Payroll Report',
                href: route('payroll-report.report'),
                icon: FileText,
            },
        ],
    },
    // ────────────────────────────────────────────────────────────────────

    {
        title: 'Admin Users',
        href: route('users'),
        icon: Users,
    },
    {
        title: 'Change Password',
        href: route('change_password'),
        icon: Lock,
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

        <!-- Fixed logout button: stays at the bottom and does not scroll -->
        <SidebarFooter class="shrink-0 px-2 py-2" style="background-color: #2c2266;">
            <SidebarMenu>
                <SidebarMenuItem>
                    <SidebarMenuButton as-child :tooltip="'Log out'">
                        <Link
                            :href="logout()"
                            method="post"
                            as="button"
                            class="flex w-full items-center gap-2 rounded-md bg-green-600 px-2 py-1.5 text-white transition-colors hover:bg-green-700 hover:text-white"
                        >
                            <LogoutIcon class="h-5 w-5 shrink-0" />
                            <span>Log out</span>
                        </Link>
                    </SidebarMenuButton>
                </SidebarMenuItem>
            </SidebarMenu>
        </SidebarFooter>
    </Sidebar>
    <slot />
</template>



<!-- <script setup lang="ts">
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
        title: 'Invoice Wise Service Item Report',
        href: '/invoice-wise-service-report',
        icon: BarChart3,
        matchPaths: ['/invoice-wise-service-report'],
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
</template> -->
