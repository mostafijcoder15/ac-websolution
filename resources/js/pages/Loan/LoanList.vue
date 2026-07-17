<script setup lang="ts">
import AppLayout from '@/layouts/AppLayout.vue';
import { loan } from '@/routes';
import { ref } from 'vue';
import { toast } from 'vue3-toastify'
import { type BreadcrumbItem } from '@/types';
import Swal from 'sweetalert2'
import { Head, Link, router, useForm} from '@inertiajs/vue3';
import { Edit, Trash2 } from 'lucide-vue-next'
import dayjs from "dayjs";

import BaseModal from '@/components/ui/BaseModal.vue'
import LoanCreateEditForm from '@/pages/Loan/Partials/LoanCreateEditForm.vue'
import TabMenu from '@/pages/Loan/Components/TabMenu.vue'

const breadcrumbs: BreadcrumbItem[] = [
    {
        title: 'Loan List',
        href: loan().url,
    },
];

const props = defineProps({
    loanData: {
        type: Array,
        default: () => []
    },
    banks: {
        type: Array,
        default: () => []
    },
    microfinance: {
        type: Array,
        default: () => []
    },
    investors: {
        type: Array,
        default: () => []
    },
    working_capital_investors: {
        type: Array,
        default: () => []
    },
    filters: {
        type: Object,
        default: () => ({})
    },
});

const form = useForm({
    category: props.filters?.category || '',
    bank_id: props.filters?.bank_id || '',
    nbfi_id: props.filters?.nbfi_id || '',
    investor_id: props.filters?.investor_id || '',
    w_investor_id: props.filters?.w_investor_id || '',
})

const showLoanModal = ref(false)
const isEditMode = ref(false)
const selectedLoan = ref<any>(null)

/* Create */
function openCreateLoanModal() {
    isEditMode.value = false
    selectedLoan.value = null
    showLoanModal.value = true
}

/* Edit */
function openEditLoanModal(loan: any) {
    isEditMode.value = true
    selectedLoan.value = loan
    showLoanModal.value = true
}

function filter() {
    form.get('/loan')
}

function reset() {
    form.reset()
    router.get('/loan')
}

/* Delete */
function confirmDelete(id:any) {
    Swal.fire({
        title: 'Are you sure?',
        text: 'This loan will be deleted!',
        icon: 'warning',
        showCancelButton: true,
        confirmButtonColor: '#e3342f',
    }).then((result) => {
        if (result.isConfirmed) {
            router.delete(`loan/delete/${id}`, {
                onSuccess: () => {
                    Swal.fire('Deleted!', 'Loan deleted.', 'success')
                }
            })
        }
    })
}


const confirmToggle = (loan, event) => {
    const newStatus = loan.status == 1 ? 0 : 1
    const statusText = newStatus == 1 ? 'activate' : 'deactivate'

    // Prevent immediate checkbox change
    event.target.checked = loan.status == 1

    Swal.fire({
        title: `Are you sure you want to ${statusText} this loan?`,
        icon: 'warning',
        showCancelButton: true,
        confirmButtonText: 'Yes',
        cancelButtonText: 'No',
        reverseButtons: true
    }).then((result) => {
        if (result.isConfirmed) {
            router.post(`/loan/toggle-status/${loan.id}`, {}, {
                preserveScroll: true,
                onSuccess: () => {
                    // Update status only after confirmation
                    loan.status = newStatus
                    Swal.fire('Updated!', 'Loan status has been updated.', 'success')
                }
            })
        }
        // else do nothing, toggle visually stays in original state
    })
}

function handleSuccess() {
    showLoanModal.value = false

    toast.success(
        isEditMode.value
            ? 'Loan updated successfully'
            : 'Loan created successfully'
    )
}

const categoryType = (type) => {
    const labels = {
        institutional: 'Institutional Loan',
        personal: 'Personal Loan',
        working_capital: 'Working Capital',
        interest_free: 'Non Profit Loan',
    }
    return labels[type] || type
}
</script>

<template>
    <Head title="Loan List" />
    <AppLayout :breadcrumbs="breadcrumbs">
        <TabMenu  class="mt-2 ml-1"/>
        <div class="flex h-full flex-1 flex-col gap-4 overflow-x-auto rounded-xl p-4">
            <!-- 🔍 FILTER PANEL -->>
            <div class="bg-gray-200 shadow rounded-lg mb-2">
                <div class="p-4">
                    <!-- Title -->
                    <div class="flex justify-between items-center mb-3">
                        <h6 class="text-gray-900 font-semibold flex items-center">
                            <i class="bi bi-funnel me-1 mr-1"></i> Filter
                        </h6>
                    </div>
                    <form  @submit.prevent="filter" class="space-y-6">
                        <div class="grid grid-cols-1 md:grid-cols-12 gap-3 items-end">
                            <!-- Account -->
                            <div class="md:col-span-4">
                                <label class="block text-xs font-semibold text-gray-700 mb-1">Category</label>
                                <select v-model="form.category" class="w-full bg-color border border-indigo-200 placeholder-gray-400 text-gray-900 focus:border-indigo-500 focus:ring-indigo-500 rounded-md shadow-sm py-2 px-3"
                                    >
                                    <option value="" disabled readable>Select Category</option>
                                    <option value="institutional">Institutional Loan</option>
                                    <option value="personal">Personal Loan </option>
                                    <option value="working_capital">Working Capital</option>
                                    <option value="interest_free">Non Profit Loan</option>
                                </select>
                            </div>
                            <div class="md:col-span-4">
                                <label class="block text-xs font-semibold text-gray-700 mb-1">Bank</label>
                                <select v-model="form.bank_id" class="w-full bg-color border border-indigo-200 placeholder-gray-400 text-gray-900 focus:border-indigo-500 focus:ring-indigo-500 rounded-md shadow-sm py-2 px-3"
                                    >
                                    <option value="" disabled readable>Select Bank</option>
                                    <option v-for="bank in banks" :key="bank.id" :value="bank.id">
                                        {{ bank.bank_name }}
                                    </option>
                                </select>

                            </div>

                            <div class="md:col-span-4">
                                <label class="block text-xs font-semibold text-gray-700 mb-1">Microfinance Institute</label>
                                <select v-model="form.nbfi_id" class="w-full bg-color border border-indigo-200 placeholder-gray-400 text-gray-900 focus:border-indigo-500 focus:ring-indigo-500 rounded-md shadow-sm py-2 px-3"
                                    >
                                    <option value="" disabled readable>Select Microfinance</option>
                                    <option v-for="mf in microfinance" :key="mf.id" :value="mf.id">
                                        {{ mf.name }}
                                    </option>
                                </select>

                            </div>

                            <div class="md:col-span-4">
                                <label class="block text-xs font-semibold text-gray-700 mb-1">Investor</label>
                                <select v-model="form.investor_id" class="w-full bg-color border border-indigo-200 placeholder-gray-400 text-gray-900 focus:border-indigo-500 focus:ring-indigo-500 rounded-md shadow-sm py-2 px-3"
                                    >
                                    <option value="" disabled readable>Select Investor</option>
                                    <option v-for="inv in investors" :key="inv.id" :value="inv.id">
                                        {{ inv.name }}
                                    </option>
                                </select>

                            </div>

                            <div class="md:col-span-4">
                                <label class="block text-xs font-semibold text-gray-700 mb-1">Working Capital (Investor)</label>
                                <select v-model="form.w_investor_id" class="w-full bg-color border border-indigo-200 placeholder-gray-400 text-gray-900 focus:border-indigo-500 focus:ring-indigo-500 rounded-md shadow-sm py-2 px-3"
                                    >
                                    <option value="" disabled readable>Select One</option>
                                    <option v-for="inv in working_capital_investors" :key="inv.id" :value="inv.id">
                                        {{ inv.name }}
                                    </option>
                                </select>

                            </div>

                            <div class="md:col-span-2 flex gap-2">
                                <button
                                    type="submit"
                                    :disabled="form.processing"
                                    class="flex items-center justify-center text-white text-md px-3 py-2 rounded rounded-lg bg-blue-900 px-4 py-2 hover:bg-blue-500"
                                >
                                    <i class="bi bi-search mr-1"></i> Generate
                                </button>
                                <button
                                    type="button"
                                    @click="reset"
                                    class="flex items-center justify-center text-md rounded-lg border border-gray-300 px-4 py-2 text-white-700 bg-red-700 hover:bg-red-400"
                                >
                                    Reset
                                </button>
                            </div>
                        </div>
                    </form>
                </div>
            </div>
            <div class="flex w-full items-center mt-4 mb-3">
                <!-- Left Header -->
                <h2 class="text-xl font-bold text-gray-800 tracking-wide">
                    🏦 Loan List
                </h2>
                <!-- Right Side Buttons -->
                <div class="ml-auto flex gap-2">
                    <button
                        @click="openCreateLoanModal"
                        class="px-4 py-2 rounded-md bg-red-700 text-white font-medium hover:bg-blue-900 transition"
                    >
                        + Add Loan
                    </button>
                </div>
            </div>

             <div class="overflow-x-auto rounded-xl border border-gray-200 bg-white shadow-sm">
                <table class="min-w-full border-collapse text-left text-sm table-fixed">
                    <thead class="sticky top-0 bg-blue-900 text-gray-100 text-bold">
                        <tr>
                            <th class="px-4 py-2 border w-5">
                                Sl
                            </th>
                            <th class="px-4 py-2 border w-15">Category</th>
                            <th class="px-4 py-2 border w-35">Funding Source</th>
                            <th class="px-4 py-2 border w-10">Amount</th>
                            <th class="px-4 py-2 border w-5">Interest/ Share</th>
                            <th class="px-4 py-2 border w-20">Start Date</th>
                            <th class="px-4 py-2 border w-5">Status</th>
                            <th class="px-4 py-2 border w-5 text-center">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100">
                        <tr v-if="!props.loanData.data || props.loanData.data.length === 0">
                            <td colspan="8" class="text-center py-4 text-red-600 font-medium">
                               ⚠️ No data found
                            </td>
                        </tr>
                        <!-- Row -->
                        <tr v-for="(loan,index) in props.loanData.data" :key="loan.id" class="hover:bg-gray-50" v-else>
                            <td class="px-4 py-3 border text-gray-900">
                                 {{ ((props.loanData.current_page || 1) - 1) * (props.loanData.per_page || 40) + index + 1 }}
                            </td>

                            <!-- Type -->
                            <td class="px-4 py-3 border text-gray-900">
                                <span class="px-2 py-1 rounded text-xs"
                                    :class="{
                                        'bg-blue-100 text-blue-700': loan.loan_category === 'institutional',
                                        'bg-green-100 text-green-700': loan.loan_category === 'personal',
                                        'bg-yellow-100 text-red-700': loan.loan_category === 'working_capital',
                                        'bg-yellow-100 text-yellow-700': loan.loan_category === 'interest_free'
                                    }">
                                    {{ categoryType(loan.loan_category) }}
                                </span>
                            </td>

                            <!-- Source -->
                            <td class="px-4 py-3 border text-gray-900">
                                 <!-- Bank -->
                                <div v-if="loan.loan_sub_type === 'bank'">
                                    <span class="text-blue-700 font-medium">
                                        {{ loan.bank?.bank_name }}
                                    </span>
                                    <br>
                                    <span class="text-xs text-gray-500">(Bank)</span>
                                </div>

                                <!-- NBFI -->
                                <div v-else-if="loan.loan_sub_type === 'nbfi'">
                                    <span class="text-indigo-700 font-medium">
                                        {{ loan.nbfi?.name }}
                                    </span>
                                    <br>
                                    <span class="text-xs text-gray-500">(Microfinance Institute)</span>
                                </div>

                                <!-- Investor -->
                                <div v-else-if="['personal','interest_free','working_capital'].includes(loan.loan_category)">
                                    <span class="text-green-700 font-medium">
                                        {{ loan.investor?.name }}
                                    </span>
                                    <br>

                                    <span v-if="loan.investor?.type === 'working_capital'" class="text-xs text-orange-600 font-semibold">
                                        (Investor)
                                    </span>

                                    <span v-else-if="loan.investor?.type === 'investor'" class="text-xs text-purple-600 font-semibold">
                                        (Investor)
                                    </span>
                                </div>

                                <!-- Working Capital -->
                                <div v-else>
                                    <span class="text-gray-400 italic">-</span>
                                </div>
                            </td>

                            <!-- Amount -->
                            <td class="px-4 py-3 border font-semibold text-indigo-700 text-end">
                                {{ loan.loan_amount }} BDT
                            </td>

                            <!-- Interest -->
                            <td class="px-4 py-3 border text-gray-900 text-center">
                                <span v-if="loan.loan_category === 'interest_free'">
                                    0%
                                </span>

                                <span v-else-if="loan.loan_category === 'working_capital'">
                                    {{ Number(loan.interest_rate ?? 0) }}% (Share)
                                </span>

                                <span v-else>
                                    {{ Number(loan.interest_rate ?? 0) }}%
                                </span>
                            </td>

                            <!-- Date -->
                            <td class="px-4 py-3 border text-gray-900">{{ dayjs(loan.start_date).format("DD-MM-YYYY") }}</td>

                            <!-- Status -->
                            <td class="px-4 py-3 border text-gray-900">
                                <label class="relative inline-flex items-center cursor-pointer">
                                    <!-- Bind checkbox to temporary value so original status doesn't change until confirmed -->
                                    <input type="checkbox" class="sr-only peer" :checked="loan.status == 1" @change="confirmToggle(loan, $event)">
                                    <div
                                        class="w-11 h-6 bg-gray-200 peer-focus:outline-none peer-focus:ring-2 peer-focus:ring-gray-500 rounded-full peer peer-checked:bg-yellow-600
                                        after:content-[''] after:absolute after:top-[2px] after:left-[2px] after:bg-white after:border after:rounded-full after:h-5 after:w-5 after:transition-all peer-checked:after:translate-x-full"
                                    ></div>
                                </label>
                            </td>

                            <!-- Action -->
                            <td class="px-4 py-2 border">
                                <div class="flex items-center gap-2">
                                    <button @click="openEditLoanModal(loan)" class="text-blue-600 hover:text-green-800 rounded-md border border-blue-200 px-3 py-1.5 text-xs font-medium hover:bg-blue-50">
                                    <Edit class="w-5 h-5" />
                                    </button>

                                    <button  @click="confirmDelete(loan.id)" class="text-red-600 hover:text-red-800 rounded-md border border-blue-200 px-3 py-1.5 text-xs font-medium hover:bg-blue-50">
                                    <Trash2 class="w-5 h-5" />
                                    </button>
                                </div>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>

            <div v-if="props.loanData.total > props.loanData.per_page" class="mt-4 flex justify-center space-x-1">
                <template v-for="link in props.loanData.links" :key="link.label">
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
                    <span v-else class="px-3 py-1 text-gray-400" v-html="link.label" />
                </template>
            </div>

        </div>
        <!-- Modal -->
        <BaseModal
            :show="showLoanModal"
            :title="isEditMode ? 'Edit Loan' : 'Add Loan'"
            @close="showLoanModal = false"
        >

            <LoanCreateEditForm
                :loan="selectedLoan"
                :isEdit="isEditMode"
                :banks="banks"
                :microfinance="microfinance"
                :investors="props.investors"
                :working_capital_investors="props.working_capital_investors"
                @success="handleSuccess"
                @close="showLoanModal = false"
            />

        </BaseModal>
    </AppLayout>
</template>
