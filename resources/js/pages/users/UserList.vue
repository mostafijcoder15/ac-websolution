<script setup lang="ts">
import AppLayout from '@/layouts/AppLayout.vue';
import { users as usersRoute } from '@/routes';
import { type BreadcrumbItem } from '@/types';
import Swal from 'sweetalert2'
import { Head, Link, router, usePage} from '@inertiajs/vue3';
import { Edit, Trash2 } from 'lucide-vue-next'
import dayjs from "dayjs";
import storage from '@/routes/storage';

const page = usePage()

const auth_user = page.props.auth.user
// import PlaceholderPattern from '../../components/PlaceholderPattern.vue';

const breadcrumbs: BreadcrumbItem[] = [
    {
        title: 'Admin User List',
        href: usersRoute().url,
    },
];

const props = defineProps<{
     users: Array<any>;
}>();

function confirmDelete(id:any) {
  Swal.fire({
    title: 'Are you sure?',
    text: 'This user will be permanently deleted!',
    icon: 'warning',
    showCancelButton: true,
    confirmButtonColor: '#e3342f',
    cancelButtonColor: '#6c757d',
    confirmButtonText: 'Yes, delete it!'
  }).then((result) => {
    if (result.isConfirmed) {
      router.delete(`user/delete/${id}`, {
        onSuccess: () => {
          Swal.fire('Deleted!', 'The user has been deleted.', 'success')
        },
        onError: () => {
          Swal.fire('Error!', 'Something went wrong.', 'error')
        }
      })
    }
  })
}

const confirmToggle = (user, event) => {
    const newStatus = user.status == 1 ? 0 : 1
    const statusText = newStatus == 1 ? 'activate' : 'deactivate'

    // Prevent immediate checkbox change
    event.target.checked = user.status == 1

    Swal.fire({
        title: `Are you sure you want to ${statusText} this user?`,
        icon: 'warning',
        showCancelButton: true,
        confirmButtonText: 'Yes',
        cancelButtonText: 'No',
        reverseButtons: true
    }).then((result) => {
        if (result.isConfirmed) {
            router.post(`/users/toggle-status/${user.id}`, {}, {
                preserveScroll: true,
                onSuccess: () => {
                    // Update status only after confirmation
                    user.status = newStatus
                    Swal.fire('Updated!', 'User status has been updated.', 'success')
                }
            })
        }
        // else do nothing, toggle visually stays in original state
    })
}
</script>

<template>
    <Head title="User List" />

    <AppLayout :breadcrumbs="breadcrumbs">
        <div class="flex h-full flex-1 flex-col gap-4 overflow-x-auto rounded-xl p-4">
            <Link :href="`user/create`" class="text-end "><button class="px-5 py-2 bg-red-700 text-white font-semibold rounded-lg shadow hover:bg-blue-900">Add User</button></Link>
             <!-- Table -->
            <div class="overflow-x-auto rounded-xl border border-gray-200 bg-white shadow-sm">
                <table class="min-w-full border-collapse text-left text-sm">
                    <thead class="sticky top-0 bg-blue-900 text-gray-100 text-bold">
                        <tr>
                        <th class="px-4 py-2 border">
                            Sl
                        </th>
                        <th class="px-4 py-2 border">User</th>
                        <th class="px-4 py-2 border">Email</th>
                        <th class="px-4 py-2 border">User Type</th>
                        <th class="px-4 py-2 border">Status</th>
                        <th class="px-4 py-2 border">Registration Date</th>
                        <th class="px-4 py-2 border">Action</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100">
                        <!-- Row -->
                        <tr v-for="(user,index) in props.users" :key="user.id" class="hover:bg-gray-50">
                            <td class="px-4 py-3 border">
                                {{ index + 1 }}
                            </td>
                            <td class="px-4 py-3 border">
                                <div class="flex items-center gap-3">
                                    <img v-if="user.photo" :src="`/storage/${user.photo}`" alt="" class="h-9 w-9 rounded-full ring-2 ring-gray-100" />
                                    <div>
                                        <div class="font-medium text-gray-900">{{ user.name }}</div>
                                        <div v-if="user.phone" class="text-xs text-gray-500">{{ user.phone }}</div>
                                    </div>
                                </div>
                            </td>
                            <td class="px-4 py-3 border text-gray-700">{{ user.email }}</td>
                            <td class="px-4 py-3 border">
                                <span
                                    class="inline-flex items-center rounded-full border px-2.5 py-1 text-xs font-medium"
                                    :class="user.user_type == 1
                                        ? 'border-purple-200 bg-purple-50 text-purple-700'
                                        : 'border-indigo-200 bg-indigo-50 text-indigo-700'"
                                    >
                                    {{ user.user_type == 1 ? 'Super Admin' : 'Admin' }}
                                </span>

                            </td>
                            <td class="px-4 py-3 border">
                                <label class="relative inline-flex items-center cursor-pointer">
                                    <!-- Bind checkbox to temporary value so original status doesn't change until confirmed -->
                                    <input type="checkbox" class="sr-only peer" :checked="user.status == 1" @change="confirmToggle(user, $event)">
                                    <div
                                        class="w-11 h-6 bg-gray-200 peer-focus:outline-none peer-focus:ring-2 peer-focus:ring-gray-500 rounded-full peer peer-checked:bg-yellow-600
                                        after:content-[''] after:absolute after:top-[2px] after:left-[2px] after:bg-white after:border after:rounded-full after:h-5 after:w-5 after:transition-all peer-checked:after:translate-x-full"
                                    ></div>
                                </label>
                                <!-- <span class="inline-flex items-center gap-1 rounded-full bg-green-50 px-2.5 py-1 text-xs font-medium text-green-700">
                                <span class="h-2 w-2 rounded-full bg-green-500"></span> Active
                                </span> -->
                            </td>
                            <td  class="px-4 py-3 border text-gray-700">
                               <span v-if="user.created_at">{{ dayjs(user.created_at).format("DD MMM YYYY") }}</span>
                            </td>
                            <td class="px-4 py-3 border">
                                <div class="flex items-center gap-2">
                                    <!-- <Link >
                                        <button class="text-blue-600 hover:text-blue-800 rounded-md border border-blue-200 px-3 py-1.5 text-xs font-medium hover:bg-blue-50">
                                        <Eye class="w-5 h-5" />
                                        </button>
                                    </Link> -->
                                    <Link :href="`user/edit/${user.id}`">
                                        <button class="text-blue-600 hover:text-green-800 rounded-md border border-blue-200 px-3 py-1.5 text-xs font-medium hover:bg-blue-50">
                                        <Edit class="w-5 h-5" />
                                        </button>
                                    </Link>
                                    <button v-if="auth_user.user_type == 1" @click="confirmDelete(user.id)" class="text-red-600 hover:text-red-800 rounded-md border border-blue-200 px-3 py-1.5 text-xs font-medium hover:bg-blue-50">
                                    <Trash2 class="w-5 h-5" />
                                    </button>
                                </div>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>
    </AppLayout>
</template>
