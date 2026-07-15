<script setup lang="ts">
import AppLayout from '@/layouts/AppLayout.vue';

import { type BreadcrumbItem } from '@/types';
import Swal from 'sweetalert2'
import { Head, Link, router, useForm} from '@inertiajs/vue3';
import { Edit, Trash2, Eye } from 'lucide-vue-next'
// import type { Paginator } from '@/types/pagination';


// const page = usePage();
// const auth_user = page.props.auth.user


const breadcrumbs: BreadcrumbItem[] = [
    {
        title: 'Employee List',
        href: route('hr.employee.index'),
    },
];


interface Filters {
    search?: string
    department_id?: number | string
    designation_id?: number | string

}

const props = defineProps<{
      employees: {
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
    departments: Array<{
        id: number;
        name: string;
    }>;

    designations: Array<{
        id: number;
        name: string;
    }>;

    filters: Filters
}>();



const form = useForm({
    search: props.filters?.search ?? '',
    department_id: props.filters?.department_id ?? '',
    designation_id: props.filters?.designation_id ?? '',
    //status: props.filters?.status ?? '',
});

function filter() {
    form.get(route('hr.employee.index'))
}

function reset() {
    form.reset()
    router.get(route('hr.employee.index'))
}



function confirmDelete(id:any) {
  Swal.fire({
    title: 'Are you sure?',
    text: 'This client will be permanently deleted!',
    icon: 'warning',
    showCancelButton: true,
    confirmButtonColor: '#e3342f',
    cancelButtonColor: '#6c757d',
    confirmButtonText: 'Yes, delete it!'
  }).then((result) => {
    if (result.isConfirmed) {
      router.delete(route('hr.employee.destroy', id), {
        onSuccess: () => {
          Swal.fire('Deleted!', 'The client has been deleted.', 'success')
        },
        onError: () => {
          Swal.fire('Error!', 'Something went wrong.', 'error')
        }
      })
    }
  })
}

// const confirmToggle = (empl, event) => {
//     const newStatus = empl.is_active == 1 ? 0 : 1
//     const statusText = newStatus == 1 ? 'activate' : 'deactivate'

//     // Prevent immediate checkbox change
//     event.target.checked = empl.is_active == 1

//     Swal.fire({
//         title: `Are you sure you want to ${statusText} this employee?`,
//         icon: 'warning',
//         showCancelButton: true,
//         confirmButtonText: 'Yes',
//         cancelButtonText: 'No',
//         reverseButtons: true
//     }).then((result) => {
//         if (result.isConfirmed) {
//             router.post(
//                 route('hr.employee.toggle-status', empl.id), {}, {
//                 preserveScroll: true,
//                 onSuccess: () => {
//                     // Update status only after confirmation
//                     empl.is_active = newStatus
//                     Swal.fire('Updated!', 'Employee status has been updated.', 'success')
//                 }
//             })
//         }
//         // else do nothing, toggle visually stays in original state
//     })
// }

const formatEmploymentType = (type) => {

    return type

    ?.replace(/_/g, ' ')

    ?.replace(/\b\w/g, l => l.toUpperCase());

};



</script>

<template>
    <Head title="Employee List" />
    <AppLayout :breadcrumbs="breadcrumbs">
        <div class="flex h-full flex-1 flex-col gap-4 overflow-x-auto rounded-xl p-4">
            <!-- 🔍 FILTER PANEL -->>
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

                            <!-- Search -->
                            <div class="md:col-span-4">
                                <label class="block text-xs font-semibold text-gray-700 mb-1">Search</label>
                                <input
                                    v-model="form.search"
                                    type="text"
                                    placeholder="Search by employee ID, name, phone or email"
                                    class="w-full rounded-md border border-indigo-200 bg-white px-3 py-2
                                    text-sm text-gray-900 focus:border-indigo-500 focus:ring-1 focus:ring-indigo-50"
                                />
                            </div>

                            <!-- Department -->
                            <div class="md:col-span-3">
                                <label class="block text-xs font-semibold text-gray-700 mb-1">Department</label>
                                <select
                                    v-model="form.department_id"
                                    class="w-full bg-color border border-indigo-200 placeholder-gray-400 text-gray-900 focus:border-indigo-500 focus:ring-indigo-500 rounded-md shadow-sm py-2 px-3"
                                >
                                    <option value="">-- Select Department --</option>
                                    <option
                                        v-for="department in departments"
                                        :key="department.id"
                                        :value="department.id"
                                    >
                                        {{ department.name }}
                                    </option>
                                </select>
                            </div>

                            <!-- Designation -->
                            <div class="md:col-span-3">
                                <label class="block text-xs font-semibold text-gray-700 mb-1">Designation</label>
                                <select
                                    v-model="form.designation_id"
                                    class="w-full bg-color border border-indigo-200 placeholder-gray-400 text-gray-900 focus:border-indigo-500 focus:ring-indigo-500 rounded-md shadow-sm py-2 px-3"
                                >
                                    <option value="">-- Select Designation --</option>
                                    <option
                                        v-for="designation in designations"
                                        :key="designation.id"
                                        :value="designation.id"
                                    >
                                        {{ designation.name }}
                                    </option>
                                </select>
                            </div>

                            <!-- Buttons -->
                            <div class="md:col-span-2 flex gap-2">
                                <button
                                    type="submit"
                                    :disabled="form.processing"
                                    class="flex items-center justify-center text-white text-md px-3 py-2 rounded rounded-lg bg-blue-900 px-4 py-2 hover:bg-blue-500"
                                >
                                    <i class="bi bi-search mr-1"></i> Generate
                                </button>

                                <button
                                    type="button"
                                    @click="reset"
                                    class="flex items-center justify-center text-md rounded-lg border border-gray-300 px-4 py-2 text-white-700 bg-red-700 hover:bg-red-400"
                                >
                                    Reset
                                </button>
                            </div>

                        </div>
                    </form>
                </div>
            </div>
            <div class="flex w-full items-center mt-4 mb-3">
                <h2 class="text-xl font-bold text-gray-800 tracking-wide">
                    🏦 Employee List
                </h2>
                <div class="ml-auto flex gap-2">
                    <Link :href="route('hr.employee.create')" class="text-end">
                    <button
                        class="px-5 py-2 bg-red-600 text-white font-semibold rounded-lg shadow hover:bg-blue-900">
                        Add Employee
                    </button>
                </Link>
                </div>
            </div>
            <!-- <Link :href="`client/create`" class="text-end "><button class="px-5 py-2 bg-red-600 text-white font-semibold rounded-lg shadow hover:bg-blue-900">Add Client</button></Link> -->
             <div class="overflow-x-auto rounded-xl border border-gray-200 bg-white shadow-sm">
                <table class="min-w-full border-collapse text-left text-sm">
                    <thead class="sticky top-0 bg-blue-900 text-gray-100 text-bold">
                        <tr>
                            <th class="px-4 py-2 border">
                                ID
                            </th>
                            <th class="px-4 py-2 border">Photo</th>
                            <th class="px-4 py-2 border">Name</th>
                            <th class="px-4 py-2 border">Department</th>
                            <th class="px-4 py-2 border">Designation</th>
                            <th class="px-4 py-2 border">Type</th>
                            <th class="px-4 py-2 border">Status</th>
                            <th class="px-4 py-2 border text-center">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100">
                        <tr v-if="!props.employees.data || props.employees.data.length === 0">
                            <td colspan="8" class="text-center py-4 text-red-600 font-medium">
                               ⚠️ No employees found
                            </td>
                        </tr>
                        <!-- Row -->
                        <tr v-for="emp in props.employees.data" :key="emp.id" class="hover:bg-gray-50" v-else>
                            <td class="px-4 py-3 border">
                                <span class="font-mono text-xs text-blue-700">{{ emp.employee_id }}</span>
                            </td>
                            <td class="px-4 py-3 border">
                                <img
                                    v-if="emp.photo"
                                    :src="`/storage/${emp.photo}`"
                                    class="w-8 h-8 rounded-full object-cover"
                                />
                                <div v-else
                                     class="w-8 h-8 rounded-full bg-blue-100 text-blue-700 flex items-center justify-center text-xs font-bold">
                                    {{ emp.name.charAt(0) }}
                                </div>
                            </td>
                            <td class="px-4 py-2 border">
                                <p class="font-medium text-gray-800">{{ emp.name }}</p>
                                <p class="text-xs text-gray-400">{{ emp.phone }}</p>
                            </td>
                            <td class="px-4 py-2 border">
                                <div class="text-xs text-gray-500">{{ emp.department?.name }}</div>
                            </td>
                            <td class="px-4 py-2 border">
                                <div class="text-xs text-gray-500">{{ emp.designation?.name }}</div>
                            </td>
                            <td class="px-4 py-2 border text-gray-900">
                                <span class="bg-purple-50 text-purple-700 px-2 py-0.5 rounded-full text-xs capitalize">
                                    {{ formatEmploymentType(emp.employment_type) }}
                                </span>
                            </td>

                            <td class="px-4 py-2 border">
                                 <span
                                    :class="{
                                        'bg-green-50 text-green-700': emp.status === 'active',
                                        'bg-red-50 text-red-600': emp.status === 'terminated',
                                        'bg-yellow-50 text-yellow-700': emp.status === 'resigned',
                                        'bg-gray-100 text-gray-500': emp.status === 'inactive',
                                    }"
                                    class="px-2 py-0.5 rounded-full text-xs font-medium capitalize"
                                >
                                    {{ emp.status }}
                                </span>
                            </td>
                            <td class="px-4 py-2 border">
                                <div class="flex items-center gap-2">
                                    <Link :href="route('hr.employee.edit', emp.id)">
                                        <button class="text-blue-600 hover:text-green-800 rounded-md border border-blue-200 px-3 py-1.5 text-xs font-medium hover:bg-blue-50">
                                        <Edit class="w-5 h-5" />
                                        </button>
                                    </Link>
                                    <button  @click="confirmDelete(emp.id)" class="text-red-600 hover:text-red-800 rounded-md border border-blue-200 px-3 py-1.5 text-xs font-medium hover:bg-blue-50">
                                    <Trash2 class="w-5 h-5" />
                                    </button>
                                     <Link :href="route('hr.employee.show', emp.id)">
                                        <button class="text-green-600 hover:text-green-800 rounded-md border border-green-200 px-3 py-1.5 text-xs font-medium hover:bg-blue-50">
                                        <Eye class="w-5 h-5" />
                                        </button>
                                    </Link>
                                </div>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>

            <div v-if="props.employees.total > props.employees.per_page" class="mt-4 flex justify-center space-x-1">
                <template v-for="link in props.employees.links" :key="link.label">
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
    </AppLayout>
</template>
