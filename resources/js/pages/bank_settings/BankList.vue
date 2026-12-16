<script setup lang="ts">
import AppLayout from '@/layouts/AppLayout.vue';
import { bank } from '@/routes';
import { ref } from 'vue';
import { toast } from 'vue3-toastify'

// import axios from 'axios';
import { type BreadcrumbItem } from '@/types';
import Swal from 'sweetalert2'
import { Head, Link, router} from '@inertiajs/vue3';
import { Edit, Trash2 } from 'lucide-vue-next'

import TabMenu from '@/pages/bank_settings/Components/TabMenu.vue'
import BaseModal from '@/components/ui/BaseModal.vue'
import BankCreateEditForm from '@/pages/bank_settings/Partials/BankCreateEditForm.vue'
import MobileBankingCreateEditForm from '@/pages/bank_settings/Partials/MobileBankingCreateEditForm.vue'
//const page = usePage();
//const auth_user = page.props.auth.user

const breadcrumbs: BreadcrumbItem[] = [
    {
        title: 'Bank List',
        href: bank().url,
    },
];

const props = defineProps<{
    bankData: Array<any>;
    mobileBankData: Array<any>;

}>();

/* ---------------- Modal State ---------------- */

const showBankModal = ref(false)
const showMobileModal = ref(false)

const isEditMode = ref(false)
const selectedBank = ref<any>(null)

/* ---------------- Create ---------------- */

function openCreateBankModal() {
    isEditMode.value = false
    selectedBank.value = null
    showBankModal.value = true
}

function openEditBankModal(bank: any) {
    isEditMode.value = true
    selectedBank.value = bank
    showBankModal.value = true
}

function openCreateMobileModal() {
    isEditMode.value = false
    selectedBank.value = null
    showMobileModal.value = true
}

function openEditMobileModal(bank: any) {
    isEditMode.value = true
    selectedBank.value = bank
    showMobileModal.value = true
}

/* ---------------- Delete ---------------- */

function confirmDelete(id:any) {
  Swal.fire({
    title: 'Are you sure?',
    text: 'This bank will be permanently deleted!',
    icon: 'warning',
    showCancelButton: true,
    confirmButtonColor: '#e3342f',
    cancelButtonColor: '#6c757d',
    confirmButtonText: 'Yes, delete it!'
  }).then((result) => {
    if (result.isConfirmed) {
      router.delete(`bank/delete/${id}`, {
        onSuccess: () => {
          Swal.fire('Deleted!', 'The bank has been deleted.', 'success')
        },
        onError: () => {
          Swal.fire('Error!', 'Something went wrong.', 'error')
        }
      })
    }
  })
}

const confirmToggle = (bank, event) => {
    const newStatus = bank.status == 1 ? 0 : 1
    const statusText = newStatus == 1 ? 'activate' : 'deactivate'

    // Prevent immediate checkbox change
    event.target.checked = bank.status == 1

    Swal.fire({
        title: `Are you sure you want to ${statusText} this bank?`,
        icon: 'warning',
        showCancelButton: true,
        confirmButtonText: 'Yes',
        cancelButtonText: 'No',
        reverseButtons: true
    }).then((result) => {
        if (result.isConfirmed) {
            router.post(`/bank/toggle-status/${bank.id}`, {}, {
                preserveScroll: true,
                onSuccess: () => {
                    // Update status only after confirmation
                    bank.status = newStatus
                    Swal.fire('Updated!', 'Bank status has been updated.', 'success')
                }
            })
        }
        // else do nothing, toggle visually stays in original state
    })
}

function handleSuccess() {
    showBankModal.value = false
    toast.success(
        isEditMode.value
            ? 'Bank updated successfully'
            : 'Bank created successfully',
        { position: 'top-right' }
    )
}


function handleMobileBankSuccess() {
    showMobileModal.value = false
    toast.success(
        isEditMode.value
            ? 'Mobile Banking updated successfully'
            : 'Mobile Banking created successfully',
        { position: 'top-right' }
    )
}

</script>

<template>
    <Head title="Service List" />
    <AppLayout :breadcrumbs="breadcrumbs">
        <TabMenu  class="mt-2 ml-1"/>
        <div class="flex h-full flex-1 flex-col gap-4 overflow-x-auto rounded-xl p-4">
            <div class="flex w-full items-center mt-4 mb-3">

            <!-- Left Header -->
            <h2 class="text-xl font-bold text-gray-800 tracking-wide">
                🏦 Bank List
            </h2>

            <!-- Right Side Buttons -->
            <div class="ml-auto flex gap-2">
                <button
                    @click="openCreateMobileModal"
                    class="px-4 py-2 rounded-md bg-green-700 text-white font-medium hover:bg-blue-900 transition"
                >
                    + Add Mobile Banking
                </button>

                <button
                    @click="openCreateBankModal"
                    class="px-4 py-2 rounded-md bg-red-700 text-white font-medium hover:bg-blue-900 transition"
                >
                    + Add New Bank
                </button>
            </div>

            </div>


            <div class="overflow-x-auto rounded-xl border border-gray-200 bg-white shadow-sm">
                <table class="min-w-full border-collapse text-left text-sm table-fixed">
                    <thead class="sticky top-0 bg-blue-900 text-gray-100 text-bold">
                        <tr>
                        <th class="px-4 py-2 border w-10">
                            Sl
                        </th>
                        <th class="px-4 py-2 border w-35">Bank Name</th>
                        <th class="px-4 py-2 border w-35">Short Name</th>
                        <th class="px-4 py-2 border w-10">Bank Code</th>
                        <th class="px-4 py-2 border w-10">Currency Type</th>
                        <th class="px-4 py-2 border w-10">Status</th>
                        <th class="px-4 py-2 border w-5 text-center">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100">
                        <tr v-if="!props.bankData.data || props.bankData.data.length === 0">
                            <td colspan="7" class="text-center py-4 text-red-600 font-medium">
                               ⚠️ No data found
                            </td>
                        </tr>
                        <!-- Row -->
                        <tr v-for="(bank,index) in props.bankData.data" :key="bank.id" class="hover:bg-gray-50" v-else>
                            <td class="px-4 py-3 border text-gray-900">
                                {{ index + 1 }}
                            </td>
                            <td class="px-4 py-3 border">
                                <div class="font-medium text-gray-900">{{ bank.bank_name }}</div>
                            </td>
                            <td class="px-4 py-3 border">
                                <div class="font-medium text-gray-900">{{ bank.short_name }}</div>
                            </td>
                            <td class="px-4 py-3 border">
                                <div class="font-medium text-gray-900">{{ bank.bank_code }}</div>
                            </td>
                            <td class="px-4 py-3 border">
                                <div class="font-medium text-gray-900">{{ bank.currency_type || 'BDT' }}</div>
                            </td>
                            <td class="px-4 py-2 border text-gray-900">

                                <label class="relative inline-flex items-center cursor-pointer">
                                    <!-- Bind checkbox to temporary value so original status doesn't change until confirmed -->
                                    <input type="checkbox" class="sr-only peer" :checked="bank.status == 1" @change="confirmToggle(bank, $event)">
                                    <div
                                        class="w-11 h-6 bg-gray-200 peer-focus:outline-none peer-focus:ring-2 peer-focus:ring-gray-500 rounded-full peer peer-checked:bg-yellow-600
                                        after:content-[''] after:absolute after:top-[2px] after:left-[2px] after:bg-white after:border after:rounded-full after:h-5 after:w-5 after:transition-all peer-checked:after:translate-x-full"
                                    ></div>
                                </label>
                            </td>
                            <td class="px-4 py-2 border">
                                <div class="flex items-center gap-2">

                                    <button @click="openEditBankModal(bank)" class="text-blue-600 hover:text-green-800 rounded-md border border-blue-200 px-3 py-1.5 text-xs font-medium hover:bg-blue-50">
                                    <Edit class="w-5 h-5" />
                                    </button>

                                    <button  @click="confirmDelete(bank.id)" class="text-red-600 hover:text-red-800 rounded-md border border-blue-200 px-3 py-1.5 text-xs font-medium hover:bg-blue-50">
                                    <Trash2 class="w-5 h-5" />
                                    </button>
                                </div>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>

            <div
                v-if="props.bankData.total > props.bankData.per_page"
                class="mt-4 flex justify-center space-x-1"
            >
                <template v-for="link in props.bankData.links" :key="link.label">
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

            <div v-if="props.mobileBankData && props.mobileBankData.length > 0">
                <div class="flex items-center justify-between px-1 py-3 mt-5">
                    <h4 class="text-xl font-bold text-gray-800 tracking-wide">
                        📱 Mobile Banking List
                    </h4>
                    <span class="text-sm text-gray-500">
                        Total: {{ props.mobileBankData.length ?? 0 }}
                    </span>
                </div>
                <div class="overflow-x-auto rounded-xl border border-gray-200 bg-white shadow-sm mt-2">
                    <table class="min-w-full border-collapse text-left text-sm table-fixed">
                        <thead class="sticky top-0 bg-blue-900 text-gray-100 text-bold">
                            <tr>
                            <th class="px-4 py-2 border w-10">
                                Sl
                            </th>
                            <th class="px-4 py-2 border w-85">Mobile Banking Name</th>
                            <th class="px-4 py-2 border w-10">Status</th>
                            <th class="px-4 py-2 border w-5 text-center">Actions</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100">
                            <tr v-for="(mbank,index) in props.mobileBankData" :key="mbank.id" class="hover:bg-gray-50">
                                <td class="px-4 py-3 border text-gray-900">
                                {{ ((props.bankData.current_page || 1) - 1) * (props.bankData.per_page || 40) + index + 1 }}
                                </td>
                                <td class="px-4 py-3 border">
                                    <div class="font-medium text-gray-900">{{ mbank.bank_name }}</div>
                                </td>
                                <td class="px-4 py-2 border text-gray-900">

                                    <label class="relative inline-flex items-center cursor-pointer">
                                        <!-- Bind checkbox to temporary value so original status doesn't change until confirmed -->
                                        <input type="checkbox" class="sr-only peer" :checked="mbank.status == 1" @change="confirmToggle(mbank, $event)">
                                        <div
                                            class="w-11 h-6 bg-gray-200 peer-focus:outline-none peer-focus:ring-2 peer-focus:ring-gray-500 rounded-full peer peer-checked:bg-yellow-600
                                            after:content-[''] after:absolute after:top-[2px] after:left-[2px] after:bg-white after:border after:rounded-full after:h-5 after:w-5 after:transition-all peer-checked:after:translate-x-full"
                                        ></div>
                                    </label>
                                </td>
                                <td class="px-4 py-2 border">
                                    <div class="flex items-center gap-2">

                                        <button @click="openEditMobileModal(mbank)" class="text-blue-600 hover:text-green-800 rounded-md border border-blue-200 px-3 py-1.5 text-xs font-medium hover:bg-blue-50">
                                        <Edit class="w-5 h-5" />
                                        </button>

                                        <button  @click="confirmDelete(mbank.id)" class="text-red-600 hover:text-red-800 rounded-md border border-blue-200 px-3 py-1.5 text-xs font-medium hover:bg-blue-50">
                                        <Trash2 class="w-5 h-5" />
                                        </button>
                                    </div>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>

        </div>

        <!-- Modal -->
        <BaseModal
                :show="showBankModal"
                :title="isEditMode ? 'Edit Bank' : 'Add Bank'"
                @close="showBankModal = false"
            >
            <BankCreateEditForm
                :bank="selectedBank"
                :isEdit="isEditMode"
                @success="handleSuccess"
                @close="showBankModal = false"
            />
        </BaseModal>

        <BaseModal
            :show="showMobileModal"
            :title="isEditMode ? 'Edit Mobile Banking' : 'Add Mobile Banking'"
            @close="showMobileModal = false"
        >
            <MobileBankingCreateEditForm
                :bank="selectedBank"
                :isEdit="isEditMode"
                @success="handleMobileBankSuccess"
                @close="showMobileModal = false"
            />
        </BaseModal>



    </AppLayout>
</template>
