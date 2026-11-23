<script setup lang="ts">
import { ref, computed, watch, nextTick } from 'vue'
import { Head, Link, router, useForm } from '@inertiajs/vue3'
import AppLayout from '@/layouts/AppLayout.vue'
import flatpickr from 'flatpickr'
import Swal from 'sweetalert2'
import { toast } from 'vue3-toastify'

import { type BreadcrumbItem } from '@/types';



const props = defineProps({
    payroll: Object,
    summary: Object,
})

const showPayModal  = ref(false)
const showBulkModal = ref(false)
const selectedDetail = ref(null)

const payDateInput = ref(null)
const bulkDateInput = ref(null)

const months = ['January','February','March','April','May','June',
                'July','August','September','October','November','December']

const monthLabel = computed(() =>
    `${months[props.payroll.month - 1]} ${props.payroll.year}`
);

const defaultApproveDate = computed(() => {
    const month = String(props.payroll.month).padStart(2, '0');
    return `${props.payroll.year}-${month}-01`;
});

const breadcrumbs = computed<BreadcrumbItem[]>(() => [
    {
        title: `Payroll - ${monthLabel.value}`,
        href: route('payroll.index'),
    },
]);

const statusClass = computed(() => ({
    'bg-yellow-50 text-yellow-700': props.payroll.status === 'draft',
    'bg-green-50 text-green-700':   props.payroll.status === 'approved',
    'bg-blue-50 text-blue-700':     props.payroll.status === 'disbursed',
}))

const payForm = useForm({
    payment_method:        '',
    payment_date:          new Date().toISOString().split('T')[0],
    transaction_reference: '',
    payment_notes:         '',
})

const bulkForm = useForm({
    payment_method:        '',
    payment_date:          new Date().toISOString().split('T')[0],
    transaction_reference: '',
    payment_notes:         '',
    detail_ids:            [],
})

function formatAmount(val) {
    return Number(val || 0).toLocaleString('en-BD', { minimumFractionDigits: 2 })
}


function approve() {
    let approveDateValue = defaultApproveDate.value

    Swal.fire({
        title: 'Are you sure you want to approve this payroll?',
        icon: 'warning',
        html: `
            <div style="text-align:left;">
                <label for="approve-date" style="display:block;font-size:14px;font-weight:600;color:#374151;margin-bottom:6px;">Approve Date</label>
                <input type="text" id="approve-date" placeholder="Select Approve Date" readonly
                    style="width:100%;padding:8px 12px;border:1px solid #c7d2fe;border-radius:6px;font-size:14px;background:#fff;color:#111827;">
            </div>
        `,
        showCancelButton: true,
        confirmButtonText: 'Yes, Approve',
        cancelButtonText: 'No',
        reverseButtons: true,
        focusConfirm: false,
        didOpen: () => {
            flatpickr('#approve-date', {
                dateFormat: 'Y-m-d',
                defaultDate: defaultApproveDate.value,
                maxDate: 'today',
                onChange(selectedDates, dateStr) {
                    approveDateValue = dateStr
                },
            })
        },
        preConfirm: () => approveDateValue,
    }).then((result) => {
        if (result.isConfirmed && result.value) {
            router.post(route('payroll.approve', props.payroll.id), {
                approve_date: result.value,
            }, {
                preserveScroll: true,
                onSuccess: () => {
                    Swal.fire(
                        'Approved!',
                        'Payroll has been approved successfully.',
                        'success'
                    )
                },
                onError: () => {
                    Swal.fire(
                        'Failed!',
                        'Unable to approve the payroll.',
                        'error'
                    )
                }
            })
        }
    })
}

function openPayModal(detail) {
    selectedDetail.value = detail
    showPayModal.value   = true
}

function submitPay() {
    payForm.post(route('payroll.pay', selectedDetail.value.id), {
        onSuccess: () => {
            showPayModal.value = false
            payForm.reset()
            toast.success('Payment recorded successfully.')
        },
        onError: () => {
            toast.error('Failed to record payment')
        }
    })
}

function submitBulkPay() {
    const unpaidIds = props.payroll.payroll_details
        .filter(d => d.payment_status === 'unpaid')
        .map(d => d.id)

    bulkForm.detail_ids = unpaidIds
    bulkForm.post(route('payroll.bulk-pay', props.payroll.id), {
        onSuccess: () => {
            showBulkModal.value = false
            bulkForm.reset()
            toast.success('Bulk payment completed successfully.')
        },
        onError: () => {
            toast.error('Bulk payment failed.')
        }
    })
}

watch(showPayModal, async (open) => {
    if (open) {
        await nextTick()

        flatpickr(payDateInput.value, {
            dateFormat: 'Y-m-d',
            defaultDate: payForm.payment_date,
            maxDate: 'today',
            onChange(selectedDates, dateStr) {
                payForm.payment_date = dateStr
            },
        })
    }
})

watch(showBulkModal, async (open) => {
    if (open) {
        await nextTick()

        flatpickr(bulkDateInput.value, {
            dateFormat: 'Y-m-d',
            defaultDate: bulkForm.payment_date,
            maxDate: 'today',
            onChange(selectedDates, dateStr) {
                bulkForm.payment_date = dateStr
            },
        })
    }
})


</script>


<template>
    <Head class="text-indigo-900 font-medium" :title="`Payroll - ${monthLabel}`"/>
    <AppLayout :breadcrumbs="breadcrumbs">
        <div class="flex h-full flex-1 flex-col gap-4 overflow-x-auto rounded-xl p-4">
             <!-- Header -->
            <div class="flex items-center justify-between mb-6">
                <!-- Left Side -->
                <div>
                    <div class="flex items-center gap-2">
                        <h1 class="text-2xl font-bold text-gray-800">{{ monthLabel }}</h1>
                        <span :class="statusClass" class="text-xs px-2 py-0.5 rounded-full font-medium capitalize">
                            {{ payroll.status }}
                        </span>
                    </div>
                    <p class="text-sm text-gray-400 mt-0.5">
                        Generated: {{ payroll.created_at?.split('T')[0] }}
                        <span v-if="payroll.approved_by"> · Approved by: {{ payroll.approved_by?.name }}</span>
                    </p>
                </div>

                <!-- Right Side -->
                <div class="flex items-center gap-3">
                    <!-- <a :href="route('payroll.pdf', payroll.id)"
                       target="_blank"
                       class="inline-flex items-center gap-1.5 px-4 py-2 bg-slate-800 hover:bg-slate-700 text-white text-sm font-semibold rounded-lg shadow transition">
                        ⬇ PDF
                    </a> -->
                    <Link :href="route('payroll.index')">
                        <button
                            class="px-4 py-2 bg-red-600 text-white rounded-lg shadow hover:bg-blue-900 transition duration-200">
                            ← Back
                        </button>
                    </Link>

                    <button v-if="payroll.status === 'draft'"
                            @click="approve"
                            class="px-4 py-2 bg-green-600 text-white text-sm rounded-lg hover:bg-green-700">
                        ✓ Approve
                    </button>
                    <button v-if="payroll.status === 'approved' && summary.unpaid_count > 0"
                            @click="showBulkModal = true"
                            class="px-4 py-2 bg-blue-900 text-white text-sm rounded-lg hover:bg-blue-800">
                        💳 Bulk Pay ({{ summary.unpaid_count }})
                    </button>
                </div>
            </div>

            <!-- Flash -->
            <div v-if="$page.props.flash?.success"
                 class="mb-4 bg-green-50 border border-green-200 text-green-700 px-4 py-3 rounded-lg text-sm">
                {{ $page.props.flash.success }}
            </div>

            <!-- Summary Cards -->
            <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-6 gap-3 mb-6">
                <div class="bg-white rounded-xl border shadow-sm p-4 text-center">
                    <p class="text-xs text-gray-400 mb-1">Employees</p>
                    <p class="text-2xl font-bold text-gray-800">{{ summary.total_employees }}</p>
                </div>
                <div class="bg-white rounded-xl border shadow-sm p-4 text-center">
                    <p class="text-xs text-gray-400 mb-1">Gross</p>
                    <p class="text-base font-bold text-blue-700">৳ {{ formatAmount(summary.total_gross) }}</p>
                </div>
                <div class="bg-white rounded-xl border shadow-sm p-4 text-center">
                    <p class="text-xs text-gray-400 mb-1">Deduction</p>
                    <p class="text-base font-bold text-red-600">৳ {{ formatAmount(summary.total_deduction) }}</p>
                </div>
                <div class="bg-white rounded-xl border shadow-sm p-4 text-center">
                    <p class="text-xs text-gray-400 mb-1">Net Payable</p>
                    <p class="text-base font-bold text-green-600">৳ {{ formatAmount(summary.total_net) }}</p>
                </div>
                <div class="bg-white rounded-xl border shadow-sm p-4 text-center">
                    <p class="text-xs text-gray-400 mb-1">Paid</p>
                    <p class="text-2xl font-bold text-green-600">{{ summary.paid_count }}</p>
                </div>
                <div class="bg-white rounded-xl border shadow-sm p-4 text-center">
                    <p class="text-xs text-gray-400 mb-1">Unpaid</p>
                    <p class="text-2xl font-bold text-yellow-600">{{ summary.unpaid_count }}</p>
                </div>
            </div>

            <!-- Table -->
            <div class="bg-white rounded-xl shadow-sm border overflow-x-auto">
                <table class="min-w-full border-collapse text-left text-sm">
                    <thead class="sticky top-0 bg-blue-900 text-gray-100 text-bold">
                        <tr>
                            <th class="px-3 py-3 text-left border">Employee</th>
                            <th class="px-3 py-3 text-left border">Department</th>
                            <th class="px-3 py-3 text-right border">Basic</th>
                            <th class="px-3 py-3 text-right border">Gross</th>
                            <th class="px-3 py-3 text-right border">Deduction</th>
                            <th class="px-3 py-3 text-right border">Net</th>
                            <th class="px-3 py-3 text-center border">Status</th>
                            <th class="px-3 py-3 text-center border">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr v-for="detail in payroll.payroll_details" :key="detail.id"
                            class="border-b hover:bg-gray-50">
                            <td class="px-3 py-3 border">
                                <p class="font-medium text-gray-800">{{ detail.employee.name }}</p>
                                <p class="text-xs text-gray-400 font-mono">{{ detail.employee.employee_id }}</p>
                            </td>
                            <td class="px-3 py-3 border text-gray-500 text-xs">{{ detail.employee.department?.name }}</td>
                            <td class="px-3 py-3 border text-right text-gray-600">৳ {{ formatAmount(detail.basic_salary) }}</td>
                            <td class="px-3 py-3 border text-right font-medium text-gray-700">৳ {{ formatAmount(detail.gross_salary) }}</td>
                            <td class="px-3 py-3 border text-right text-red-500">৳ {{ formatAmount(detail.total_deduction) }}</td>
                            <td class="px-3 py-3 border text-right font-bold text-green-700">৳ {{ formatAmount(detail.net_salary) }}</td>
                            <td class="px-3 py-3 border text-center">
                                <span :class="detail.payment_status === 'paid'
                                    ? 'bg-green-50 text-green-700'
                                    : 'bg-yellow-50 text-yellow-700'"
                                    class="text-xs px-2 py-0.5 rounded-full font-medium capitalize">
                                    {{ detail.payment_status }}
                                </span>
                            </td>
                            <td class="px-3 py-3 text-center">
                                <div class="flex items-center justify-center gap-2">
                                    <Link :href="route('payroll.payslip', detail.id)"
                                          class="text-blue-600 hover:underline text-xs">
                                        Payslip
                                    </Link>
                                    <button v-if="detail.payment_status === 'unpaid' && payroll.status === 'approved'"
                                            @click="openPayModal(detail)"
                                            class="text-green-600 hover:underline text-xs font-medium">
                                        Pay
                                    </button>
                                </div>
                            </td>
                        </tr>
                    </tbody>
                    <tfoot class="bg-gray-50 border-t-2">
                        <tr>
                            <td colspan="3" class="px-3 py-3 font-bold text-gray-700">Total</td>
                            <td class="px-3 py-3 text-right font-bold text-blue-700">৳ {{ formatAmount(summary.total_gross) }}</td>
                            <td class="px-3 py-3 text-right font-bold text-red-600">৳ {{ formatAmount(summary.total_deduction) }}</td>
                            <td class="px-3 py-3 text-right font-bold text-green-700">৳ {{ formatAmount(summary.total_net) }}</td>
                            <td colspan="2"></td>
                        </tr>
                    </tfoot>
                </table>
            </div>

            <!-- Single Pay Modal -->
            <div v-if="showPayModal" class="fixed inset-0 bg-black/40 flex items-center justify-center z-50">
                <div class="bg-white rounded-xl shadow-xl p-6 w-full max-w-md mx-4">
                    <h3 class="text-lg font-semibold text-gray-800 mb-1">Record Payment</h3>
                    <p class="text-sm text-gray-500 mb-5">
                        {{ selectedDetail?.employee?.name }} —
                        <span class="font-semibold text-green-700">৳ {{ formatAmount(selectedDetail?.net_salary) }}</span>
                    </p>

                    <div class="space-y-4">
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-1">
                                Payment Method <span class="text-red-500">*</span>
                            </label>
                            <select v-model="payForm.payment_method"
                                    class="w-full rounded-md border border-indigo-200 bg-white px-3 py-2 text-sm text-gray-900">
                                <option value="">— Select —</option>
                                <option value="cash">Cash</option>
                                <option value="bank">Bank Transfer</option>
                                <option value="mfs">MFS (bKash/Nagad)</option>
                            </select>
                        </div>

                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-1">
                                Payment Date <span class="text-red-500">*</span>
                            </label>
                            <input
                                ref="payDateInput"
                                type="text"
                                :value="payForm.payment_date"
                                placeholder="Select Payment Date"
                                readonly
                                class="w-full rounded-md border border-indigo-200 bg-white px-3 py-2 text-sm text-gray-900"
                            />
                        </div>

                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-1">Transaction Reference</label>
                            <input v-model="payForm.transaction_reference" type="text"
                                placeholder="TRX ID / Cheque No (optional)"
                                class="w-full rounded-md border border-indigo-200 bg-gray-100 px-3 py-2
                                    text-sm text-gray-900 cursor-not-allowed" />
                        </div>

                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-1">Notes</label>
                            <textarea v-model="payForm.payment_notes"
                                class="w-full rounded-lg border border-indigo-200 bg-white px-3 py-2 text-sm text-gray-900
                                placeholder-gray-400 shadow-sm
                                focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500 focus:outline-none
                                transition duration-150 ease-in-out resize-none" rows="2"></textarea>
                        </div>
                    </div>

                    <div class="flex justify-end gap-3 mt-6">
                        <button @click="showPayModal = false"
                                class="px-4 py-2 text-sm border rounded-lg text-gray-600 hover:bg-gray-50">
                            Cancel
                        </button>
                        <button @click="submitPay"
                                :disabled="payForm.processing || !payForm.payment_method || !payForm.payment_date"
                                class="px-4 py-2 text-sm bg-green-600 text-white rounded-lg hover:bg-green-700 disabled:opacity-50">
                            {{ payForm.processing ? 'Saving...' : '✓ Confirm Payment' }}
                        </button>
                    </div>
                </div>
            </div>
            <!-- Bulk Pay Modal -->
            <div v-if="showBulkModal" class="fixed inset-0 bg-black/40 flex items-center justify-center z-50">
                <div class="bg-white rounded-xl shadow-xl p-6 w-full max-w-md mx-4">
                    <h3 class="text-lg font-semibold text-gray-800 mb-1">Bulk Payment</h3>
                    <p class="text-sm text-gray-500 mb-5">
                        Pay all <span class="font-semibold">{{ summary.unpaid_count }}</span> unpaid employees at once.
                    </p>

                    <div class="space-y-4">
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-1">
                                Payment Method <span class="text-red-500">*</span>
                            </label>
                            <select v-model="bulkForm.payment_method"
                                    class="w-full rounded-md border border-indigo-200 bg-white px-3 py-2 text-sm text-gray-900">
                                <option value="">— Select —</option>
                                <option value="cash">Cash</option>
                                <option value="bank">Bank Transfer</option>
                                <option value="mfs">MFS (bKash/Nagad)</option>
                            </select>
                        </div>

                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-1">
                                Payment Date <span class="text-red-500">*</span>
                            </label>
                            <input
                                ref="bulkDateInput"
                                type="text"
                                :value="bulkForm.payment_date"
                                placeholder="Select Payment Date"
                                readonly
                                class="w-full rounded-md border border-indigo-200 bg-white px-3 py-2 text-sm text-gray-900"
                            />
                        </div>

                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-1">Transaction Reference</label>
                            <input v-model="bulkForm.transaction_reference" type="text"
                                placeholder="Batch TRX ID (optional)"
                                class="w-full rounded-md border border-indigo-200 bg-gray-100 px-3 py-2
                                    text-sm text-gray-900 cursor-not-allowed" />
                        </div>

                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-1">Notes</label>
                            <textarea v-model="bulkForm.payment_notes"
                                class="w-full rounded-lg border border-indigo-200 bg-white px-3 py-2 text-sm text-gray-900
                                placeholder-gray-400 shadow-sm
                                focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500 focus:outline-none
                                transition duration-150 ease-in-out resize-none" rows="2"></textarea>
                        </div>
                    </div>

                    <div class="flex justify-end gap-3 mt-6">
                        <button @click="showBulkModal = false"
                                class="px-4 py-2 text-sm border rounded-lg text-gray-600 hover:bg-gray-50">
                            Cancel
                        </button>
                        <button @click="submitBulkPay"
                                :disabled="bulkForm.processing || !bulkForm.payment_method || !bulkForm.payment_date"
                                class="px-4 py-2 text-sm bg-blue-900 text-white rounded-lg hover:bg-blue-800 disabled:opacity-50">
                            {{ bulkForm.processing ? 'Processing...' : '💳 Pay All' }}
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </AppLayout>
</template>


