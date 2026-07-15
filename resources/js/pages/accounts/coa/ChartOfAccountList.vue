<script setup lang="ts">
import AppLayout from '@/layouts/AppLayout.vue';
import { ref } from 'vue';
import { toast } from 'vue3-toastify'

// import axios from 'axios';
import { type BreadcrumbItem } from '@/types';
import Swal from 'sweetalert2'
import { Head, Link, router, useForm} from '@inertiajs/vue3';
import { Edit, Trash2 } from 'lucide-vue-next'

import BaseModal from '@/components/ui/BaseModal.vue'
import ChartOfAccountCreateEditForm from '@/pages/accounts/coa/Partials/ChartOfAccountCreateEditForm.vue'


const breadcrumbs: BreadcrumbItem[] = [
    {
        title: 'Chart of Account List',
        href: '/chart-of-accounts',
    },
];

const props = defineProps({
    accounts: Object,
    parents: Array,
    filters: {
        type: Object,
        default: () => ({})
    }
})

const form = useForm({
    account_code: props.filters?.account_code ?? '',
    account_name: props.filters?.account_name ?? '',
    account_type: props.filters?.account_type ?? '',
    account_category: props.filters?.account_category ?? '',
    parent_id: props.filters?.parent_id ?? '',
    status: props.filters?.status ?? '',
})

function filter() {
    form.get(route('chart_of_accounts'))
}

function reset() {
    form.reset()
    router.get(route('chart_of_accounts'))
}

/* ---------------- Modal State ---------------- */

const showModal = ref(false)

const isEditMode = ref(false)
const selectedAccount = ref<any>(null)

/* ---------------- Create ---------------- */

function openCreateAccountModal() {
    isEditMode.value = false
    selectedAccount.value = null
    showModal.value = true
}

function openEditAccountModal(account: any) {
    isEditMode.value = true
    selectedAccount.value = account
    showModal.value = true
}

/* ---------------- Delete ---------------- */

function confirmDelete(id:any) {
  Swal.fire({
    title: 'Are you sure?',
    text: 'This account will be permanently deleted!',
    icon: 'warning',
    showCancelButton: true,
    confirmButtonColor: '#e3342f',
    cancelButtonColor: '#6c757d',
    confirmButtonText: 'Yes, delete it!'
  }).then((result) => {
    if (result.isConfirmed) {
      router.delete(`chart-of-accounts/delete/${id}`, {
        onSuccess: () => {
          Swal.fire('Deleted!', 'The account has been deleted.', 'success')
        },
        onError: () => {
          Swal.fire('Error!', 'Something went wrong.', 'error')
        }
      })
    }
  })
}

const confirmToggle = (account, event) => {
    const newStatus = account.status == 1 ? 0 : 1
    const statusText = newStatus == 1 ? 'activate' : 'deactivate'

    // Prevent immediate checkbox change
    event.target.checked = account.status == 1

    Swal.fire({
        title: `Are you sure you want to ${statusText} this account?`,
        icon: 'warning',
        showCancelButton: true,
        confirmButtonText: 'Yes',
        cancelButtonText: 'No',
        reverseButtons: true
    }).then((result) => {
        if (result.isConfirmed) {
            router.post(`/chart-of-accounts/toggle-status/${account.id}`, {}, {
                preserveScroll: true,
                onSuccess: () => {
                    // Update status only after confirmation
                    account.status = newStatus
                    Swal.fire('Updated!', 'Account status has been updated.', 'success')
                }
            })
        }
        // else do nothing, toggle visually stays in original state
    })
}

function handleSuccess() {
    showModal.value = false
    toast.success(
        isEditMode.value
            ? 'Chart Of Accounts updated successfully'
            : 'Chart Of Accounts created successfully',
        { position: 'top-right' }
    )
}

const accountCategoryColor = (type) => {
    const colors = {
        Revenue: 'text-green-600 font-semibold',
        COGS: 'text-red-500 font-semibold',
        'Operating Expense': 'text-yellow-600 font-semibold',
        Other: 'text-gray-500'
    }

    return colors[type] || 'text-black'
}




</script>

<template>
    <Head title="Chart of Account List" />
    <AppLayout :breadcrumbs="breadcrumbs">

        <div class="flex h-full flex-1 flex-col gap-4 overflow-x-auto rounded-xl p-4">
            <div class="bg-gray-200 shadow rounded-lg mb-2">
            <div class="p-4">

                <!-- Title -->
                <div class="flex justify-between items-center mb-3">
                    <h6 class="text-gray-900 font-semibold flex items-center">
                        <i class="bi bi-funnel me-1 mr-1"></i> Filter
                    </h6>
                </div>

                <form @submit.prevent="filter" class="space-y-6">
                    <div class="grid grid-cols-1 md:grid-cols-12 gap-3 items-end">

                        <!-- Account Code -->
                        <div class="md:col-span-2">
                            <label class="block text-xs font-semibold text-gray-700 mb-1">
                                Account Code
                            </label>
                            <input
                                v-model="form.account_code"
                                type="text"
                                placeholder="Enter Account Code"
                                class="w-full rounded-md border border-indigo-200 bg-white px-3 py-2
                                text-sm text-gray-900 focus:border-indigo-500 focus:ring-1 focus:ring-indigo-500"
                            />
                        </div>

                        <!-- Account Name -->
                        <div class="md:col-span-3">
                            <label class="block text-xs font-semibold text-gray-700 mb-1">
                                Account Name
                            </label>
                            <input
                                v-model="form.account_name"
                                type="text"
                                placeholder="Enter Account Name"
                                class="w-full rounded-md border border-indigo-200 bg-white px-3 py-2
                                text-sm text-gray-900 focus:border-indigo-500 focus:ring-1 focus:ring-indigo-500"
                            />
                        </div>

                        <!-- Account Type -->
                        <div class="md:col-span-2">
                            <label class="block text-xs font-semibold text-gray-700 mb-1">
                                Account Type
                            </label>
                            <select
                                v-model="form.account_type"
                                class="w-full bg-color border border-indigo-200 placeholder-gray-400 text-gray-900 focus:border-indigo-500 focus:ring-indigo-500 rounded-md shadow-sm py-2 px-3"
                            >
                                <option value="">All Types</option>
                                <option value="Asset">Asset</option>
                                <option value="Liability">Liability</option>
                                <option value="Equity">Equity</option>
                                <option value="Income">Income</option>
                                <option value="Expense">Expense</option>
                            </select>
                        </div>

                        <!-- Category -->
                        <div class="md:col-span-2">
                            <label class="block text-xs font-semibold text-gray-700 mb-1">
                                Category
                            </label>
                            <select
                                v-model="form.account_category"
                                class="w-full bg-color border border-indigo-200 placeholder-gray-400 text-gray-900 focus:border-indigo-500 focus:ring-indigo-500 rounded-md shadow-sm py-2 px-3"
                            >
                                <option value="">All Categories</option>
                                <option value="Revenue">Revenue</option>
                                <option value="COGS">COGS</option>
                                <option value="Operating Expense">Operating Expense</option>
                                <option value="Other">Other</option>
                            </select>
                        </div>

                        <!-- Status -->
                        <div class="md:col-span-1">
                            <label class="block text-xs font-semibold text-gray-700 mb-1">
                                Status
                            </label>
                            <select
                                v-model="form.status"
                                class="w-full bg-color border border-indigo-200 placeholder-gray-400 text-gray-900 focus:border-indigo-500 focus:ring-indigo-500 rounded-md shadow-sm py-2 px-3"
                            >
                                <option value="">All</option>
                                <option :value="1">Active</option>
                                <option :value="0">Inactive</option>
                            </select>
                        </div>

                        <!-- Buttons -->
                        <div class="md:col-span-2 flex gap-2">
                            <button
                                type="submit"
                                class="flex items-center justify-center rounded-lg bg-blue-900 px-4 py-2 text-white hover:bg-blue-700"
                            >
                                <i class="bi bi-search mr-1"></i>
                                Search
                            </button>

                            <button
                                type="button"
                                @click="reset"
                                class="flex items-center justify-center rounded-lg bg-red-700 px-4 py-2 text-white hover:bg-red-500"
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
                    🏦 Chart of Account List
                </h2>
                <!-- Right Side Buttons -->
                <div class="ml-auto flex gap-2">
                    <button
                        @click="openCreateAccountModal"
                        class="px-4 py-2 rounded-md bg-red-700 text-white font-medium hover:bg-blue-900 transition"
                    >
                        + Add Chart of Accounts
                    </button>
                </div>
            </div>


            <div class="overflow-x-auto rounded-xl border border-gray-200 bg-white shadow-sm">
                <table class="min-w-full border-collapse text-left text-sm table-fixed">
                    <thead class="sticky top-0 bg-blue-900 text-gray-100 text-bold">
                        <tr>
                            <th class="px-4 py-2 border w-10">Sl</th>
                            <th class="px-4 py-2 border w-10">Code</th>
                            <th class="px-4 py-2 border w-30">Account Name</th>
                            <th class="px-4 py-2 border w-10">Type</th>
                            <th class="px-4 py-2 border w-15">Category</th>
                            <th class="px-4 py-2 border w-5">Level</th>
                            <th class="px-4 py-2 border w-10">Opening Balance</th>
                            <th class="px-4 py-2 border w-5">Status</th>
                            <th class="px-4 py-2 border w-5 text-center">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100">

                        <tr v-if="!props.accounts.data || props.accounts.data.length === 0">
                            <td colspan="7" class="text-center py-4 text-red-600 font-medium">
                                ⚠️ No data found
                            </td>
                        </tr>

                        <tr v-for="(account, index) in props.accounts.data"
                            :key="account.id"
                            class="hover:bg-gray-50"
                            v-else>

                            <td class="px-4 py-3 border text-gray-900">
                                {{ ((props.accounts.current_page || 1) - 1) * (props.accounts.per_page || 40) + index + 1 }}
                            </td>

                            <td class="px-4 py-3 border text-gray-900">
                                {{ account.account_code }}
                            </td>

                            <td class="px-4 py-3 border text-gray-900">
                                <span :style="{ paddingLeft: (account.level - 1) * 20 + 'px', display: 'inline-block' }"
                                :class="{ 'font-bold': account.level === 1 }">
                                    <!-- show vertical line for child levels -->
                                    <template v-if="account.level > 1">
                                    <span class="tree-line">│</span>
                                    </template>
                                    <!-- arrow pointing to the account name -->
                                    <span class="tree-arrow"
                                    :style="{ color: account.level === 1 ? '#272727' : '#555' }">➤</span>
                                    {{ account.account_name }}
                                </span>
                            </td>

                            <td class="px-4 py-3 border text-gray-900">
                                {{ account.account_type }}
                            </td>

                            <td class="px-4 py-3 border text-gray-900">
                                <span :class="accountCategoryColor(account.account_category)">
                                {{ account.account_category }}
                                </span>
                            </td>

                            <td class="px-4 py-3 border text-gray-900">
                                {{ account.level }}
                            </td>
                            <td class="px-4 py-3 border text-gray-900 text-end">
                                <span v-if="account.opening_balance && account.opening_balance != 0">
                                {{ Number(account.opening_balance) }}
                                </span>
                            </td>

                            <td class="px-4 py-2 border text-gray-900">
                                <label class="relative inline-flex items-center cursor-pointer">
                                    <input type="checkbox"
                                        class="sr-only peer"
                                        :checked="account.is_active == 1"
                                        @change="confirmToggle(account, $event)">
                                    <div
                                        class="w-11 h-6 bg-gray-200 peer-focus:outline-none peer-focus:ring-2 peer-focus:ring-gray-500 rounded-full peer peer-checked:bg-yellow-600
                                        after:content-[''] after:absolute after:top-[2px] after:left-[2px] after:bg-white after:border after:rounded-full after:h-5 after:w-5 after:transition-all peer-checked:after:translate-x-full">
                                    </div>
                                </label>
                            </td>

                            <td class="px-4 py-2 border">
                                <div class="flex items-center gap-2">
                                    <button
                                        @click="openEditAccountModal(account)"
                                        class="text-blue-600 hover:text-green-800 rounded-md border border-blue-200 px-3 py-1.5 text-xs font-medium hover:bg-blue-50">
                                        <Edit class="w-5 h-5" />
                                    </button>

                                    <button
                                        @click="confirmDelete(account.id)"
                                        class="text-red-600 hover:text-red-800 rounded-md border border-blue-200 px-3 py-1.5 text-xs font-medium hover:bg-blue-50">
                                        <Trash2 class="w-5 h-5" />
                                    </button>
                                </div>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>

            <div
                v-if="props.accounts.total > props.accounts.per_page"
                class="mt-4 flex justify-center space-x-1"
            >
                <template v-for="link in props.accounts.links" :key="link.label">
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
                        class="px-3 py-1 text-gray-400"
                        v-html="link.label"
                    />
                </template>
            </div>

        </div>

        <!-- Modal -->
        <BaseModal
                :show="showModal"
                :title="isEditMode ? 'Edit Chart of Accounts' : 'Add Chart of Accounts'"
                @close="showModal = false"
            >
            <ChartOfAccountCreateEditForm
                :account="selectedAccount"
                :parents="props.parents"
                :isEdit="isEditMode"
                @success="handleSuccess"
                @close="showModal = false"
            />
        </BaseModal>

    </AppLayout>
</template>

<style>
.tree-line {
    display: inline-block;
    width: 10px;  /* space for vertical line */
    text-align: center;
    color: #f91616;
}

.tree-arrow {
    margin-right: 4px;
    color: #d61515;  /* arrow color */
}
</style>
