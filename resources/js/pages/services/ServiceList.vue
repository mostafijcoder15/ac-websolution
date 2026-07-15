<script setup lang="ts">
import AppLayout from '@/layouts/AppLayout.vue';
import { services } from '@/routes';
import { ref } from 'vue';
import { toast } from 'vue3-toastify'

// import axios from 'axios';
import { type BreadcrumbItem } from '@/types';
import Swal from 'sweetalert2'
import { Head, Link, router} from '@inertiajs/vue3';
import { Edit, Trash2 } from 'lucide-vue-next'

import TabMenu from '@/pages/services/Components/TabMenu.vue'
import BaseModal from '@/components/ui/BaseModal.vue'
import ServiceForm from '@/pages/services/Partials/ServiceForm.vue'
//const page = usePage();
//const auth_user = page.props.auth.user

const breadcrumbs: BreadcrumbItem[] = [
    {
        title: 'Items List',
        href: services().url,
    },
];

const props = defineProps<{
    serviceData: Array<any>;
    categories: Array<{
        id: number;
        name: string;
    }>;
}>();

const categories = props.categories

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
    text: 'This items will be permanently deleted!',
    icon: 'warning',
    showCancelButton: true,
    confirmButtonColor: '#e3342f',
    cancelButtonColor: '#6c757d',
    confirmButtonText: 'Yes, delete it!'
  }).then((result) => {
    if (result.isConfirmed) {
      router.delete(`items/delete/${id}`, {
        onSuccess: () => {
          Swal.fire('Deleted!', 'The items has been deleted.', 'success')
        },
        onError: () => {
          Swal.fire('Error!', 'Something went wrong.', 'error')
        }
      })
    }
  })
}

function handleSuccess() {
    showModal.value = false

    toast.success(
        isEditMode.value
            ? 'Items updated successfully'
            : 'Items created successfully',
        { position: 'top-right' }
    )
}

</script>

<template>
    <Head title="Items List" />
    <AppLayout :breadcrumbs="breadcrumbs">
        <TabMenu  class="mt-2 ml-1"/>
        <div class="flex h-full flex-1 flex-col gap-4 overflow-x-auto rounded-xl p-4">
             <div class="flex justify-end">
                <button
                    @click="openCreateModal"
                    class="px-4 py-2 rounded-md bg-red-700 text-white font-semibold hover:bg-blue-900"
                >
                    Add Items
                </button>
            </div>

             <div class="overflow-x-auto rounded-xl border border-gray-200 bg-white shadow-sm">
                <table class="min-w-full border-collapse text-left text-sm table-fixed">
                    <thead class="sticky top-0 bg-blue-900 text-gray-100 text-bold">
                        <tr>
                        <th class="px-4 py-2 border w-10">
                            Sl
                        </th>
                        <th class="px-4 py-2 border w-35">Category</th>
                        <th class="px-4 py-2 border w-35">Items</th>
                        <th class="px-4 py-2 border w-10">Type</th>
                        <th class="px-4 py-2 border w-10">Billing Cycle</th>
                        <th class="px-4 py-2 border w-5 text-center">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100">
                        <tr v-if="!props.serviceData.data || props.serviceData.data.length === 0">
                            <td colspan="6" class="text-center py-4 text-red-600 font-medium">
                               ⚠️ No data found
                            </td>
                        </tr>
                        <!-- Row -->
                        <tr v-for="(service,index) in props.serviceData.data" :key="service.id" class="hover:bg-gray-50" v-else>
                            <td class="px-4 py-3 border text-gray-900">
                                {{ ((props.serviceData.current_page || 1) - 1) * (props.serviceData.per_page || 40) + index + 1 }}
                            </td>
                            <td class="px-4 py-3 border">
                                <div class="font-medium text-gray-900">{{ service.category?.name }}</div>
                            </td>
                            <td class="px-4 py-3 border">
                                <div class="font-medium text-gray-900">{{ service.name }}
                                    <span class="font-medium"
                                    :class="service.item_type === 'Service'
                                        ? 'text-purple-700'
                                        : 'text-green-700'
                                    ">({{ service.item_type }})</span>
                                </div>
                            </td>
                            <td class="px-4 py-3 border">
                                <span
                                    class="inline-flex items-center rounded-full border px-2.5 py-1 text-xs font-medium"
                                    :class="service.service_type === 'Local'
                                        ? 'border-purple-200 bg-purple-50 text-purple-700'
                                        :service.service_type === 'International'
                                        ? 'border-indigo-200 bg-indigo-50 text-indigo-700'
                                        : 'border-emerald-200 bg-emerald-50 text-emerald-700'
                                        "
                                    >
                                    {{
                                        service.service_type === 'Local'
                                        ? 'Local'
                                        : service.service_type === 'International'
                                        ? 'International'
                                        : 'Provider'
                                     }}
                                </span>
                            </td>
                            <td class="px-4 py-2 border text-gray-900">
                                <span
                                    class="inline-flex items-center rounded-full border px-2.5 py-1 text-xs font-medium"
                                    :class="
                                        service.billing_cycle === 'monthly'
                                        ? 'border-purple-200 bg-purple-50 text-purple-700'
                                        : service.billing_cycle === 'yearly'
                                        ? 'border-indigo-200 bg-indigo-50 text-indigo-700'
                                        : 'border-emerald-200 bg-emerald-50 text-emerald-700'
                                    "
                                    >
                                    {{
                                        service.billing_cycle === 'monthly'
                                        ? 'Monthly'
                                        : service.billing_cycle === 'yearly'
                                        ? 'Yearly'
                                        : 'One Time'
                                    }}
                                    </span>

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

           <div
                v-if="props.serviceData.total > props.serviceData.per_page"
                class="mt-4 flex justify-center space-x-1"
            >
                <template v-for="link in props.serviceData.links" :key="link.label">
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
            :title="isEditMode ? 'Edit Items' : 'Add Items'"
            @close="showModal = false"
        >

            <ServiceForm
                :service="selectedService"
                :isEdit="isEditMode"
                :categories="categories"
                @success="handleSuccess"
                @close="showModal = false"
            />

        </BaseModal>

    </AppLayout>
</template>
