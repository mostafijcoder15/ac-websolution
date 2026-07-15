<script setup lang="ts">
import AppLayout from '@/layouts/AppLayout.vue';
import { branch } from '@/routes';
import { ref } from 'vue';
import { toast } from 'vue3-toastify'

// import axios from 'axios';
import { type BreadcrumbItem } from '@/types';
import Swal from 'sweetalert2'
import { Head, Link, router} from '@inertiajs/vue3';
import { Edit, Trash2 } from 'lucide-vue-next'
// import { route } from 'ziggy-js';

import BaseModal from '@/components/ui/BaseModal.vue'
import BranchCreateEditForm from '@/pages/bank_settings/Partials/BranchCreateEditForm.vue'
import MobileAccountCreateEditForm from '@/pages/bank_settings/Partials/MobileAccountCreateEditForm.vue'
import TabMenu from '@/pages/bank_settings/Components/TabMenu.vue'


//const page = usePage();
//const auth_user = page.props.auth.user


const breadcrumbs: BreadcrumbItem[] = [
    {
        title: 'Bank Branch List',
        href: branch().url,
    },
];

const props = defineProps<{
    branchData: Array<any>;
    mobileData: Array<any>;
    banks: Array<{
        id: number;
        bank_name: string;
    }>;
    mobileBanking: Array<{
        id: number;
        bank_name: string;
    }>;
}>();

const banks = props.banks
const mobileBanking = props.mobileBanking

/* ---------------- Modal State ---------------- */
// const showBranchModal = ref(false)
// const isEditMode = ref(false)
// const selectedBranch = ref<any>(null)

// /* ---------------- Create ---------------- */
// function openCreateModal() {
//     isEditMode.value = false
//     selectedBranch.value = null
//     showBranchModal.value = true
// }

// /* ---------------- Edit ---------------- */
// function openEditModal(branch: any) {
//     isEditMode.value = true
//     selectedBranch.value = branch
//     showBranchModal.value = true
// }

const showBranchModal = ref(false)
const showMobileModal = ref(false)

const isEditMode = ref(false)
const selectedBranch = ref<any>(null)

/* ---------------- Create ---------------- */

function openCreateBranchModal() {
    isEditMode.value = false
    selectedBranch.value = null
    showBranchModal.value = true
}

function openEditBranchModal(branch: any) {
    isEditMode.value = true
    selectedBranch.value = branch
    showBranchModal.value = true
}

function openCreateMobileModal() {
    isEditMode.value = false
    selectedBranch.value = null
    showMobileModal.value = true
}

function openEditMobileModal(branch: any) {
    isEditMode.value = true
    selectedBranch.value = branch
    showMobileModal.value = true
}

/* ---------------- Delete ---------------- */

function confirmDelete(id:any) {
  Swal.fire({
    title: 'Are you sure?',
    text: 'This branch will be permanently deleted!',
    icon: 'warning',
    showCancelButton: true,
    confirmButtonColor: '#e3342f',
    cancelButtonColor: '#6c757d',
    confirmButtonText: 'Yes, delete it!'
  }).then((result) => {
    if (result.isConfirmed) {
      router.delete(`bank-branch/delete/${id}`, {
        onSuccess: () => {
          Swal.fire('Deleted!', 'The branch has been deleted.', 'success')
        },
        onError: () => {
          Swal.fire('Error!', 'Something went wrong.', 'error')
        }
      })
    }
  })
}

const confirmToggle = (branch, event) => {
    const newStatus = branch.status == 1 ? 0 : 1
    const statusText = newStatus == 1 ? 'activate' : 'deactivate'

    // Prevent immediate checkbox change
    event.target.checked = branch.status == 1

    Swal.fire({
        title: `Are you sure you want to ${statusText} this branch?`,
        icon: 'warning',
        showCancelButton: true,
        confirmButtonText: 'Yes',
        cancelButtonText: 'No',
        reverseButtons: true
    }).then((result) => {
        if (result.isConfirmed) {
            router.post(`/bank-branch/toggle-status/${branch.id}`, {}, {
                preserveScroll: true,
                onSuccess: () => {
                    // Update status only after confirmation
                    branch.status = newStatus
                    Swal.fire('Updated!', 'Branch status has been updated.', 'success')
                }
            })
        }
        // else do nothing, toggle visually stays in original state
    })
}

function handleSuccess() {
    showBranchModal.value = false

    toast.success(
        isEditMode.value
            ? 'Branch updated successfully'
            : 'Branch created successfully',
        { position: 'top-right' }
    )
}

function handleMobileAccountSuccess() {
    showMobileModal.value = false

    toast.success(
        isEditMode.value
            ? 'Mobile account updated successfully'
            : 'Mobile account created successfully',
        { position: 'top-right' }
    )
}

</script>

<template>
    <Head title="Branch List" />
    <AppLayout :breadcrumbs="breadcrumbs">
        <TabMenu  class="mt-2 ml-1"/>
        <div class="flex h-full flex-1 flex-col gap-4 overflow-x-auto rounded-xl p-4">
            <div class="flex w-full items-center mt-4 mb-3">
                <!-- Left Header -->
                <h2 class="text-xl font-bold text-gray-800 tracking-wide">
                    🏦 Bank Branch List
                </h2>
                <!-- Right Side Buttons -->
                <div class="ml-auto flex gap-2">
                    <button
                        @click="openCreateMobileModal"
                        class="px-4 py-2 rounded-md bg-green-700 text-white font-medium hover:bg-blue-900 transition"
                    >
                        + Add Mobile Account
                    </button>

                    <button
                        @click="openCreateBranchModal"
                        class="px-4 py-2 rounded-md bg-red-700 text-white font-medium hover:bg-blue-900 transition"
                    >
                        + Add New Branch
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
                        <th class="px-4 py-2 border w-35">Bank Name</th>
                        <th class="px-4 py-2 border w-20">Branch Name</th>
                        <th class="px-4 py-2 border w-15">Contact Details</th>
                        <th class="px-4 py-2 border w-15">Address</th>
                        <th class="px-4 py-2 border w-5">Status</th>
                        <th class="px-4 py-2 border w-5 text-center">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100">
                        <tr v-if="!props.branchData.data || props.branchData.data.length === 0">
                            <td colspan="7" class="text-center py-4 text-red-600 font-medium">
                               ⚠️ No data found
                            </td>
                        </tr>
                        <!-- Row -->
                        <tr v-for="(branch,index) in props.branchData.data" :key="branch.id" class="hover:bg-gray-50" v-else>
                            <td class="px-4 py-3 border text-gray-900">
                                {{ index + 1 }}
                            </td>
                            <td class="px-4 py-3 border">
                                <div class="font-medium text-gray-900">{{ branch.bank?.bank_name }}</div>
                                <div class="font-bold text-red-700">{{ branch.account_holder_type }} - {{ branch.account_type }} -{{ branch.bank_account_no }}</div>
                            </td>
                            <td class="px-4 py-3 border">
                                <div class="font-medium text-gray-900">{{ branch.name }}</div>
                                <div class="inline-flex items-center rounded-full border px-2.5 py-1 text-xs font-medium text-gray-900 border-purple-200 bg-purple-50 text-purple-70">{{ branch.branch_code }}</div>
                            </td>
                            <td class="px-4 py-3 border">
                                <div class="font-medium text-gray-900">{{ branch.email }}</div>
                                <div class="font-medium text-gray-900">{{ branch.phone }}</div>
                            </td>

                            <td class="px-4 py-3 border">
                                <div class="font-medium text-gray-900">{{ branch.address }}</div>

                            </td>

                            <td class="px-4 py-3 border">
                                <label class="relative inline-flex items-center cursor-pointer">
                                    <!-- Bind checkbox to temporary value so original status doesn't change until confirmed -->
                                    <input type="checkbox" class="sr-only peer" :checked="branch.status == 1" @change="confirmToggle(branch, $event)">
                                    <div
                                        class="w-11 h-6 bg-gray-200 peer-focus:outline-none peer-focus:ring-2 peer-focus:ring-gray-500 rounded-full peer peer-checked:bg-yellow-600
                                        after:content-[''] after:absolute after:top-[2px] after:left-[2px] after:bg-white after:border after:rounded-full after:h-5 after:w-5 after:transition-all peer-checked:after:translate-x-full"
                                    ></div>
                                </label>
                            </td>

                            <td class="px-4 py-2 border">
                                <div class="flex items-center gap-2">

                                    <button @click="openEditBranchModal(branch)" class="text-blue-600 hover:text-green-800 rounded-md border border-blue-200 px-3 py-1.5 text-xs font-medium hover:bg-blue-50">
                                    <Edit class="w-5 h-5" />
                                    </button>

                                    <button  @click="confirmDelete(branch.id)" class="text-red-600 hover:text-red-800 rounded-md border border-blue-200 px-3 py-1.5 text-xs font-medium hover:bg-blue-50">
                                    <Trash2 class="w-5 h-5" />
                                    </button>
                                </div>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>

            <div v-if="props.branchData.total > props.branchData.per_page" class="mt-4 flex justify-center space-x-1">
                <template v-for="link in props.branchData.links" :key="link.label">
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
            <!--Mobile Account-->
            <div v-if="props.mobileData && props.mobileData.length > 0">
                    <div class="flex items-center justify-between px-1 py-3 mt-5">
                        <h4 class="text-xl font-bold text-gray-800 tracking-wide">
                            📱 Mobile Banking List
                        </h4>
                        <span class="text-sm text-gray-500">
                            Total: {{ props.mobileData.length ?? 0 }}
                        </span>
                    </div>

                <div class="overflow-x-auto rounded-xl border border-gray-200 bg-white shadow-sm">
                    <table class="min-w-full border-collapse text-left text-sm table-fixed">
                        <thead class="sticky top-0 bg-blue-900 text-gray-100 text-bold">
                            <tr>
                            <th class="px-4 py-2 border w-5">
                                Sl
                            </th>
                            <th class="px-4 py-2 border w-35">Mobile Banking Name</th>
                            <th class="px-4 py-2 border w-20">Mobile Account No</th>
                        <th class="px-4 py-2 border w-5">Status</th>
                            <th class="px-4 py-2 border w-5 text-center">Actions</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100">
                            <!-- Row -->
                            <tr v-for="(mobile,index) in props.mobileData" :key="mobile.id" class="hover:bg-gray-50">
                                <td class="px-4 py-3 border text-gray-900">
                                {{ ((props.branchData.current_page || 1) - 1) * (props.branchData.per_page || 40) + index + 1 }}
                                </td>
                                <td class="px-4 py-3 border">
                                    <div class="font-medium text-gray-900">{{ mobile.bank?.bank_name }}</div>
                                    <div class="font-bold text-red-700"> {{ mobile.account_type == 'MA' ? 'Merchant' : 'Personal' }}</div>
                                </td>
                                <td class="px-4 py-3 border">
                                    <div class="font-medium text-gray-900">{{ mobile.bank_account_no }}</div>
                                </td>

                                <td class="px-4 py-3 border">
                                    <label class="relative inline-flex items-center cursor-pointer">
                                        <!-- Bind checkbox to temporary value so original status doesn't change until confirmed -->
                                        <input type="checkbox" class="sr-only peer" :checked="mobile.status == 1" @change="confirmToggle(mobile, $event)">
                                        <div
                                            class="w-11 h-6 bg-gray-200 peer-focus:outline-none peer-focus:ring-2 peer-focus:ring-gray-500 rounded-full peer peer-checked:bg-yellow-600
                                            after:content-[''] after:absolute after:top-[2px] after:left-[2px] after:bg-white after:border after:rounded-full after:h-5 after:w-5 after:transition-all peer-checked:after:translate-x-full"
                                        ></div>
                                    </label>
                                </td>

                                <td class="px-4 py-2 border">
                                    <div class="flex items-center gap-2">

                                        <button @click="openEditMobileModal(mobile)" class="text-blue-600 hover:text-green-800 rounded-md border border-blue-200 px-3 py-1.5 text-xs font-medium hover:bg-blue-50">
                                        <Edit class="w-5 h-5" />
                                        </button>

                                        <button  @click="confirmDelete(mobile.id)" class="text-red-600 hover:text-red-800 rounded-md border border-blue-200 px-3 py-1.5 text-xs font-medium hover:bg-blue-50">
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
        <!-- ✅ MODAL -->
        <!-- Modal -->
        <BaseModal
            :show="showBranchModal"
            :title="isEditMode ? 'Edit Branch' : 'Add Branch'"
            @close="showBranchModal = false"
        >

            <BranchCreateEditForm
                :branch="selectedBranch"
                :isEdit="isEditMode"
                :banks="banks"
                @success="handleSuccess"
                @close="showBranchModal = false"
            />

        </BaseModal>

        <BaseModal
            :show="showMobileModal"
            :title="isEditMode ? 'Edit Mobile Banking Account' : 'Add Mobile Banking Account'"
            @close="showMobileModal = false"
        >

            <MobileAccountCreateEditForm
                :branch="selectedBranch"
                :isEdit="isEditMode"
                :mobileBanking="mobileBanking"
                @success="handleMobileAccountSuccess"
                @close="showMobileModal = false"
            />

        </BaseModal>
    </AppLayout>
</template>
