<script setup lang="ts">
import AppLayout from '@/layouts/AppLayout.vue';
import { dashboard } from '@/routes';
import { type BreadcrumbItem } from '@/types';
import { Head, Link, usePage } from '@inertiajs/vue3';
import { computed } from 'vue';
import dayjs from 'dayjs';
import {
    ArrowDownRight,
    ArrowUpRight,
    BadgeDollarSign,
    Building2,
    CalendarClock,
    CircleDollarSign,
    Clock,
    FileText,
    Globe,
    Plus,
    ReceiptText,
    ShoppingCart,
    TrendingUp,
    UserPlus,
    Users,
    Wallet,
} from 'lucide-vue-next';

interface InvoiceStatusRow {
    status: string;
    count: number;
    total: number;
}

interface MonthRow {
    label: string;
    key: string;
    invoiced: number;
    received: number;
}

interface RecentInvoice {
    id: number;
    invoice_no: string;
    client_name: string;
    invoice_date: string | null;
    total_amount: number;
    paid_amount: number;
    currency: string;
    status: string;
}

interface RecentPayment {
    id: number;
    invoice_no: string;
    client_name: string;
    amount: number;
    currency: string;
    payment_date: string | null;
    payment_method: string | null;
}

interface OutstandingClient {
    id: number;
    name: string;
    due: number;
}

interface ExpiringService {
    id: number;
    website_url: string;
    client_name: string;
    label: string;
    expire_date: string;
    days_left: number;
    status: string;
}

const props = defineProps<{
    stats: Record<string, number>;
    invoiceStatus: InvoiceStatusRow[];
    monthly: MonthRow[];
    recentInvoices: RecentInvoice[];
    recentPayments: RecentPayment[];
    topOutstanding: OutstandingClient[];
    expiringServices: ExpiringService[];
}>();

const page = usePage();
const userName = computed(() => (page.props.auth as any)?.user?.name ?? '');
const firstName = computed(() => userName.value.split(' ')[0] || 'there');
const todayLabel = dayjs().format('dddd, D MMMM YYYY');

const breadcrumbs: BreadcrumbItem[] = [
    {
        title: 'Dashboard',
        href: dashboard().url,
    },
];

const money = (value: number, decimals = 0) =>
    new Intl.NumberFormat('en-US', {
        minimumFractionDigits: decimals,
        maximumFractionDigits: decimals,
    }).format(Number(value) || 0);

const bdt = (value: number) => `BDT ${money(value)}`;

const percentOf = (part: number, whole: number) => (whole > 0 ? Math.round((part / whole) * 100) : 0);

// ── KPI computed values ────────────────────────────────────────────────
const collectionRate = computed(() =>
    percentOf(props.stats.total_received, props.stats.total_invoiced),
);
const invoicedGrowth = computed(() => Number(props.stats.invoiced_growth || 0));
const growthPositive = computed(() => invoicedGrowth.value >= 0);

// ── Invoice status breakdown ───────────────────────────────────────────
const statusMeta: Record<string, { label: string; color: string; chip: string }> = {
    draft: { label: 'Awaiting Approval', color: '#6366f1', chip: 'bg-indigo-50 text-indigo-700 ring-indigo-200' },
    sent: { label: 'Sent', color: '#0ea5e9', chip: 'bg-sky-50 text-sky-700 ring-sky-200' },
    approved: { label: 'Approved', color: '#2563eb', chip: 'bg-blue-50 text-blue-700 ring-blue-200' },
    partial: { label: 'Partial', color: '#f59e0b', chip: 'bg-amber-50 text-amber-700 ring-amber-200' },
    paid: { label: 'Paid', color: '#16a34a', chip: 'bg-emerald-50 text-emerald-700 ring-emerald-200' },
    unpaid: { label: 'Unpaid', color: '#dc2626', chip: 'bg-red-50 text-red-700 ring-red-200' },
    overdue: { label: 'Overdue', color: '#dc2626', chip: 'bg-red-50 text-red-700 ring-red-200' },
    cancelled: { label: 'Cancelled', color: '#94a3b8', chip: 'bg-slate-100 text-slate-600 ring-slate-200' },
};

const statusData = computed(() =>
    props.invoiceStatus.map((row) => ({
        ...row,
        label: statusMeta[row.status]?.label ?? row.status,
        color: statusMeta[row.status]?.color ?? '#94a3b8',
        percent: percentOf(row.count, props.stats.total_invoices),
    })),
);

const totalStatusCount = computed(() =>
    props.invoiceStatus.reduce((sum, row) => sum + row.count, 0),
);

// Donut segments (circumference = 2 * PI * r, r = 54)
const donutRadius = 54;
const donutCircumference = 2 * Math.PI * donutRadius;
const donutSegments = computed(() => {
    let offset = 0;
    const total = totalStatusCount.value || 1;
    return statusData.value
        .filter((row) => row.count > 0)
        .map((row) => {
            const length = (row.count / total) * donutCircumference;
            const segment = {
                ...row,
                dasharray: `${length} ${donutCircumference - length}`,
                dashoffset: -offset,
            };
            offset += length;
            return segment;
        });
});

// ── Monthly bar chart ──────────────────────────────────────────────────
const chartMax = computed(() => {
    const max = Math.max(...props.monthly.flatMap((m) => [m.invoiced, m.received]), 0);
    return max > 0 ? max : 1;
});
const barHeight = (value: number) => Math.max(Math.round((value / chartMax.value) * 100), value > 0 ? 3 : 0);

// ── Helpers for tables ─────────────────────────────────────────────────
const statusChip = (status: string) =>
    statusMeta[status]?.chip ?? 'bg-slate-100 text-slate-600 ring-slate-200';
const statusLabel = (status: string) => statusMeta[status]?.label ?? status;
const formatDate = (date: string | null) => (date ? dayjs(date).format('D MMM YYYY') : '—');

const expiryTone = (days: number) => {
    if (days < 0) return { chip: 'bg-red-50 text-red-700 ring-red-200', bar: 'bg-red-500', text: 'text-red-600' };
    if (days <= 15) return { chip: 'bg-amber-50 text-amber-700 ring-amber-200', bar: 'bg-amber-500', text: 'text-amber-600' };
    return { chip: 'bg-emerald-50 text-emerald-700 ring-emerald-200', bar: 'bg-emerald-500', text: 'text-emerald-600' };
};
const expiryLabel = (days: number) => {
    if (days < 0) return `${Math.abs(days)}d overdue`;
    if (days === 0) return 'Expires today';
    return `${days}d left`;
};

// Outstanding bar width relative to the largest due amount
const maxDue = computed(() => Math.max(...props.topOutstanding.map((c) => c.due), 1));
const dueWidth = (due: number) => Math.max(Math.round((due / maxDue.value) * 100), 4);

const quickActions = [
    { label: 'Create Invoice', href: '/invoice/create', icon: ReceiptText, cls: 'bg-indigo-600 hover:bg-indigo-700' },
    { label: 'New Purchase', href: '/purchase/create', icon: ShoppingCart, cls: 'bg-sky-600 hover:bg-sky-700' },
    { label: 'Add Client', href: '/client/create', icon: UserPlus, cls: 'bg-emerald-600 hover:bg-emerald-700' },
    { label: 'Domain & Hosting', href: '/domain-hosting', icon: Globe, cls: 'bg-slate-700 hover:bg-slate-800' },
];
</script>

<template>
    <Head title="Dashboard" />

    <AppLayout :breadcrumbs="breadcrumbs">
        <div class="flex h-full flex-1 flex-col gap-5 overflow-x-hidden bg-slate-50 p-4 md:p-6">
            <!-- ── Header ─────────────────────────────────────────────── -->
            <div class="flex flex-col gap-4 rounded-2xl bg-gradient-to-r from-indigo-700 via-indigo-700 to-blue-800 p-6 text-white shadow-lg md:flex-row md:items-center md:justify-between">
                <div>
                    <p class="text-xs font-medium uppercase tracking-widest text-indigo-200">{{ todayLabel }}</p>
                    <h1 class="mt-1 text-2xl font-bold tracking-tight md:text-3xl">
                        Welcome back, {{ firstName }}
                    </h1>
                    <p class="mt-1 text-sm text-indigo-100">
                        Here is the live summary of your business at AC Web Solution.
                    </p>
                </div>
                <div class="flex flex-wrap gap-2">
                    <Link
                        v-for="action in quickActions"
                        :key="action.href"
                        :href="action.href"
                        class="inline-flex items-center gap-2 rounded-lg bg-white/15 px-3.5 py-2 text-sm font-semibold text-white ring-1 ring-white/25 backdrop-blur transition hover:bg-white/25"
                    >
                        <component :is="action.icon" class="h-4 w-4" />
                        {{ action.label }}
                    </Link>
                </div>
            </div>

            <!-- ── KPI Cards ──────────────────────────────────────────── -->
            <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-4">
                <!-- Total Invoiced -->
                <div class="relative overflow-hidden rounded-2xl border border-slate-200 bg-white p-5 shadow-sm transition hover:shadow-md">
                    <div class="flex items-start justify-between">
                        <div>
                            <p class="text-xs font-semibold uppercase tracking-wider text-slate-500">Total Invoiced</p>
                            <p class="mt-2 text-2xl font-extrabold text-slate-900">{{ bdt(stats.total_invoiced) }}</p>
                        </div>
                        <span class="flex h-11 w-11 items-center justify-center rounded-xl bg-indigo-50 text-indigo-600">
                            <FileText class="h-5 w-5" />
                        </span>
                    </div>
                    <div class="mt-4 flex items-center gap-2 text-xs">
                        <span
                            class="inline-flex items-center gap-0.5 rounded-full px-2 py-0.5 font-semibold ring-1"
                            :class="growthPositive ? 'bg-emerald-50 text-emerald-700 ring-emerald-200' : 'bg-red-50 text-red-700 ring-red-200'"
                        >
                            <component :is="growthPositive ? ArrowUpRight : ArrowDownRight" class="h-3 w-3" />
                            {{ Math.abs(invoicedGrowth) }}%
                        </span>
                        <span class="text-slate-500">vs last month · {{ stats.total_invoices }} invoices</span>
                    </div>
                </div>

                <!-- Total Received -->
                <div class="relative overflow-hidden rounded-2xl border border-slate-200 bg-white p-5 shadow-sm transition hover:shadow-md">
                    <div class="flex items-start justify-between">
                        <div>
                            <p class="text-xs font-semibold uppercase tracking-wider text-slate-500">Total Received</p>
                            <p class="mt-2 text-2xl font-extrabold text-slate-900">{{ bdt(stats.total_received) }}</p>
                        </div>
                        <span class="flex h-11 w-11 items-center justify-center rounded-xl bg-emerald-50 text-emerald-600">
                            <Wallet class="h-5 w-5" />
                        </span>
                    </div>
                    <div class="mt-4">
                        <div class="flex items-center justify-between text-xs text-slate-500">
                            <span>Collection rate</span>
                            <span class="font-semibold text-emerald-700">{{ collectionRate }}%</span>
                        </div>
                        <div class="mt-1.5 h-1.5 w-full overflow-hidden rounded-full bg-slate-100">
                            <div class="h-full rounded-full bg-emerald-500 transition-all" :style="{ width: `${Math.min(collectionRate, 100)}%` }"></div>
                        </div>
                    </div>
                </div>

                <!-- Outstanding -->
                <div class="relative overflow-hidden rounded-2xl border border-slate-200 bg-white p-5 shadow-sm transition hover:shadow-md">
                    <div class="flex items-start justify-between">
                        <div>
                            <p class="text-xs font-semibold uppercase tracking-wider text-slate-500">Outstanding Due</p>
                            <p class="mt-2 text-2xl font-extrabold text-slate-900">{{ bdt(stats.total_outstanding) }}</p>
                        </div>
                        <span class="flex h-11 w-11 items-center justify-center rounded-xl bg-amber-50 text-amber-600">
                            <CircleDollarSign class="h-5 w-5" />
                        </span>
                    </div>
                    <div class="mt-4 flex items-center justify-between text-xs">
                        <span class="text-slate-500">{{ topOutstanding.length }} clients with due</span>
                        <Link href="/client-outstanding" class="font-semibold text-indigo-600 hover:text-indigo-800">
                            View report →
                        </Link>
                    </div>
                    <Link
                        v-if="stats.overdue_invoices > 0"
                        href="/invoice"
                        class="mt-2 flex items-center gap-1 text-xs font-semibold text-red-600 hover:text-red-800"
                    >
                        <Clock class="h-3 w-3" />
                        {{ stats.overdue_invoices }} overdue · {{ bdt(stats.overdue_amount) }}
                    </Link>
                    <p v-else class="mt-2 text-xs text-slate-400">No overdue invoices</p>
                </div>

                <!-- Purchases -->
                <div class="relative overflow-hidden rounded-2xl border border-slate-200 bg-white p-5 shadow-sm transition hover:shadow-md">
                    <div class="flex items-start justify-between">
                        <div>
                            <p class="text-xs font-semibold uppercase tracking-wider text-slate-500">Total Purchases</p>
                            <p class="mt-2 text-2xl font-extrabold text-slate-900">{{ bdt(stats.total_purchases) }}</p>
                        </div>
                        <span class="flex h-11 w-11 items-center justify-center rounded-xl bg-sky-50 text-sky-600">
                            <ShoppingCart class="h-5 w-5" />
                        </span>
                    </div>
                    <div class="mt-4 flex items-center gap-2 text-xs">
                        <span class="inline-flex items-center gap-1 rounded-full bg-amber-50 px-2 py-0.5 font-semibold text-amber-700 ring-1 ring-amber-200">
                            <Clock class="h-3 w-3" />
                            Pending {{ bdt(stats.pending_purchases) }}
                        </span>
                        <Link href="/purchase" class="ml-auto font-semibold text-indigo-600 hover:text-indigo-800">
                            View →
                        </Link>
                    </div>
                </div>
            </div>

            <!-- ── Charts row ─────────────────────────────────────────── -->
            <div class="grid grid-cols-1 gap-4 lg:grid-cols-3">
                <!-- Monthly cash flow -->
                <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm lg:col-span-2">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <div>
                            <h2 class="text-sm font-bold text-slate-800">Invoiced vs Received</h2>
                            <p class="text-xs text-slate-500">Last 6 months · BDT equivalent</p>
                        </div>
                        <div class="flex items-center gap-4 text-xs font-medium text-slate-600">
                            <span class="flex items-center gap-1.5">
                                <span class="h-2.5 w-2.5 rounded-sm bg-indigo-500"></span> Invoiced
                            </span>
                            <span class="flex items-center gap-1.5">
                                <span class="h-2.5 w-2.5 rounded-sm bg-emerald-500"></span> Received
                            </span>
                        </div>
                    </div>

                    <div class="mt-6">
                        <div class="flex h-56 items-end gap-3 sm:gap-6">
                            <div
                                v-for="month in monthly"
                                :key="month.key"
                                class="group flex h-full flex-1 flex-col items-center justify-end"
                            >
                                <div class="flex h-full w-full items-end justify-center gap-1.5 sm:gap-2.5">
                                    <!-- Invoiced bar -->
                                    <div class="relative flex h-full w-full max-w-[26px] items-end">
                                        <div
                                            class="w-full rounded-t-md bg-indigo-500 transition-all duration-500 group-hover:bg-indigo-600"
                                            :style="{ height: `${barHeight(month.invoiced)}%` }"
                                        ></div>
                                        <div class="pointer-events-none absolute -top-8 left-1/2 z-10 hidden -translate-x-1/2 whitespace-nowrap rounded-md bg-slate-900 px-2 py-1 text-[10px] font-semibold text-white shadow group-hover:block">
                                            {{ bdt(month.invoiced) }}
                                        </div>
                                    </div>
                                    <!-- Received bar -->
                                    <div class="relative flex h-full w-full max-w-[26px] items-end">
                                        <div
                                            class="w-full rounded-t-md bg-emerald-500 transition-all duration-500 group-hover:bg-emerald-600"
                                            :style="{ height: `${barHeight(month.received)}%` }"
                                        ></div>
                                        <div class="pointer-events-none absolute -top-8 left-1/2 z-10 hidden -translate-x-1/2 whitespace-nowrap rounded-md bg-slate-900 px-2 py-1 text-[10px] font-semibold text-white shadow group-hover:block">
                                            {{ bdt(month.received) }}
                                        </div>
                                    </div>
                                </div>
                                <span class="mt-2 text-xs font-medium text-slate-500">{{ month.label }}</span>
                            </div>
                        </div>
                    </div>

                    <div class="mt-4 flex flex-wrap gap-x-6 gap-y-1 border-t border-slate-100 pt-3 text-xs text-slate-500">
                        <span>
                            This month invoiced:
                            <span class="font-semibold text-slate-800">{{ bdt(stats.invoiced_this_month) }}</span>
                        </span>
                        <span>
                            This month received:
                            <span class="font-semibold text-emerald-700">{{ bdt(stats.received_this_month) }}</span>
                        </span>
                    </div>
                </div>

                <!-- Invoice status donut -->
                <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
                    <div>
                        <h2 class="text-sm font-bold text-slate-800">Invoice Status</h2>
                        <p class="text-xs text-slate-500">{{ stats.total_invoices }} invoices in total</p>
                    </div>

                    <div class="mt-4 flex flex-col items-center gap-4">
                        <div class="relative h-40 w-40">
                            <svg viewBox="0 0 140 140" class="h-full w-full -rotate-90">
                                <circle cx="70" cy="70" :r="donutRadius" fill="none" stroke="#f1f5f9" stroke-width="16" />
                                <circle
                                    v-for="seg in donutSegments"
                                    :key="seg.status"
                                    cx="70"
                                    cy="70"
                                    :r="donutRadius"
                                    fill="none"
                                    :stroke="seg.color"
                                    stroke-width="16"
                                    :stroke-dasharray="seg.dasharray"
                                    :stroke-dashoffset="seg.dashoffset"
                                    class="transition-all duration-500"
                                />
                            </svg>
                            <div class="absolute inset-0 flex flex-col items-center justify-center">
                                <span class="text-2xl font-extrabold text-slate-900">{{ stats.total_invoices }}</span>
                                <span class="text-[11px] font-medium uppercase tracking-wider text-slate-500">Invoices</span>
                            </div>
                        </div>

                        <div class="w-full space-y-1.5">
                            <div
                                v-for="row in statusData"
                                :key="row.status"
                                class="flex items-center justify-between gap-2 text-xs"
                            >
                                <span class="flex items-center gap-2 font-medium text-slate-600">
                                    <span class="h-2.5 w-2.5 rounded-full" :style="{ backgroundColor: row.color }"></span>
                                    {{ row.label }}
                                </span>
                                <span class="tabular-nums font-semibold text-slate-800">
                                    {{ row.count }}
                                    <span class="ml-1 font-normal text-slate-400">{{ row.percent }}%</span>
                                </span>
                            </div>
                            <p v-if="statusData.length === 0" class="py-4 text-center text-xs text-slate-400">
                                No invoice data yet
                            </p>
                        </div>
                    </div>
                </div>
            </div>

            <!-- ── Recent Invoices + Top Outstanding ──────────────────── -->
            <div class="grid grid-cols-1 gap-4 xl:grid-cols-3">
                <!-- Recent invoices -->
                <div class="rounded-2xl border border-slate-200 bg-white shadow-sm xl:col-span-2">
                    <div class="flex items-center justify-between border-b border-slate-100 px-5 py-4">
                        <div class="flex items-center gap-2">
                            <span class="flex h-8 w-8 items-center justify-center rounded-lg bg-indigo-50 text-indigo-600">
                                <ReceiptText class="h-4 w-4" />
                            </span>
                            <h2 class="text-sm font-bold text-slate-800">Recent Invoices</h2>
                        </div>
                        <Link href="/invoice" class="text-xs font-semibold text-indigo-600 hover:text-indigo-800">
                            View all →
                        </Link>
                    </div>
                    <div class="overflow-x-auto">
                        <table class="w-full min-w-[620px] text-left text-sm">
                            <thead>
                                <tr class="border-b border-slate-100 text-[11px] font-semibold uppercase tracking-wider text-slate-500">
                                    <th class="px-5 py-3">Invoice</th>
                                    <th class="px-3 py-3">Client</th>
                                    <th class="px-3 py-3">Date</th>
                                    <th class="px-3 py-3 text-right">Total</th>
                                    <th class="px-5 py-3 text-right">Status</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-50">
                                <tr v-if="recentInvoices.length === 0">
                                    <td colspan="5" class="px-5 py-10 text-center text-sm text-slate-400">
                                        No invoices created yet.
                                    </td>
                                </tr>
                                <tr v-for="invoice in recentInvoices" :key="invoice.id" class="transition hover:bg-slate-50">
                                    <td class="whitespace-nowrap px-5 py-3">
                                        <Link :href="`/invoice/show/${invoice.id}`" class="font-semibold text-indigo-700 hover:underline">
                                            {{ invoice.invoice_no }}
                                        </Link>
                                    </td>
                                    <td class="max-w-[160px] truncate px-3 py-3 text-slate-700" :title="invoice.client_name">
                                        {{ invoice.client_name }}
                                    </td>
                                    <td class="whitespace-nowrap px-3 py-3 text-xs text-slate-500">
                                        {{ formatDate(invoice.invoice_date) }}
                                    </td>
                                    <td class="whitespace-nowrap px-3 py-3 text-right font-semibold tabular-nums text-slate-800">
                                        {{ invoice.currency }} {{ money(invoice.total_amount, 2) }}
                                    </td>
                                    <td class="whitespace-nowrap px-5 py-3 text-right">
                                        <span
                                            class="inline-flex rounded-full px-2.5 py-0.5 text-[11px] font-semibold ring-1"
                                            :class="statusChip(invoice.status)"
                                        >
                                            {{ statusLabel(invoice.status) }}
                                        </span>
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>

                <!-- Top outstanding clients -->
                <div class="rounded-2xl border border-slate-200 bg-white shadow-sm">
                    <div class="flex items-center justify-between border-b border-slate-100 px-5 py-4">
                        <div class="flex items-center gap-2">
                            <span class="flex h-8 w-8 items-center justify-center rounded-lg bg-amber-50 text-amber-600">
                                <BadgeDollarSign class="h-4 w-4" />
                            </span>
                            <h2 class="text-sm font-bold text-slate-800">Top Outstanding Clients</h2>
                        </div>
                        <Link href="/client-outstanding" class="text-xs font-semibold text-indigo-600 hover:text-indigo-800">
                            Report →
                        </Link>
                    </div>
                    <div class="space-y-4 p-5">
                        <p v-if="topOutstanding.length === 0" class="py-6 text-center text-sm text-slate-400">
                            All clients are fully paid.
                        </p>
                        <div v-for="client in topOutstanding" :key="client.id">
                            <div class="flex items-center justify-between gap-2 text-sm">
                                <span class="truncate font-medium text-slate-700">{{ client.name }}</span>
                                <span class="whitespace-nowrap font-semibold tabular-nums text-slate-900">{{ bdt(client.due) }}</span>
                            </div>
                            <div class="mt-1.5 h-1.5 w-full overflow-hidden rounded-full bg-slate-100">
                                <div class="h-full rounded-full bg-gradient-to-r from-amber-400 to-red-500" :style="{ width: `${dueWidth(client.due)}%` }"></div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- ── Recent Payments + Expiring Services + Mini Stats ───── -->
            <div class="grid grid-cols-1 gap-4 xl:grid-cols-3">
                <!-- Recent payments -->
                <div class="rounded-2xl border border-slate-200 bg-white shadow-sm">
                    <div class="flex items-center justify-between border-b border-slate-100 px-5 py-4">
                        <div class="flex items-center gap-2">
                            <span class="flex h-8 w-8 items-center justify-center rounded-lg bg-emerald-50 text-emerald-600">
                                <Wallet class="h-4 w-4" />
                            </span>
                            <h2 class="text-sm font-bold text-slate-800">Recent Payments</h2>
                        </div>
                        <Link href="/payment" class="text-xs font-semibold text-indigo-600 hover:text-indigo-800">
                            View all →
                        </Link>
                    </div>
                    <div class="divide-y divide-slate-50">
                        <p v-if="recentPayments.length === 0" class="px-5 py-8 text-center text-sm text-slate-400">
                            No payments received yet.
                        </p>
                        <div v-for="payment in recentPayments" :key="payment.id" class="flex items-center justify-between gap-3 px-5 py-3">
                            <div class="min-w-0">
                                <p class="truncate text-sm font-semibold text-slate-800">{{ payment.client_name }}</p>
                                <p class="text-xs text-slate-500">
                                    {{ payment.invoice_no }} · {{ payment.payment_method || '—' }} · {{ formatDate(payment.payment_date) }}
                                </p>
                            </div>
                            <span class="whitespace-nowrap text-sm font-bold tabular-nums text-emerald-700">
                                +{{ payment.currency }} {{ money(payment.amount, 2) }}
                            </span>
                        </div>
                    </div>
                </div>

                <!-- Expiring domain / hosting -->
                <div class="rounded-2xl border border-slate-200 bg-white shadow-sm">
                    <div class="flex items-center justify-between border-b border-slate-100 px-5 py-4">
                        <div class="flex items-center gap-2">
                            <span class="flex h-8 w-8 items-center justify-center rounded-lg bg-sky-50 text-sky-600">
                                <CalendarClock class="h-4 w-4" />
                            </span>
                            <h2 class="text-sm font-bold text-slate-800">Upcoming Expiries</h2>
                        </div>
                        <Link href="/domain-hosting" class="text-xs font-semibold text-indigo-600 hover:text-indigo-800">
                            Manage →
                        </Link>
                    </div>
                    <div class="max-h-[300px] divide-y divide-slate-50 overflow-y-auto">
                        <p v-if="expiringServices.length === 0" class="px-5 py-8 text-center text-sm text-slate-400">
                            No domain or hosting expiry in the next 60 days.
                        </p>
                        <div v-for="service in expiringServices" :key="`${service.id}-${service.label}`" class="flex items-center justify-between gap-3 px-5 py-3">
                            <div class="min-w-0">
                                <p class="truncate text-sm font-semibold text-slate-800" :title="service.website_url">
                                    {{ service.client_name }}
                                </p>
                                <p class="text-xs text-slate-500">
                                    {{ service.label }} · {{ formatDate(service.expire_date) }}
                                </p>
                            </div>
                            <span
                                class="inline-flex shrink-0 rounded-full px-2.5 py-0.5 text-[11px] font-semibold ring-1"
                                :class="expiryTone(service.days_left).chip"
                            >
                                {{ expiryLabel(service.days_left) }}
                            </span>
                        </div>
                    </div>
                </div>

                <!-- Mini stats -->
                <div class="grid grid-cols-2 gap-4">
                    <Link href="/client-list" class="flex flex-col justify-between rounded-2xl border border-slate-200 bg-white p-4 shadow-sm transition hover:border-indigo-200 hover:shadow-md">
                        <div class="flex items-center justify-between">
                            <span class="flex h-9 w-9 items-center justify-center rounded-lg bg-indigo-50 text-indigo-600">
                                <Building2 class="h-4 w-4" />
                            </span>
                            <span class="text-[11px] font-medium text-slate-400">{{ stats.active_clients }} active</span>
                        </div>
                        <div class="mt-3">
                            <p class="text-2xl font-extrabold text-slate-900">{{ stats.total_clients }}</p>
                            <p class="text-xs font-medium text-slate-500">Clients</p>
                        </div>
                    </Link>

                    <Link href="/vendor" class="flex flex-col justify-between rounded-2xl border border-slate-200 bg-white p-4 shadow-sm transition hover:border-sky-200 hover:shadow-md">
                        <span class="flex h-9 w-9 items-center justify-center rounded-lg bg-sky-50 text-sky-600">
                            <ShoppingCart class="h-4 w-4" />
                        </span>
                        <div class="mt-3">
                            <p class="text-2xl font-extrabold text-slate-900">{{ stats.total_vendors }}</p>
                            <p class="text-xs font-medium text-slate-500">Vendors</p>
                        </div>
                    </Link>

                    <Link href="/hr/employee" class="flex flex-col justify-between rounded-2xl border border-slate-200 bg-white p-4 shadow-sm transition hover:border-emerald-200 hover:shadow-md">
                        <span class="flex h-9 w-9 items-center justify-center rounded-lg bg-emerald-50 text-emerald-600">
                            <Users class="h-4 w-4" />
                        </span>
                        <div class="mt-3">
                            <p class="text-2xl font-extrabold text-slate-900">{{ stats.active_employees }}</p>
                            <p class="text-xs font-medium text-slate-500">Active Employees</p>
                        </div>
                    </Link>

                    <Link href="/loan" class="flex flex-col justify-between rounded-2xl border border-slate-200 bg-white p-4 shadow-sm transition hover:border-amber-200 hover:shadow-md">
                        <div class="flex items-center justify-between">
                            <span class="flex h-9 w-9 items-center justify-center rounded-lg bg-amber-50 text-amber-600">
                                <TrendingUp class="h-4 w-4" />
                            </span>
                            <span class="text-[11px] font-medium text-slate-400">{{ stats.active_loans }} active</span>
                        </div>
                        <div class="mt-3">
                            <p class="text-lg font-extrabold leading-tight text-slate-900">{{ bdt(stats.total_loan_amount) }}</p>
                            <p class="text-xs font-medium text-slate-500">Loan Portfolio</p>
                        </div>
                    </Link>
                </div>
            </div>
        </div>
    </AppLayout>
</template>
