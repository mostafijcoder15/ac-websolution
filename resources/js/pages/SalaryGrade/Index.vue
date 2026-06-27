<script setup lang="ts">
import AppLayout from '@/layouts/AppLayout.vue';
import { type BreadcrumbItem } from '@/types';
import Swal from 'sweetalert2'
import { Head, Link, router, usePage} from '@inertiajs/vue3';
import { Edit, Trash2 } from 'lucide-vue-next'
import BaseModal from '@/components/ui/BaseModal.vue'
import { ref } from 'vue';
import { toast } from 'vue3-toastify'
import CreateEditForm from '@/pages/SalaryGrade/Partials/CreateEditForm.vue'


const page = usePage()
const auth_user = page.props.auth.user

const breadcrumbs: BreadcrumbItem[] = [
    {
        title: 'Salary Grade List',
        href: route('hr.salary-grade.index'),
    },
];

const props = defineProps<{
      salaryGrades: {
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



const showModal = ref(false)
const isEditMode = ref(false)
const selectedSalaryGrade = ref<any>(null)

/* Create */
function openCreateModal() {
    isEditMode.value = false
    selectedSalaryGrade.value = null
    showModal.value = true
}

/* Edit */
function openEditModal(sgrade: any) {
    isEditMode.value = true
    selectedSalaryGrade.value = sgrade
    showModal.value = true
}

function confirmDelete(id:any) {
  Swal.fire({
    title: 'Are you sure?',
    text: 'This Salary Grade will be permanently deleted!',
    icon: 'warning',
    showCancelButton: true,
    confirmButtonColor: '#e3342f',
    cancelButtonColor: '#6c757d',
    confirmButtonText: 'Yes, delete it!'
  }).then((result) => {
    if (result.isConfirmed) {
      router.delete(route('hr.salary-grade.destroy', id), {
        onSuccess: () => {
          Swal.fire('Deleted!', 'Salary Grade deleted successfully.', 'success')
        },
        onError: () => {
          Swal.fire('Error!', 'Something went wrong.', 'error')
        }
      })
    }
  })
}

const confirmToggle = (grade, event) => {
    const newStatus = grade.is_active == 1 ? 0 : 1
    const statusText = newStatus == 1 ? 'activate' : 'deactivate'

    // Prevent immediate checkbox change
    event.target.checked = grade.is_active == 1

    Swal.fire({
        title: `Are you sure you want to ${statusText} this salary grade?`,
        icon: 'warning',
        showCancelButton: true,
        confirmButtonText: 'Yes',
        cancelButtonText: 'No',
        reverseButtons: true
    }).then((result) => {
        if (result.isConfirmed) {
            router.post(
                route('hr.salary-grade.toggle-status', grade.id), {}, {
                preserveScroll: true,
                onSuccess: () => {
                    // Update status only after confirmation
                    grade.is_active = newStatus
                    Swal.fire('Updated!', 'Salary Grade status has been updated.', 'success')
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
            ? 'Salary Grade updated successfully'
            : 'Salary Grade created successfully',
        { position: 'top-right' }
    )
}
</script>

<template>
    <Head title="Salary Grade List" />

    <AppLayout :breadcrumbs="breadcrumbs">
        <div class="flex h-full flex-1 flex-col gap-4 overflow-x-auto rounded-xl p-4">
            <div class="flex justify-end">
                <button
                    @click="openCreateModal"
                    class="px-4 py-2 rounded-md bg-red-700 text-white font-semibold hover:bg-blue-900"
                >
                   + Add Salary Grade
                </button>
            </div>

             <!-- Table -->
            <div class="overflow-x-auto rounded-xl border border-gray-200 bg-white shadow-sm">
                <table class="min-w-full border-collapse text-left text-sm">
                    <thead class="sticky top-0 bg-blue-900 text-gray-100 text-bold">
                        <tr>
                            <th class="px-4 py-2 border">Sl</th>
                            <th class="px-4 py-2 border">Name</th>
                            <th class="px-4 py-2 border">Code</th>
                            <th class="px-4 py-2 border">Basic Salary</th>
                            <th class="px-4 py-2 border">HRA %</th>
                            <th class="px-4 py-2 border">Medical</th>
                            <th class="px-4 py-2 border">Transport</th>
                            <th class="px-4 py-2 border">Mobile</th>
                            <th class="px-4 py-2 border">Status</th>
                            <th class="px-4 py-2 border">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100">

                        <tr v-if="!props.salaryGrades.data || props.salaryGrades.data.length === 0">
                            <td colspan="10" class="text-center py-4 text-red-600 font-medium">
                                ⚠️ No data found
                            </td>
                        </tr>
                        <!-- Row -->
                        <tr
                            v-for="(grade, index) in salaryGrades.data"
                            :key="grade.id"
                            class="hover:bg-gray-50"
                        >
                            <td class="px-4 py-3 border text-gray-900">
                                {{ (salaryGrades.current_page - 1) * salaryGrades.per_page + index + 1 }}
                            </td>

                            <td class="px-4 py-3 border text-gray-900">
                                {{ grade.name }}
                            </td>

                            <td class="px-4 py-3 border text-gray-900">
                                <span class="bg-blue-50 text-blue-700 px-2 py-0.5 rounded text-xs font-mono">
                                    {{ grade.code }}
                                </span>
                            </td>

                            <td class="px-4 py-3 border text-gray-900">
                                ৳ {{ Number(grade.min_basic).toLocaleString() }}
                                -
                                ৳ {{ Number(grade.max_basic).toLocaleString() }}
                            </td>

                            <td class="px-4 py-3 border text-center text-gray-900">
                                {{ grade.hra_percent }}%
                            </td>

                            <td class="px-4 py-3 border text-gray-900 text-right">
                                ৳ {{ Number(grade.medical_allowance).toLocaleString() }}
                            </td>

                            <td class="px-4 py-3 border text-gray-900 text-right">
                                ৳ {{ Number(grade.transport_allowance).toLocaleString() }}
                            </td>

                            <td class="px-4 py-3 border text-gray-900 text-right">
                                ৳ {{ Number(grade.mobile_allowance).toLocaleString() }}
                            </td>

                            <td class="px-4 py-3 border text-gray-900">
                                <label class="relative inline-flex items-center cursor-pointer">
                                    <input
                                        type="checkbox"
                                        class="sr-only peer"
                                        :checked="grade.is_active == 1"
                                        @change="confirmToggle(grade, $event)"
                                    >

                                    <div
                                        class="w-11 h-6 bg-gray-200 peer-focus:outline-none peer-focus:ring-2 peer-focus:ring-gray-500 rounded-full peer peer-checked:bg-yellow-600
                                        after:content-[''] after:absolute after:top-[2px] after:left-[2px] after:bg-white after:border after:rounded-full after:h-5 after:w-5 after:transition-all peer-checked:after:translate-x-full">
                                    </div>
                                </label>
                            </td>

                            <td class="px-4 py-3 border">
                                <div class="flex items-center gap-2">
                                    <button
                                        @click="openEditModal(grade)"
                                        class="text-blue-600 hover:text-green-800 rounded-md border border-blue-200 px-3 py-1.5 text-xs font-medium hover:bg-blue-50"
                                    >
                                        <Edit class="w-5 h-5" />
                                    </button>

                                    <button
                                        @click="confirmDelete(grade.id)"
                                        class="text-red-600 hover:text-red-800 rounded-md border border-blue-200 px-3 py-1.5 text-xs font-medium hover:bg-blue-50"
                                    >
                                        <Trash2 class="w-5 h-5" />
                                    </button>
                                </div>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>

            <div
                v-if="props.salaryGrades.total > props.salaryGrades.per_page"
                class="mt-4 flex justify-center space-x-1"
            >
                <template v-for="link in props.salaryGrades.links" :key="link.label">
                    <Link
                        v-if="link.url"
                        :href="link.url"
                        class="px-3 py-1 rounded border"
                        :class="{ 'bg-green-600 text-white': link.active }"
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
            :title="isEditMode ? 'Edit Salary Grade' : 'Add Salary Grade'"
            @close="showModal = false"
        >

            <CreateEditForm
                :salaryGrade="selectedSalaryGrade"
                :isEdit="isEditMode"
                @success="handleSuccess"
                @close="showModal = false"
            />

        </BaseModal>
    </AppLayout>
</template>
