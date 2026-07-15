<script setup lang="ts">
import AppLayout from '@/layouts/AppLayout.vue';
import { type BreadcrumbItem } from '@/types';
import Swal from 'sweetalert2'
import { Head, Link, router} from '@inertiajs/vue3';
import { Edit, Trash2 } from 'lucide-vue-next'
import BaseModal from '@/components/ui/BaseModal.vue'
import { ref } from 'vue';
import { toast } from 'vue3-toastify'
import CreateEditForm from '@/pages/Department/Partials/CreateEditForm.vue'


// const page = usePage()
// const auth_user = page.props.auth.user

const breadcrumbs: BreadcrumbItem[] = [
    {
        title: 'Department List',
        href: route('hr.department.index'),
    },
];

const props = defineProps<{
      departments: {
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
      parents: Array<{
        id: number;
        name: string;
    }>;
}>();

const parents = props.parents

const showModal = ref(false)
const isEditMode = ref(false)
const selectedDepartment = ref<any>(null)

/* Create */
function openCreateModal() {
    isEditMode.value = false
    selectedDepartment.value = null
    showModal.value = true
}

/* Edit */
function openEditModal(department: any) {
    isEditMode.value = true
    selectedDepartment.value = department
    showModal.value = true
}

function confirmDelete(id:any) {
  Swal.fire({
    title: 'Are you sure?',
    text: 'This department will be permanently deleted!',
    icon: 'warning',
    showCancelButton: true,
    confirmButtonColor: '#e3342f',
    cancelButtonColor: '#6c757d',
    confirmButtonText: 'Yes, delete it!'
  }).then((result) => {
    if (result.isConfirmed) {
      router.delete(route('hr.department.destroy', id), {
        onSuccess: () => {
          Swal.fire('Deleted!', 'Department deleted successfully.', 'success')
        },
        onError: () => {
          Swal.fire('Error!', 'Something went wrong.', 'error')
        }
      })
    }
  })
}

const confirmToggle = (dept, event) => {
    const newStatus = dept.is_active == 1 ? 0 : 1
    const statusText = newStatus == 1 ? 'activate' : 'deactivate'

    // Prevent immediate checkbox change
    event.target.checked = dept.is_active == 1

    Swal.fire({
        title: `Are you sure you want to ${statusText} this department?`,
        icon: 'warning',
        showCancelButton: true,
        confirmButtonText: 'Yes',
        cancelButtonText: 'No',
        reverseButtons: true
    }).then((result) => {
        if (result.isConfirmed) {
            router.post(
                route('hr.department.toggle-status', dept.id), {}, {
                preserveScroll: true,
                onSuccess: () => {
                    // Update status only after confirmation
                    dept.is_active = newStatus
                    Swal.fire('Updated!', 'Department status has been updated.', 'success')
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
            ? 'Department updated successfully'
            : 'Department created successfully',
        { position: 'top-right' }
    )
}
</script>

<template>
    <Head title="D List" />

    <AppLayout :breadcrumbs="breadcrumbs">
        <div class="flex h-full flex-1 flex-col gap-4 overflow-x-auto rounded-xl p-4">
            <div class="flex justify-end">
                <button
                    @click="openCreateModal"
                    class="px-4 py-2 rounded-md bg-red-700 text-white font-semibold hover:bg-blue-900"
                >
                   + Add Department
                </button>
            </div>

             <!-- Table -->
            <div class="overflow-x-auto rounded-xl border border-gray-200 bg-white shadow-sm">
                <table class="min-w-full border-collapse text-left text-sm">
                    <thead class="sticky top-0 bg-blue-900 text-gray-100 text-bold">
                        <tr>
                            <th class="px-4 py-2 border">
                                Sl
                            </th>
                            <th class="px-4 py-2 border">Name</th>
                            <th class="px-4 py-2 border">Code</th>
                            <th class="px-4 py-2 border">Parent</th>
                            <th class="px-4 py-2 border">Sub Dept</th>
                            <th class="px-4 py-2 border">Status</th>
                            <th class="px-4 py-2 border">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100">

                        <tr v-if="!props.departments.data || props.departments.data.length === 0">
                            <td colspan="7" class="text-center py-4 text-red-600 font-medium">
                               ⚠️ No data found
                            </td>
                        </tr>
                        <!-- Row -->
                        <tr v-for="(dept, index) in departments.data"
                            :key="dept.id" class="hover:bg-gray-50">
                            <td class="px-4 py-3 border text-gray-900">
                                {{ ((departments.current_page || 1) - 1) * (departments.per_page || 40) + index + 1 }}
                            </td>
                            <td class="px-4 py-3 border text-gray-900">
                                {{ dept.name }}
                            </td>
                            <td class="px-4 py-3 border text-gray-900">
                                <span class="bg-blue-50 text-blue-700 px-2 py-0.5 rounded text-xs font-mono">
                                    {{ dept.code }}
                                </span>
                            </td>
                            <td class="px-4 py-3 border text-gray-900">
                                {{ dept.parent?.name ?? '—' }}
                            </td>
                            <td class="px-4 py-3 border text-gray-900 text-center">
                                {{ dept.children_count }}
                            </td>
                            <td class="px-4 py-3 border">
                                <label class="relative inline-flex items-center cursor-pointer">
                                    <!-- Bind checkbox to temporary value so original status doesn't change until confirmed -->
                                    <input type="checkbox" class="sr-only peer" :checked="dept.is_active == 1" @change="confirmToggle(dept, $event)">
                                    <div
                                        class="w-11 h-6 bg-gray-200 peer-focus:outline-none peer-focus:ring-2 peer-focus:ring-gray-500 rounded-full peer peer-checked:bg-yellow-600
                                        after:content-[''] after:absolute after:top-[2px] after:left-[2px] after:bg-white after:border after:rounded-full after:h-5 after:w-5 after:transition-all peer-checked:after:translate-x-full"
                                    ></div>
                                </label>
                            </td>

                            <td class="px-4 py-3 border">
                                <div class="flex items-center gap-2">
                                    <button @click="openEditModal(dept)" class="text-blue-600 hover:text-green-800 rounded-md border border-blue-200 px-3 py-1.5 text-xs font-medium hover:bg-blue-50">
                                    <Edit class="w-5 h-5" />
                                    </button>
                                    <button  @click="confirmDelete(dept.id)" class="text-red-600 hover:text-red-800 rounded-md border border-blue-200 px-3 py-1.5 text-xs font-medium hover:bg-blue-50">
                                    <Trash2 class="w-5 h-5" />
                                    </button>
                                </div>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
            <div v-if="props.departments.total > props.departments.per_page" class="mt-4 flex justify-center space-x-1">
                <template v-for="link in props.departments.links" :key="link.label">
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
            :show="showModal"
            :title="isEditMode ? 'Edit Department' : 'Add Department'"
            @close="showModal = false"
        >

            <CreateEditForm
                :department="selectedDepartment"
                :parents="parents"
                :isEdit="isEditMode"
                @success="handleSuccess"
                @close="showModal = false"
            />

        </BaseModal>
    </AppLayout>
</template>
