<script setup lang="ts">
import AppLayout from '@/layouts/AppLayout.vue';
import { ref } from 'vue';
import { toast } from 'vue3-toastify'

// import axios from 'axios';
import { type BreadcrumbItem } from '@/types';
import Swal from 'sweetalert2'
import { Head, Link, router} from '@inertiajs/vue3';
import { Edit, Trash2 } from 'lucide-vue-next'

import BaseModal from '@/components/ui/BaseModal.vue'
import ChartOfAccountCreateEditForm from '@/pages/accounts/coa/Partials/ChartOfAccountCreateEditForm.vue'


const breadcrumbs: BreadcrumbItem[] = [
    {
        title: 'Chart of Account List',
        href: '/chart-of-accounts',
    },
];

const props = defineProps<{
    accounts: {
        type: Array<any>,
        default: () => []
    }
    parents: Array<any>;

}>();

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

                        <tr v-for="(account,index) in props.accounts.data"
                            :key="account.id"
                            class="hover:bg-gray-50"
                            v-else>

                            <td class="px-4 py-3 border text-gray-900">
                                {{ index + 1 }}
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
                        v-html="link.label"
                        preserve-state
                    />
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
