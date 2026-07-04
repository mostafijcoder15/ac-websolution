<script setup lang="ts">
    import { computed } from 'vue'
    import { Link, Head } from '@inertiajs/vue3'
    import AppLayout from '@/layouts/AppLayout.vue'
    import { type BreadcrumbItem } from '@/types';

    const props = defineProps({
        detail: Object,
    })

    const months = [
        'January','February','March','April','May','June',
        'July','August','September','October','November','December'
    ]

    const monthLabel = computed(() =>
        `${months[props.detail.payroll_month.month - 1]} ${props.detail.payroll_month.year}`
    )

    const breadcrumbs = computed<BreadcrumbItem[]>(() => [
        {
            title: `Payslip - ${props.detail.employee.name}`,
            href: route('payroll.index'),
        },
    ]);

    // Earnings list — ভবিষ্যতে Bonus, OT যোগ হলে এখানে আসবে
    const earnings = computed(() => [
        { label: 'Basic Salary',          value: props.detail.basic_salary },
        { label: 'House Rent Allowance',  value: props.detail.house_rent_allowance },
        { label: 'Medical Allowance',     value: props.detail.medical_allowance },
        { label: 'Transport Allowance',   value: props.detail.transport_allowance },
        { label: 'Mobile Allowance',      value: props.detail.mobile_allowance },
        { label: 'Other Allowance',       value: props.detail.other_allowance },
        { label: 'Overtime',              value: props.detail.ot_amount },
        { label: 'Bonus',                 value: props.detail.bonus_amount },
    ].filter(i => i.value > 0)) // 0 value গুলো hide হবে

    // Deductions list — ভবিষ্যতে Loan, Tax, Deduction যোগ হলে এখানে আসবে
    const deductions = computed(() => [
        { label: 'Absent Deduction',      value: props.detail.absent_deduction },
        { label: 'Late Deduction',        value: props.detail.late_deduction },
        { label: 'Provident Fund (10%)',  value: props.detail.provident_fund_employee },
        { label: 'Income Tax',            value: props.detail.income_tax },
        { label: 'Loan Installment',      value: props.detail.loan_installment },
        { label: 'Advance Recovery',      value: props.detail.advance_deduction },
        { label: 'Other Deduction',       value: props.detail.other_deduction },
    ].filter(i => i.value > 0)) // 0 value গুলো hide হবে

    function formatAmount(val) {
        return Number(val || 0).toLocaleString('en-BD', { minimumFractionDigits: 2 })
    }

    function formatDate(date) {
        if (!date) return '—'
        return new Date(date).toLocaleDateString('en-BD', {
            day: '2-digit', month: 'short', year: 'numeric'
        })
    }

    function printPayslip() {
        window.print()
    }

    function downloadPdf() {
        window.open(
            route('payroll.payslip.pdf', detail.id),
            '_blank'
        )
    }
</script>
<template>
    <Head class="text-indigo-900 font-medium" :title="`Payslip - ${detail.employee.name}`"/>
    <AppLayout :breadcrumbs="breadcrumbs">
         <div class="flex h-full flex-1 flex-col gap-4 overflow-x-auto rounded-xl p-4">

            <!-- Actions (Print এ hide হবে) -->
            <div class="flex items-center justify-between mb-5 print:hidden">
                <Link :href="route('payroll.show', detail.payroll_month.id)"
                      class="px-4 py-2 bg-red-600 text-white rounded-lg shadow hover:bg-blue-900 transition duration-200">← Back</Link>
                <div class="flex gap-2">
                    <button @click="printPayslip"
                            class="flex items-center gap-2 px-4 py-2 bg-green-600 text-white rounded-lg shadow hover:bg-red-900 transition duration-200">
                        🖨️ Print
                    </button>
                    <button @click="downloadPdf"
                            class="flex items-center gap-2 px-4 py-2 bg-blue-900 text-white rounded-lg text-sm hover:bg-blue-800">
                        ⬇️ Download PDF
                    </button>
                </div>
            </div>

            <!-- Payslip Card -->
            <div id="payslip-content" class="bg-white rounded-xl shadow-sm border overflow-hidden print:shadow-none print:border-0">

                <!-- Header -->
                <div class="bg-blue-900 text-white px-8 py-6">
                    <div class="flex items-start justify-between">
                        <div>
                            <h1 class="text-2xl font-bold tracking-wide">PAYSLIP</h1>
                            <p class="text-blue-200 text-sm mt-1">{{ monthLabel }}</p>
                        </div>
                        <div class="text-right">
                            <p class="text-xl font-bold">WebSolution IT Limited</p>
                            <p class="text-blue-200 text-sm"> Siddeswari, Dahaka-1217</p>
                            <p class="text-blue-200 text-xs mt-1">websolutioninfo24@gmail.com</p>
                        </div>
                    </div>
                </div>

                <!-- Employee Info -->
                <div class="px-8 py-5 border-b bg-gray-50">
                    <div class="grid grid-cols-2 sm:grid-cols-4 gap-4">
                        <div>
                            <p class="text-xs text-gray-400 mb-0.5">Employee ID</p>
                            <p class="text-sm font-semibold font-mono text-blue-700">
                                {{ detail.employee.employee_id }}
                            </p>
                        </div>
                        <div>
                            <p class="text-xs text-gray-400 mb-0.5">Employee Name</p>
                            <p class="text-sm font-semibold text-gray-800">{{ detail.employee.name }}</p>
                        </div>
                        <div>
                            <p class="text-xs text-gray-400 mb-0.5">Department</p>
                            <p class="text-sm font-semibold text-gray-800">
                                {{ detail.employee.department?.name ?? '—' }}
                            </p>
                        </div>
                        <div>
                            <p class="text-xs text-gray-400 mb-0.5">Designation</p>
                            <p class="text-sm font-semibold text-gray-800">
                                {{ detail.employee.designation?.name ?? '—' }}
                            </p>
                        </div>
                        <div>
                            <p class="text-xs text-gray-400 mb-0.5">Join Date</p>
                            <p class="text-sm font-semibold text-gray-800">
                                {{ formatDate(detail.employee.join_date) }}
                            </p>
                        </div>
                        <div>
                            <p class="text-xs text-gray-400 mb-0.5">Employment Type</p>
                            <p class="text-sm font-semibold text-gray-800 capitalize">
                                {{ detail.employee.employment_type?.replace('_', ' ') }}
                            </p>
                        </div>
                        <div>
                            <p class="text-xs text-gray-400 mb-0.5">Pay Period</p>
                            <p class="text-sm font-semibold text-gray-800">{{ monthLabel }}</p>
                        </div>
                        <div>
                            <p class="text-xs text-gray-400 mb-0.5">Payment Status</p>
                            <span :class="detail.payment_status === 'paid'
                                ? 'bg-green-50 text-green-700'
                                : 'bg-yellow-50 text-yellow-700'"
                                class="text-xs px-2 py-0.5 rounded-full font-medium capitalize">
                                {{ detail.payment_status }}
                            </span>
                        </div>
                    </div>
                </div>

                <!-- Attendance Summary -->
                <div class="px-8 py-4 border-b bg-blue-50">
                    <p class="text-xs font-semibold text-gray-500 uppercase tracking-wide mb-3">
                        Attendance Summary
                    </p>
                    <div class="grid grid-cols-3 sm:grid-cols-6 gap-3">
                        <div class="text-center">
                            <p class="text-lg font-bold text-gray-800">{{ detail.total_working_days }}</p>
                            <p class="text-xs text-gray-400">Working Days</p>
                        </div>
                        <div class="text-center">
                            <p class="text-lg font-bold text-green-600">{{ detail.present_days }}</p>
                            <p class="text-xs text-gray-400">Present</p>
                        </div>
                        <div class="text-center">
                            <p class="text-lg font-bold"
                               :class="detail.absent_days > 0 ? 'text-red-600' : 'text-gray-400'">
                                {{ detail.absent_days }}
                            </p>
                            <p class="text-xs text-gray-400">Absent</p>
                        </div>
                        <div class="text-center">
                            <p class="text-lg font-bold text-blue-600">{{ detail.leave_days }}</p>
                            <p class="text-xs text-gray-400">Leave</p>
                        </div>
                        <div class="text-center">
                            <p class="text-lg font-bold text-purple-600">{{ detail.ot_hours }}</p>
                            <p class="text-xs text-gray-400">OT Hours</p>
                        </div>
                        <div class="text-center">
                            <p class="text-lg font-bold"
                               :class="detail.late_minutes > 0 ? 'text-orange-500' : 'text-gray-400'">
                                {{ detail.late_minutes }}
                            </p>
                            <p class="text-xs text-gray-400">Late (min)</p>
                        </div>
                    </div>
                </div>

                <!-- Earnings & Deductions -->
                <div class="px-8 py-5">
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-6">

                        <!-- Earnings -->
                        <div>
                            <p class="text-xs font-semibold text-gray-500 uppercase tracking-wide mb-3">
                                Earnings
                            </p>
                            <div class="space-y-2">
                                <div v-for="item in earnings" :key="item.label"
                                     class="flex justify-between text-sm">
                                    <span class="text-gray-600">{{ item.label }}</span>
                                    <span class="font-medium text-gray-800">
                                        ৳ {{ formatAmount(item.value) }}
                                    </span>
                                </div>
                            </div>
                            <div class="mt-3 pt-3 border-t flex justify-between text-sm font-bold text-blue-900">
                                <span>Total Earnings</span>
                                <span>৳ {{ formatAmount(detail.gross_salary) }}</span>
                            </div>
                        </div>

                        <!-- Deductions -->
                        <div>
                            <p class="text-xs font-semibold text-gray-500 uppercase tracking-wide mb-3">
                                Deductions
                            </p>
                            <div class="space-y-2">
                                <div v-for="item in deductions" :key="item.label"
                                     class="flex justify-between text-sm">
                                    <span class="text-gray-600">{{ item.label }}</span>
                                    <span class="font-medium"
                                          :class="item.value > 0 ? 'text-red-600' : 'text-gray-400'">
                                        ৳ {{ formatAmount(item.value) }}
                                    </span>
                                </div>
                            </div>
                            <div class="mt-3 pt-3 border-t flex justify-between text-sm font-bold text-red-700">
                                <span>Total Deductions</span>
                                <span>৳ {{ formatAmount(detail.total_deduction) }}</span>
                            </div>
                        </div>

                    </div>
                </div>

                <!-- Net Salary -->
                <div class="mx-8 mb-5 bg-blue-900 text-white rounded-xl px-6 py-4">
                    <div class="flex items-center justify-between">
                        <div>
                            <p class="text-blue-200 text-sm">Net Salary Payable</p>
                            <p class="text-blue-200 text-xs mt-0.5">
                                Gross ৳{{ formatAmount(detail.gross_salary) }}
                                − Deduction ৳{{ formatAmount(detail.total_deduction) }}
                            </p>
                        </div>
                        <p class="text-3xl font-bold">৳ {{ formatAmount(detail.net_salary) }}</p>
                    </div>
                </div>

                <!-- Payment Info (paid হলে দেখাবে) -->
                <div v-if="detail.payment_status === 'paid'"
                     class="mx-8 mb-5 bg-green-50 border border-green-200 rounded-xl px-6 py-4">
                    <p class="text-xs font-semibold text-green-700 uppercase tracking-wide mb-2">
                        Payment Information
                    </p>
                    <div class="grid grid-cols-2 sm:grid-cols-4 gap-3 text-sm">
                        <div>
                            <p class="text-xs text-gray-400">Payment Date</p>
                            <p class="font-medium text-gray-800">{{ formatDate(detail.payment_date) }}</p>
                        </div>
                        <div>
                            <p class="text-xs text-gray-400">Payment Method</p>
                            <p class="font-medium text-gray-800 uppercase">{{ detail.payment_method }}</p>
                        </div>
                        <div v-if="detail.transaction_reference">
                            <p class="text-xs text-gray-400">Transaction Ref</p>
                            <p class="font-medium text-gray-800 font-mono">{{ detail.transaction_reference }}</p>
                        </div>
                        <div v-if="detail.payment_notes">
                            <p class="text-xs text-gray-400">Notes</p>
                            <p class="font-medium text-gray-800">{{ detail.payment_notes }}</p>
                        </div>
                    </div>
                </div>

                <!-- Footer -->
                <div class="px-8 pb-6 border-t pt-4">
                    <div class="flex justify-between items-end">
                        <div>
                            <p class="text-xs text-gray-400">
                                Generated: {{ new Date().toLocaleDateString('en-BD') }}
                            </p>
                            <p class="text-xs text-gray-400 mt-0.5">
                                This is a system generated payslip.
                            </p>
                        </div>
                        <div class="text-right">
                            <div class="border-t border-gray-400 pt-1 w-36">
                                <p class="text-xs text-gray-400">Authorized Signature</p>
                            </div>
                        </div>
                    </div>
                </div>

            </div>
        </div>
    </AppLayout>
</template>



<style>
@media print {
    /* Print এ শুধু payslip দেখাবে */
    body * { visibility: hidden; }
    #payslip-content,
    #payslip-content * { visibility: visible; }
    #payslip-content {
        position: absolute;
        top: 0;
        left: 0;
        width: 100%;
        box-shadow: none !important;
        border: none !important;
    }
}
</style>
