<script setup lang="ts">
import AppLayout from '@/layouts/AppLayout.vue';
import { membership } from '@/routes';
import { reactive, ref, onMounted } from 'vue';
import axios from 'axios';
import { type BreadcrumbItem } from '@/types';
import Swal from 'sweetalert2'
import { Head, Link, router, usePage} from '@inertiajs/vue3';
import { Edit, Trash2, Eye } from 'lucide-vue-next'
// import { route } from 'ziggy-js';

const page = usePage();

const auth_user = page.props.auth.user
// console.log(auth_user)

// // import PlaceholderPattern from '../../components/PlaceholderPattern.vue';

const breadcrumbs: BreadcrumbItem[] = [
    {
        title: 'Membership List',
        href: membership().url,
    },
];



const props = defineProps<{

    divisions:Array<any>;
    //districts:Array<any>;
    //thanas:Array<any>;
    members: Array<any>;
    filters: {
        name?: string;
        division_id?: string;
        district_id?: string;
        thana_id?: string;
        membership_no?: string;
    };
}>();

const filters = reactive({
  name: props.filters?.name || "",
  division_id: props.filters?.division_id || "",
  district_id: props.filters?.district_id || "",
  thana_id: props.filters?.thana_id || "",
  membership_no: props.filters?.membership_no || ""
});

// Dropdown options
const districts = ref([]);
const thanas = ref([]);
const isLoadingDistricts = ref(false);
const isLoadingThanas = ref(false);

function search() {
  router.get(membership(), filters, { preserveState: true, replace: true });
}

// reset all filters and dropdowns
function resetFilters() {
    filters.name = '';
    filters.division_id = '';
    filters.district_id = '';
    filters.thana_id = '';
    filters.membership_no = '';
    districts.value = [];
    thanas.value = [];

    router.get(membership(), {}, { preserveState: true, replace: true });
}



async function onDivisionChange() {
    filters.district_id = '';
    filters.thana_id = '';
    districts.value = [];
    thanas.value = [];

    if (!filters.division_id) return;

    isLoadingDistricts.value = true;
    try {
        const response = await axios.get(`/districts/${filters.division_id}`);
        districts.value = response.data;
    } catch (error) {
        console.error('Error fetching districts:', error);
        alert('Failed to load districts. Please try again.');
    } finally {
        isLoadingDistricts.value = false;
    }
}

async function onDistrictChange() {
    filters.thana_id = '';
    thanas.value = [];

    if (!filters.district_id) return;

    isLoadingThanas.value = true;
    try {
        const response = await axios.get(`/thanas/${filters.district_id}`);
        thanas.value = response.data;
    } catch (error) {
        console.error('Error fetching thanas:', error);
        alert('Failed to load thanas. Please try again.');
    } finally {
        isLoadingThanas.value = false;
    }
}

// Load districts and thanas if filters are already set
onMounted(() => {
    if (filters.division_id) {
        onDivisionChange().then(() => {
            if (filters.district_id) {
                onDistrictChange();
            }
        });
    }
});


function confirmDelete(id:any) {
  Swal.fire({
    title: 'Are you sure?',
    text: 'This member will be permanently deleted!',
    icon: 'warning',
    showCancelButton: true,
    confirmButtonColor: '#e3342f',
    cancelButtonColor: '#6c757d',
    confirmButtonText: 'Yes, delete it!'
  }).then((result) => {
    if (result.isConfirmed) {
      router.delete(`membership/delete/${id}`, {
        onSuccess: () => {
          Swal.fire('Deleted!', 'The member has been deleted.', 'success')
        },
        onError: () => {
          Swal.fire('Error!', 'Something went wrong.', 'error')
        }
      })
    }
  })
}

const confirmToggle = (member, event) => {
    const newStatus = member.status == 1 ? 0 : 1
    const statusText = newStatus == 1 ? 'activate' : 'deactivate'

    // Prevent immediate checkbox change
    event.target.checked = member.status == 1

    Swal.fire({
        title: `Are you sure you want to ${statusText} this member?`,
        icon: 'warning',
        showCancelButton: true,
        confirmButtonText: 'Yes',
        cancelButtonText: 'No',
        reverseButtons: true
    }).then((result) => {
        if (result.isConfirmed) {
            router.post(`/membership/toggle-status/${member.id}`, {}, {
                preserveScroll: true,
                onSuccess: () => {
                    // Update status only after confirmation
                    member.status = newStatus
                    Swal.fire('Updated!', 'Member status has been updated.', 'success')
                }
            })
        }
        // else do nothing, toggle visually stays in original state
    })
}

</script>

<template>
    <Head title="Membership List" />
    <AppLayout :breadcrumbs="breadcrumbs">
        <div class="flex h-full flex-1 flex-col gap-4 overflow-x-auto rounded-xl p-4">
            <!-- Search Box -->
            <div class="bg-gray-200 p-4 rounded-2xl shadow-md mb-6">
                <h2 class="text-xl font-semibold mb-4 text-green-700">Search Members </h2>
                <form @submit.prevent="search" class="grid grid-cols-1 md:grid-cols-5 gap-4">
                    <!-- Name -->
                    <input type="text" v-model="filters.name" placeholder="Search by Name"
                        class="px-3 py-2 border border-gray-300 rounded-xl focus:outline-none focus:ring-2 focus:ring-blue-500 text-black placeholder-black" />

                    <!-- Division -->
                    <select  v-model="filters.division_id" @change="onDivisionChange"
                        class="px-3 py-2 border border-gray-300 rounded-xl focus:outline-none focus:ring-2 focus:ring-blue-500 text-black">
                        <option value="">Select Division</option>
                        <option v-for="division in props.divisions" :key="division.id" :value= "division.id">{{ division.name }}</option>

                    </select>

                    <!-- District -->
                    <select v-model="filters.district_id" @change="onDistrictChange"
                        class="px-3 py-2 border border-gray-300 rounded-xl focus:outline-none focus:ring-2 focus:ring-blue-500 text-black" :disabled="!districts.length">
                        <option value="">Select District</option>
                        <option v-for="district in districts" :key="district.id" :value= "district.id">{{ district.name }}</option>
                    </select>

                    <!-- Thana -->
                    <select v-model="filters.thana_id"
                        class="px-3 py-2 border border-gray-300 rounded-xl focus:outline-none focus:ring-2 focus:ring-blue-500 text-black" :disabled="!thanas.length">
                        <option value="">Select Thana</option>
                        <option v-for="thana in thanas" :key="thana.id" :value= "thana.id">{{ thana.name }}</option>

                    </select>

                    <!-- Membership No -->
                    <input type="text" v-model="filters.membership_no" placeholder="Membership No"
                        class="px-3 py-2 border border-gray-300 rounded-xl focus:outline-none focus:ring-2 focus:ring-blue-500 text-black placeholder-black" />

                    <!-- Search Button -->
                    <div class="md:col-span-5 text-right flex justify-end gap-2">
                        <!-- Refresh Button -->
                        <button type="button" @click="resetFilters"
                            class="bg-red-600 hover:bg-red-600 text-white px-5 py-2 rounded-xl shadow">
                             Refresh
                        </button>
                        <button type="submit"
                            class="bg-green-600 hover:bg-green-700 text-white px-5 py-2 rounded-xl shadow">
                            🔍 Search
                        </button>
                    </div>
                </form>
            </div>
             <!-- Table -->
            <div class="overflow-x-auto rounded-xl border border-gray-200 bg-white shadow-sm">
                <table class="min-w-full border-collapse text-left text-sm">
                <thead class="sticky top-0 bg-green-700 text-gray-100 text-bold">
                    <tr>
                    <th class="px-4 py-2 border">
                        Sl
                    </th>
                    <th class="px-4 py-2 border">Name</th>
                    <th class="px-4 py-2 border">Contact Details</th>
                    <th class="px-4 py-2 border">Division</th>
                    <th class="px-4 py-2 border">District</th>
                    <th class="px-4 py-2 border">Thana</th>
                    <th class="px-4 py-2 border">Status</th>
                    <th class="px-4 py-2 border text-center">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100">
                    <!-- Row -->
                    <tr v-for="(member,index) in props.members.data" :key="member.id" class="hover:bg-gray-50">
                        <td class="px-4 py-3 border">
                            {{ props.members.from + index }}
                        </td>
                        <td class="px-4 py-3 border">
                            <div class="flex items-center gap-3">
                            <img
                                :src="`/storage/${member.photo}`"
                                alt="Photo"
                                class="h-12 w-12 rounded-full ring-2 ring-gray-100"
                            />
                            <div>
                                <div class="font-medium text-gray-900">{{ member.name }}</div>
                                <div v-if="member.membership_no" class="inline-block px-2 py-1 text-xs font-semibold text-red-400 rounded-md">
                                    {{ member.membership_no }}
                                </div>

                            </div>
                            </div>
                        </td>
                        <td class="px-4 py-2 border">
                            <div>
                                <div class="font-medium text-gray-900">{{ member.email }}</div>
                                <div class="text-xs text-gray-500">{{ member.phone }}</div>
                            </div>
                        </td>
                        <td class="px-4 py-2 border">{{ member.division?.name }}</td>
                        <td class="px-4 py-2 border">{{ member.district?.name }}</td>
                        <td class="px-4 py-2 border">{{ member.thana?.name }}</td>
                        <td class="px-4 py-2 border">

                            <label class="relative inline-flex items-center cursor-pointer">
                                <!-- Bind checkbox to temporary value so original status doesn't change until confirmed -->
                                <input type="checkbox" class="sr-only peer" :checked="member.status == 1" @change="confirmToggle(member, $event)">
                                <div
                                    class="w-11 h-6 bg-gray-200 peer-focus:outline-none peer-focus:ring-2 peer-focus:ring-blue-500 rounded-full peer peer-checked:bg-green-500
                                    after:content-[''] after:absolute after:top-[2px] after:left-[2px] after:bg-white after:border after:rounded-full after:h-5 after:w-5 after:transition-all peer-checked:after:translate-x-full"
                                ></div>
                            </label>
                        </td>
                        <td class="px-4 py-2 border text-center space-x-2">
                            <Link :href="`membership/profile/${member.slug}`">
                                <button class="text-blue-600 hover:text-blue-800 rounded-md border border-blue-200 px-3 py-1.5 text-xs font-medium hover:bg-blue-50">
                                <Eye class="w-5 h-5" />
                                </button>
                            </Link>
                            <Link :href="`membership/edit/${member.id}`">
                                <button class="text-green-600 hover:text-green-800 rounded-md border border-green-200 px-3 py-1.5 text-xs font-medium hover:bg-green-50">
                                <Edit class="w-5 h-5" />
                                </button>
                            </Link>
                            <button v-if="auth_user.user_type ==1" @click="confirmDelete(member.id)" class="text-red-600 hover:text-red-800 rounded-md border border-red-200 px-3 py-1.5 text-xs font-medium hover:bg-red-50">
                            <Trash2 class="w-5 h-5" />
                            </button>

                        </td>
                    </tr>
                </tbody>
                </table>
            </div>

            <div v-if="props.members.total > props.members.per_page" class="mt-4 flex justify-center space-x-1">
                <template v-for="link in props.members.links" :key="link.label">
                    <Link
                    v-if="link.url"
                    :href="link.url"
                    class="px-3 py-1 rounded border"
                    :class="{'bg-green-600 text-white': link.active}"
                    v-html="link.label"
                    preserve-state
                    />
                    <span v-else class="px-3 py-1 text-gray-400" v-html="link.label" />
                </template>
            </div>


        </div>
    </AppLayout>
</template>
