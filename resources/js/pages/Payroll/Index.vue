<script setup lang="ts">
import AppLayout from '@/layouts/AppLayout.vue'
import { Head, Link, router } from '@inertiajs/vue3';
import { type BreadcrumbItem } from '@/types';
import Swal from 'sweetalert2'

const breadcrumbs: BreadcrumbItem[] = [
    {
        title: 'Payroll',
        href: route('payroll.index'),
    },
];

defineProps({
    payrolls: Object,
})

const monthNames = [
    'January','February','March','April','May','June',
    'July','August','September','October','November','December'
]

function monthName(month) {
    return monthNames[month - 1] ?? ''
}

function statusBadge(status) {
    return {
        'bg-yellow-50 text-yellow-700': status === 'draft',
        'bg-green-50  text-green-700':  status === 'approved',
        'bg-blue-50   text-blue-700':   status === 'disbursed',
    }
}

function formatAmount(val) {
    return Number(val || 0).toLocaleString('en-BD', { minimumFractionDigits: 2 })
}

function formatDate(date) {
    if (!date) return '—'
    return new Date(date).toLocaleDateString('en-BD', {
        day: '2-digit', month: 'short', year: 'numeric'
    })
}

function confirmDelete(id: any, monthLabel: string) {
    Swal.fire({
        title: 'Are you sure?',
        text: `${monthLabel} payroll will be permanently deleted!`,
        icon: 'warning',
        showCancelButton: true,
        confirmButtonColor: '#e3342f',
        cancelButtonColor: '#6b7280',
        confirmButtonText: 'Yes, Delete!',
        cancelButtonText: 'Cancel',
    }).then((result) => {
        if (result.isConfirmed) {
            router.delete(route('payroll.destroy', id), {
                onSuccess: () => {
                    Swal.fire(
                        'Deleted!',
                        `${monthLabel} payroll has been deleted.`,
                        'success'
                    )
                },
                onError: (errors) => {
                    Swal.fire(
                        'Error!',
                        Object.values(errors)[0] as string,
                        'error'
                    )
                },
            })
        }
    })
}
</script>

<template>
    <Head class="text-indigo-900 font-medium" title="Payroll"/>
    <AppLayout :breadcrumbs="breadcrumbs">
        <div class="flex h-full flex-1 flex-col gap-4 overflow-x-auto rounded-xl p-4">

            <!-- Header -->
            <div class="flex items-center justify-between mb-6">
                <div>
                    <h1 class="text-2xl font-bold text-gray-800">Payroll</h1>
                    <p class="text-sm text-gray-500 mt-0.5">Monthly salary management</p>
                </div>
                <Link
                    :href="route('payroll.create')"
                    class="flex items-center gap-2 bg-blue-900 text-white px-4 py-2 rounded-lg hover:bg-blue-800 transition text-sm font-medium"
                >
                    + Generate Payroll
                </Link>
            </div>

            <!-- Flash -->
            <div v-if="$page.props.flash?.success"
                 class="mb-5 bg-green-50 border border-green-200 text-green-700 px-4 py-3 rounded-lg text-sm">
                {{ $page.props.flash.success }}
            </div>

            <!-- Summary Stats -->
            <div class="grid grid-cols-2 sm:grid-cols-4 gap-3 mb-6">
                <div class="bg-white rounded-xl border shadow-sm p-4">
                    <p class="text-xs text-gray-400 mb-1">Total Months</p>
                    <p class="text-2xl font-bold text-gray-800">{{ payrolls.total }}</p>
                </div>
                <div class="bg-white rounded-xl border shadow-sm p-4">
                    <p class="text-xs text-gray-400 mb-1">Draft</p>
                    <p class="text-2xl font-bold text-yellow-600">
                        {{ payrolls.data.filter(p => p.status === 'draft').length }}
                    </p>
                </div>
                <div class="bg-white rounded-xl border shadow-sm p-4">
                    <p class="text-xs text-gray-400 mb-1">Approved</p>
                    <p class="text-2xl font-bold text-green-600">
                        {{ payrolls.data.filter(p => p.status === 'approved').length }}
                    </p>
                </div>
                <div class="bg-white rounded-xl border shadow-sm p-4">
                    <p class="text-xs text-gray-400 mb-1">Disbursed</p>
                    <p class="text-2xl font-bold text-blue-700">
                        {{ payrolls.data.filter(p => p.status === 'disbursed').length }}
                    </p>
                </div>
            </div>

            <!-- Payroll Cards Grid -->
            <div v-if="payrolls.data.length > 0"
                 class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4">
                <Link
                    v-for="payroll in payrolls.data"
                    :key="payroll.id"
                    :href="route('payroll.show', payroll.id)"
                    class="bg-white rounded-xl border shadow-sm hover:shadow-md transition overflow-hidden group"
                >
                    <!-- Card Top -->
                    <div class="p-5 border-b">
                        <div class="flex items-start justify-between">
                            <div>
                                <h3 class="text-lg font-bold text-gray-800 group-hover:text-blue-900 transition">
                                    {{ monthName(payroll.month) }} {{ payroll.year }}
                                </h3>
                                <p class="text-xs text-gray-400 mt-0.5">
                                    {{ payroll.payroll_details_count }} employees
                                </p>
                            </div>
                            <span :class="statusBadge(payroll.status)"
                                  class="text-xs px-2.5 py-1 rounded-full font-medium capitalize">
                                {{ payroll.status }}
                            </span>
                        </div>
                    </div>

                    <!-- Card Body -->
                    <div class="px-5 py-4 space-y-2">
                        <div class="flex justify-between text-sm">
                            <span class="text-gray-400">Gross Salary</span>
                            <span class="font-medium text-gray-700">
                                ৳ {{ formatAmount(payroll.total_gross) }}
                            </span>
                        </div>
                        <div class="flex justify-between text-sm">
                            <span class="text-gray-400">Net Payable</span>
                            <span class="font-bold text-green-700">
                                ৳ {{ formatAmount(payroll.total_net) }}
                            </span>
                        </div>
                        <div v-if="payroll.payment_date" class="flex justify-between text-sm">
                            <span class="text-gray-400">Payment Date</span>
                            <span class="text-gray-600">{{ formatDate(payroll.payment_date) }}</span>
                        </div>
                    </div>

                    <!-- Card Footer -->
                    <div class="px-5 py-3 bg-gray-50 border-t flex items-center justify-between">
                        <span class="text-xs text-gray-400">
                            Created: {{ formatDate(payroll.created_at) }}
                        </span>

                        <!-- ✅ View + Delete actions -->
                        <div class="flex items-center gap-3">
                            <Link
                                :href="route('payroll.show', payroll.id)"
                                class="text-xs text-blue-700 font-medium group-hover:underline"
                            >
                                View Details →
                            </Link>

                            <!-- Disbursed হলে delete button দেখাবে না -->
                              <!-- v-if="payroll.status !== 'disbursed'" -->
                            <button

                                @click.prevent="confirmDelete(payroll.id, `${monthName(payroll.month)} ${payroll.year}`)"
                                class="text-xs text-red-500 font-medium hover:underline"
                            >
                                Delete
                            </button>
                        </div>
                    </div>
                    <!-- <div class="px-5 py-3 bg-gray-50 border-t flex items-center justify-between">
                        <span class="text-xs text-gray-400">
                            Created: {{ formatDate(payroll.created_at) }}
                        </span>
                        <span class="text-xs text-blue-700 font-medium group-hover:underline">
                            View Details →
                        </span>
                    </div> -->
                </Link>
            </div>

            <!-- Empty State -->
            <div v-else
                 class="bg-white rounded-xl border shadow-sm py-16 text-center">
                <div class="text-5xl mb-4">📋</div>
                <h3 class="text-lg font-semibold text-gray-700 mb-1">No payroll generated yet</h3>
                <p class="text-sm text-gray-400 mb-5">Generate your first monthly payroll to get started.</p>
                <Link
                    :href="route('payroll.create')"
                    class="inline-flex items-center gap-2 bg-blue-900 text-white px-5 py-2 rounded-lg hover:bg-blue-800 text-sm font-medium"
                >
                    + Generate Payroll
                </Link>
            </div>

            <!-- Pagination -->
            <div v-if="payrolls.total > payrolls.per_page"
                 class="flex justify-center gap-1 mt-6">
                <template v-for="(link, i) in payrolls.links" :key="i">
                    <Link
                    <Link
                        v-if="link.url"
                        :href="link.url"
                        class="px-3 py-1 rounded border text-black"
                        :class="{
                            'bg-green-600 text-white': link.active,
                            'hover:bg-gray-100': !link.active
                        }"
                        preserve-state
                    >
                        <span v-html="link.label" />
                    </Link>
                    <span
                        v-else
                        class="px-3 py-1.5 text-gray-400 border rounded-lg text-sm"
                        v-html="link.label"
                    />
                </template>
            </div>

        </div>
    </AppLayout>
</template>


