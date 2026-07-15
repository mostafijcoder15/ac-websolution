<script setup lang="ts">
import AppLayout from '@/layouts/AppLayout.vue';
import { service_category } from '@/routes';
import { ref } from 'vue';
import { toast } from 'vue3-toastify'

// import axios from 'axios';
import { type BreadcrumbItem } from '@/types';
import Swal from 'sweetalert2'
import { Head, Link, router} from '@inertiajs/vue3';
import { Edit, Trash2 } from 'lucide-vue-next'
// import { route } from 'ziggy-js';

import BaseModal from '@/components/ui/BaseModal.vue'
import ServiceForm from '@/pages/services/Partials/ServiceCategoryForm.vue'
import TabMenu from '@/pages/services/Components/TabMenu.vue'


//const page = usePage();
//const auth_user = page.props.auth.user


const breadcrumbs: BreadcrumbItem[] = [
    {
        title: 'Category List',
        href: service_category().url,
    },
];

const props = defineProps<{
    serviceCategoryData: Array<any>;
}>();

/* ---------------- Modal State ---------------- */
const showModal = ref(false)
const isEditMode = ref(false)
const selectedService = ref<any>(null)

/* ---------------- Create ---------------- */
function openCreateModal() {
    isEditMode.value = false
    selectedService.value = null
    showModal.value = true
}

/* ---------------- Edit ---------------- */
function openEditModal(service: any) {
    isEditMode.value = true
    selectedService.value = service
    showModal.value = true
}

/* ---------------- Delete ---------------- */

function confirmDelete(id:any) {
  Swal.fire({
    title: 'Are you sure?',
    text: 'This Category will be permanently deleted!',
    icon: 'warning',
    showCancelButton: true,
    confirmButtonColor: '#e3342f',
    cancelButtonColor: '#6c757d',
    confirmButtonText: 'Yes, delete it!'
  }).then((result) => {
    if (result.isConfirmed) {
      router.delete(`category/delete/${id}`, {
        onSuccess: () => {
          Swal.fire('Deleted!', 'The Category has been deleted.', 'success')
        },
        onError: () => {
          Swal.fire('Error!', 'Something went wrong.', 'error')
        }
      })
    }
  })
}

const confirmToggle = (service, event) => {
    const newStatus = service.status == 1 ? 0 : 1
    const statusText = newStatus == 1 ? 'activate' : 'deactivate'

    // Prevent immediate checkbox change
    event.target.checked = service.status == 1

    Swal.fire({
        title: `Are you sure you want to ${statusText} this service category?`,
        icon: 'warning',
        showCancelButton: true,
        confirmButtonText: 'Yes',
        cancelButtonText: 'No',
        reverseButtons: true
    }).then((result) => {
        if (result.isConfirmed) {
            router.post(`/category/toggle-status/${service.id}`, {}, {
                preserveScroll: true,
                onSuccess: () => {
                    // Update status only after confirmation
                    service.status = newStatus
                    Swal.fire('Updated!', 'Category status has been updated.', 'success')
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
            ? 'Category updated successfully'
            : 'Category created successfully',
        { position: 'top-right' }
    )
}





</script>

<template>
    <Head title="Category List" />
    <AppLayout :breadcrumbs="breadcrumbs">
        <TabMenu  class="mt-2 ml-1"/>
        <div class="flex h-full flex-1 flex-col gap-4 overflow-x-auto rounded-xl p-4">
             <div class="flex justify-end">
                <button
                    @click="openCreateModal"
                    class="px-4 py-2 rounded-md bg-red-700 text-white font-semibold hover:bg-blue-900"
                >
                    Add Category
                </button>
            </div>

             <div class="overflow-x-auto rounded-xl border border-gray-200 bg-white shadow-sm">
                <table class="min-w-full border-collapse text-left text-sm table-fixed">
                    <thead class="sticky top-0 bg-blue-900 text-gray-100 text-bold">
                        <tr>
                        <th class="px-4 py-2 border w-10">
                            Sl
                        </th>
                        <th class="px-4 py-2 border w-70">Name</th>
                        <th class="px-4 py-2 border w-10">Status</th>
                        <th class="px-4 py-2 border w-5 text-center">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100">
                        <tr v-if="!props.serviceCategoryData.data || props.serviceCategoryData.data.length === 0">
                            <td colspan="6" class="text-center py-4 text-red-600 font-medium">
                               ⚠️ No data found
                            </td>
                        </tr>
                        <!-- Row -->
                        <tr v-for="(service,index) in props.serviceCategoryData.data" :key="service.id" class="hover:bg-gray-50" v-else>
                            <td class="px-4 py-3 border text-gray-900">
                                {{ ((props.serviceCategoryData.current_page || 1) - 1) * (props.serviceCategoryData.per_page || 40) + index + 1 }}
                            </td>
                            <td class="px-4 py-3 border">
                                <div class="font-medium text-gray-900">{{ service.name }}</div>
                            </td>

                            <td class="px-4 py-3 border">
                                <label class="relative inline-flex items-center cursor-pointer">
                                    <!-- Bind checkbox to temporary value so original status doesn't change until confirmed -->
                                    <input type="checkbox" class="sr-only peer" :checked="service.status == 1" @change="confirmToggle(service, $event)">
                                    <div
                                        class="w-11 h-6 bg-gray-200 peer-focus:outline-none peer-focus:ring-2 peer-focus:ring-gray-500 rounded-full peer peer-checked:bg-yellow-600
                                        after:content-[''] after:absolute after:top-[2px] after:left-[2px] after:bg-white after:border after:rounded-full after:h-5 after:w-5 after:transition-all peer-checked:after:translate-x-full"
                                    ></div>
                                </label>
                            </td>

                            <td class="px-4 py-2 border">
                                <div class="flex items-center gap-2">

                                    <button @click="openEditModal(service)" class="text-blue-600 hover:text-green-800 rounded-md border border-blue-200 px-3 py-1.5 text-xs font-medium hover:bg-blue-50">
                                    <Edit class="w-5 h-5" />
                                    </button>

                                    <button  @click="confirmDelete(service.id)" class="text-red-600 hover:text-red-800 rounded-md border border-blue-200 px-3 py-1.5 text-xs font-medium hover:bg-blue-50">
                                    <Trash2 class="w-5 h-5" />
                                    </button>
                                </div>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>

            <div v-if="props.serviceCategoryData.total > props.serviceCategoryData.per_page" class="mt-4 flex justify-center space-x-1">
                <template v-for="link in props.serviceCategoryData.links" :key="link.label">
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
        <!-- ✅ MODAL -->
    <!-- Modal -->
        <BaseModal
            :show="showModal"
            :title="isEditMode ? 'Edit Category' : 'Add Category'"
            @close="showModal = false"
        >

            <ServiceForm
                :service="selectedService"
                :isEdit="isEditMode"
                @success="handleSuccess"
                @close="showModal = false"
            />

        </BaseModal>
    </AppLayout>
</template>
