<script setup lang="ts">
import { ref } from 'vue'
import { Head, router } from '@inertiajs/vue3'
import Swal from 'sweetalert2'
import AppLayout from '@/layouts/AppLayout.vue'
import { type BreadcrumbItem } from '@/types'
import BaseModal from '@/components/ui/BaseModal.vue'
import { toast } from 'vue3-toastify'
import CreateEditForm from '@/pages/PfPolicy/Partials/CreateEditForm.vue'
import { Edit, Trash2 } from 'lucide-vue-next'

const breadcrumbs: BreadcrumbItem[] = [
    { title: 'PF Policies', href: route('pf-policies.index') },
]

const props = defineProps<{
    policies: {
        data: Array<any>;
        current_page: number;
        per_page: number;
        total: number;
        links: Array<{
            url: string | null;
            label: string;
            active: boolean;
        }>;
   };

}>();

// ─── Add Form ────────────────────────────────────────────────────
const showModal = ref(false)
const isEditMode = ref(false)
const selectedModal = ref<any>(null)

    /* Create */
function openCreateModal() {
    isEditMode.value = false
    selectedModal.value = null
    showModal.value = true
}

/* Edit */
function openEditModal(pf: any) {
    isEditMode.value = true
    selectedModal.value = pf
    showModal.value = true
}

function confirmDelete(id:any) {
  Swal.fire({
    title: 'Are you sure?',
    text: 'This PF Policy will be permanently deleted!',
    icon: 'warning',
    showCancelButton: true,
    confirmButtonColor: '#e3342f',
    cancelButtonColor: '#6c757d',
    confirmButtonText: 'Yes, delete it!'
  }).then((result) => {
    if (result.isConfirmed) {
      router.delete(route('pf-policies.destroy', id), {
        onSuccess: () => {
          Swal.fire('Deleted!', 'PF Policye deleted successfully.', 'success')
        },
        onError: () => {
          Swal.fire('Error!', 'Something went wrong.', 'error')
        }
      })
    }
  })
}

const confirmToggle = (pf, event) => {
    const newStatus = pf.is_active == 1 ? 0 : 1
    const statusText = newStatus == 1 ? 'activate' : 'deactivate'

    // Prevent immediate checkbox change
    event.target.checked = pf.is_active == 1

    Swal.fire({
        title: `Are you sure you want to ${statusText} this pf policy?`,
        icon: 'warning',
        showCancelButton: true,
        confirmButtonText: 'Yes',
        cancelButtonText: 'No',
        reverseButtons: true
    }).then((result) => {
        if (result.isConfirmed) {
            router.post(
                route('pf-policies.toggle-status', pf.id), {}, {
                preserveScroll: true,
                onSuccess: () => {
                    // Update status only after confirmation
                    pf.is_active = newStatus
                    Swal.fire('Updated!', 'PF Policy status has been updated.', 'success')
                }
            })
        }
        // else do nothing, toggle visually stays in original state
    })
}

function formatAmount(val) {
    return Number(val || 0).toLocaleString('en-BD', { minimumFractionDigits: 2 })
}

function handleSuccess() {
    showModal.value = false
    toast.success(
        isEditMode.value
            ? 'PF Policy updated successfully'
            : 'PF Policy created successfully',
        { position: 'top-right' }
    )
}
</script>

<template>
    <Head title="PF Policies"/>
    <AppLayout :breadcrumbs="breadcrumbs">
        <div class="flex h-full flex-1 flex-col gap-4 overflow-x-auto rounded-xl p-4">

            <!-- Header -->
            <div class="flex items-center justify-between">
                <div>
                    <h1 class="text-2xl font-bold text-gray-800">Provident Fund Policies</h1>
                    <p class="text-sm text-gray-500">Salary range অনুযায়ী PF deduction rules</p>
                </div>
                <button @click="openCreateModal"
                        class="px-4 py-2 bg-blue-900 text-white text-sm rounded-lg hover:bg-blue-800">
                    + Add Policy
                </button>
            </div> 

            <!-- Table -->
            <div class="overflow-x-auto rounded-xl border border-gray-200 bg-white shadow-sm">
                <table class="min-w-full border-collapse text-left text-sm">
                    <thead class="sticky top-0 bg-blue-900 text-gray-100 text-bold">
                        <tr>
                            <th class="px-4 py-3 text-left">Label</th>
                            <th class="px-4 py-3 text-right">Min Salary</th>
                            <th class="px-4 py-3 text-right">Max Salary</th>
                            <th class="px-4 py-3 text-right">Employee Cut</th>
                            <th class="px-4 py-3 text-right">Employer Match</th>
                            <th class="px-4 py-3 text-center">Status</th>
                            <th class="px-4 py-3 text-center">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr v-for="policy in policies" :key="policy.id"
                            class="hover:bg-gray-50">
                            <td class="px-4 py-3 border font-medium text-gray-800">{{ policy.label }}</td>
                            <td class="px-4 py-3 border text-right text-gray-600">
                                ৳ {{ formatAmount(policy.min_salary) }}
                            </td>
                            <td class="px-4 py-3 border text-right text-gray-600">
                                {{ policy.max_salary ? '৳ ' + formatAmount(policy.max_salary) : '∞ Unlimited' }}
                            </td>
                            <td class="px-4 py-3 border text-right font-semibold text-red-600">
                                ৳ {{ formatAmount(policy.employee_contribution) }}
                            </td>
                            <td class="px-4 py-3 border text-right font-semibold text-blue-600">
                                ৳ {{ formatAmount(policy.employer_contribution) }}
                            </td>
                            <td class="px-4 py-3 border text-center">
                                <label class="relative inline-flex items-center cursor-pointer">
                                    <input
                                        type="checkbox"
                                        class="sr-only peer"
                                        :checked="policy.is_active == 1"
                                        @change="confirmToggle(policy, $event)"
                                    >

                                    <div
                                        class="w-11 h-6 bg-gray-200 peer-focus:outline-none peer-focus:ring-2 peer-focus:ring-gray-500 rounded-full peer peer-checked:bg-yellow-600
                                        after:content-[''] after:absolute after:top-[2px] after:left-[2px] after:bg-white after:border after:rounded-full after:h-5 after:w-5 after:transition-all peer-checked:after:translate-x-full">
                                    </div>
                                </label>
                            </td>
                            <td class="px-4 border py-3 text-center">
                                <div class="flex items-center gap-2">
                                    <button
                                        @click="openEditModal(policy)"
                                        class="text-blue-600 hover:text-green-800 rounded-md border border-blue-200 px-3 py-1.5 text-xs font-medium hover:bg-blue-50"
                                    >
                                        <Edit class="w-5 h-5" />
                                    </button>

                                    <button
                                        @click="confirmDelete(policy.id)"
                                        class="text-red-600 hover:text-red-800 rounded-md border border-blue-200 px-3 py-1.5 text-xs font-medium hover:bg-blue-50"
                                    >
                                        <Trash2 class="w-5 h-5" />
                                    </button>
                                </div>
                            </td>
                        </tr>
                        <tr v-if="policies.length === 0">
                            <td colspan="7" class="px-4 py-8 text-center text-gray-400">
                                No PF policies yet. Click "+ Add Policy" to create one.
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>

        <!-- Modal -->
        <BaseModal
            :show="showModal"
            :title="isEditMode ? 'Edit PF Policy' : 'Add PF Policy'"
            @close="showModal = false"
        >

            <CreateEditForm
                :pfPolicy="selectedModal"
                :isEdit="isEditMode"
                @success="handleSuccess"
                @close="showModal = false"
            />

        </BaseModal>
    </AppLayout>
</template>
