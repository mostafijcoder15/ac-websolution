<script setup lang="ts">
import AppLayout from '@/layouts/AppLayout.vue';
import { vendor } from '@/routes';
import { ref } from 'vue';
import { toast } from 'vue3-toastify'

// import axios from 'axios';
import { type BreadcrumbItem } from '@/types';
import Swal from 'sweetalert2'
import { Head, Link, router} from '@inertiajs/vue3';
import { Edit, Trash2 } from 'lucide-vue-next'
import type { Paginator } from '@/types/pagination';

import BaseModal from '@/components/ui/BaseModal.vue'
import CreateModalForm from '@/pages/vendor/Partials/CreateModalForm.vue'
// import TabMenu from '@/pages/services/Components/TabMenu.vue'

const breadcrumbs: BreadcrumbItem[] = [
    {
        title: 'Vendor List',
        href: vendor().url,
    },
];

interface Vendor {
    id: number
    name: string
    email: string
    phone: string
    address: string
    status: number
    country?: { id: number; name: string }
}

interface Country {
    id: number
    name: string
}

// ✅ vendorData is Paginator<Vendor>, not Array
const props = defineProps<{
    vendorData: Paginator<Vendor>
    countries: Country[]
}>()

/* ---------------- Modal State ---------------- */
const countries = props.countries
const showModal = ref(false)
const isEditMode = ref(false)
const selectedVendor = ref<Vendor | null>(null)

/* ---------------- Create ---------------- */
function openCreateModal() {
    isEditMode.value = false
    selectedVendor.value = null
    showModal.value = true
}

/* ---------------- Edit ---------------- */
function openEditModal(vendor: any) {
    isEditMode.value = true
    selectedVendor.value = vendor
    showModal.value = true
}

/* ---------------- Delete ---------------- */

function confirmDelete(id:any) {
  Swal.fire({
    title: 'Are you sure?',
    text: 'This vendor will be permanently deleted!',
    icon: 'warning',
    showCancelButton: true,
    confirmButtonColor: '#e3342f',
    cancelButtonColor: '#6c757d',
    confirmButtonText: 'Yes, delete it!'
  }).then((result) => {
    if (result.isConfirmed) {
      router.delete(`vendor/delete/${id}`, {
        onSuccess: () => {
          Swal.fire('Deleted!', 'The vendor has been deleted.', 'success')
        },
        onError: () => {
          Swal.fire('Error!', 'Something went wrong.', 'error')
        }
      })
    }
  })
}

const confirmToggle = (vendor, event) => {
    const newStatus = vendor.status == 1 ? 0 : 1
    const statusText = newStatus == 1 ? 'activate' : 'deactivate'

    // Prevent immediate checkbox change
    event.target.checked = vendor.status == 1

    Swal.fire({
        title: `Are you sure you want to ${statusText} this vendor?`,
        icon: 'warning',
        showCancelButton: true,
        confirmButtonText: 'Yes',
        cancelButtonText: 'No',
        reverseButtons: true
    }).then((result) => {
        if (result.isConfirmed) {
            router.post(`/vendor/toggle-status/${vendor.id}`, {}, {
                preserveScroll: true,
                onSuccess: () => {
                    // Update status only after confirmation
                    vendor.status = newStatus
                    Swal.fire('Updated!', 'Vendor status has been updated.', 'success')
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
            ? 'Vendor updated successfully'
            : 'Vendor created successfully',
        { position: 'top-right' }
    )
}
</script>

<template>
    <Head title="Vendor List" />
    <AppLayout :breadcrumbs="breadcrumbs">
        <!-- <TabMenu  class="mt-2 ml-1"/> -->
        <div class="flex h-full flex-1 flex-col gap-4 overflow-x-auto rounded-xl p-4">
             <div class="flex justify-end">
                <button
                    @click="openCreateModal"
                    class="px-4 py-2 rounded-md bg-red-700 text-white font-semibold hover:bg-blue-900"
                >
                    Add New Vendor
                </button>
            </div>

             <div class="overflow-x-auto rounded-xl border border-gray-200 bg-white shadow-sm">
                <table class="min-w-full border-collapse text-left text-sm table-fixed">
                    <thead class="sticky top-0 bg-blue-900 text-gray-100 text-bold">
                        <tr>
                        <th class="px-4 py-2 border w-10">
                            Sl
                        </th>
                        <th class="px-4 py-2 border w-25">Name</th>
                        <th class="px-4 py-2 border w-15">Email</th>
                        <th class="px-4 py-2 border w-10">Phone</th>
                        <th class="px-4 py-2 border w-10">country</th>
                        <th class="px-4 py-2 border w-20">Address</th>
                        <th class="px-4 py-2 border w-5">Status</th>
                        <th class="px-4 py-2 border w-5 text-center">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100">
                        <tr v-if="!props.vendorData.data || props.vendorData.data.length === 0">
                            <td colspan="7" class="text-center py-4 text-red-600 font-medium">
                               ⚠️ No data found
                            </td>
                        </tr>
                        <!-- Row -->
                        <tr v-for="(row,index) in props.vendorData.data" :key="row.id" class="hover:bg-gray-50" v-else>
                            <td class="px-4 py-3 border text-gray-900">
                                {{ ((props.vendorData.current_page || 1) - 1) * (props.vendorData.per_page || 40) + index + 1 }}
                            </td>
                            <td class="px-4 py-3 border">
                                <div class="font-medium text-gray-900">{{ row.name }}</div>
                            </td>
                            <td class="px-4 py-3 border">
                                <div class="font-medium text-gray-900">{{ row.email }}</div>

                            </td>
                            <td class="px-4 py-3 border">
                                <div class="font-medium text-gray-900">{{ row.phone }}</div>
                            </td>
                            <td class="px-4 py-3 border">
                                <div class="font-medium text-gray-900">{{ row.country?.name }}</div>
                            </td>
                            <td class="px-4 py-3 border">
                                <div class="font-medium text-gray-900">{{ row.address }}</div>
                            </td>

                            <td class="px-4 py-3 border">
                                <label class="relative inline-flex items-center cursor-pointer">
                                    <!-- Bind checkbox to temporary value so original status doesn't change until confirmed -->
                                    <input type="checkbox" class="sr-only peer" :checked="row.status == 1" @change="confirmToggle(row, $event)">
                                    <div
                                        class="w-11 h-6 bg-gray-200 peer-focus:outline-none peer-focus:ring-2 peer-focus:ring-gray-500 rounded-full peer peer-checked:bg-yellow-600
                                        after:content-[''] after:absolute after:top-[2px] after:left-[2px] after:bg-white after:border after:rounded-full after:h-5 after:w-5 after:transition-all peer-checked:after:translate-x-full"
                                    ></div>
                                </label>
                            </td>

                            <td class="px-4 py-2 border">
                                <div class="flex items-center gap-2">

                                    <button @click="openEditModal(row)" class="text-blue-600 hover:text-green-800 rounded-md border border-blue-200 px-3 py-1.5 text-xs font-medium hover:bg-blue-50">
                                    <Edit class="w-5 h-5" />
                                    </button>

                                    <button  @click="confirmDelete(row.id)" class="text-red-600 hover:text-red-800 rounded-md border border-blue-200 px-3 py-1.5 text-xs font-medium hover:bg-blue-50">
                                    <Trash2 class="w-5 h-5" />
                                    </button>
                                </div>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>

            <div v-if="props.vendorData.total > props.vendorData.per_page" class="mt-4 flex justify-center space-x-1">
                <template v-for="link in props.vendorData.links" :key="link.label">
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
            :title="isEditMode ? 'Edit Vendor' : 'Add Vendor'"
            @close="showModal = false"
        >

            <CreateModalForm
                :vendor="selectedVendor"
                :isEdit="isEditMode"
                :countries="countries"
                @success="handleSuccess"
                @close="showModal = false"
            />

        </BaseModal>
    </AppLayout>
</template>
