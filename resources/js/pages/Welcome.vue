<script setup lang="ts">

import { reactive, ref, onMounted } from 'vue';
import axios from 'axios';
import { Head, Link, router} from '@inertiajs/vue3';
import AppLayout from '@/frontend/layouts/AppLayout.vue';
import { toast } from 'vue3-toastify'

const props = defineProps<{

    divisions:Array<any>;
    members: [];
    filterApplied: boolean;
    filters: {
        division_id?: number;
        district_id?: number;
        thana_id?: number;
    };
}>();

const filters = reactive({
  division_id: props.filters?.division_id || "",
  district_id: props.filters?.district_id || "",
  thana_id: props.filters?.thana_id || "",
});


// Dropdown options
const districts = ref([]);
const thanas = ref([]);
const isLoadingDistricts = ref(false);
const isLoadingThanas = ref(false);

function search() {
    if (filters.division_id) {
        router.get(`/`, filters, { preserveState: true, replace: true });

    } else {
        toast.error("Please select at least a division to search", { position: "top-right" });
    }

}



// reset all filters and dropdowns
function resetFilters() {
    // showList.value = false
    filters.division_id = '';
    filters.district_id = '';
    filters.thana_id = '';
    districts.value = [];
    thanas.value = [];

    router.get(`/`, {}, { preserveState: true, replace: true });
}



async function onDivisionChange() {
    filters.district_id = '';
    filters.thana_id = '';
    districts.value = [];
    thanas.value = [];

    if (!filters.division_id) return;

    isLoadingDistricts.value = true;
    try {
        const response = await axios.get(`home/districts/${filters.division_id}`);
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
        const response = await axios.get(`home/thanas/${filters.district_id}`);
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
</script>

<template>
     <AppLayout class="bg-white">
        <Head title="Bangladesh Surveyor Association"></Head>

        <div class="bg-red-50 p-6 rounded-2xl w-full max-w-7xl mx-auto shadow-sm">

            <!-- Title -->
            <div class="mb-4">
                <h2 class="text-xl font-semibold text-green-700">Search Members</h2>
                <p class="text-sm text-gray-500">Filter by Division, District & Thana</p>
            </div>

            <!-- Form -->
            <form @submit.prevent="search" class="grid grid-cols-1 md:grid-cols-8 gap-4 items-center">

                <!-- Division -->
                <div class="col-span-2">
                    <select v-model="filters.division_id" @change="onDivisionChange"
                        class="w-full px-4 py-3 text-lg border border-gray-300 rounded-xl focus:outline-none focus:ring-2 focus:ring-blue-500 text-black">
                        <option value="" hidden>Select Division</option>
                        <option v-for="division in props.divisions" :key="division.id" :value="division.id">{{ division.name }}</option>
                    </select>
                </div>

                <!-- District -->
                <div class="col-span-2">
                    <select v-model="filters.district_id" @change="onDistrictChange"
                        class="w-full px-4 py-3 text-lg border border-gray-300 rounded-xl focus:outline-none focus:ring-2 focus:ring-blue-500 text-black"
                        :disabled="!districts.length">
                        <option value="" hidden>Select District</option>
                        <option v-for="district in districts" :key="district.id" :value="district.id">{{ district.name }}</option>
                    </select>
                </div>

                <!-- Thana -->
                <div class="col-span-2">
                    <select v-model="filters.thana_id"
                        class="w-full px-4 py-3 text-lg border border-gray-300 rounded-xl focus:outline-none focus:ring-2 focus:ring-blue-500 text-black"
                        :disabled="!thanas.length">
                        <option value="" hidden>Select Thana</option>
                        <option v-for="thana in thanas" :key="thana.id" :value="thana.id">{{ thana.name }}</option>
                    </select>
                </div>

                <!-- Buttons -->
                <div class="flex items-center gap-2 col-span-2">
                    <!-- Reset -->
                    <button type="button" @click="resetFilters"
                        class="flex items-center gap-2 bg-red-700 hover:bg-red-500 text-white px-5 py-3 rounded-lg transition w-full justify-center">
                        <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v6h6M20 20v-6h-6M20 4L4 20" />
                        </svg>
                        <span>Cancel</span>
                    </button>

                    <!-- Search -->
                    <button type="submit"
                        class="flex items-center gap-2 bg-green-700 hover:bg-green-500 text-white px-5 py-3 rounded-lg transition w-full justify-center">
                        <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-4.35-4.35M9 17a8 8 0 100-16 8 8 0 000 16z" />
                        </svg>
                        <span>Search</span>
                    </button>
                </div>
            </form>
        </div>

        <!-- Member List -->
         <transition name="fade" mode="out-in">
            <div class="bg-gray-100 p-6 rounded-2xl max-w-7xl mx-auto shadow-lg mt-6" v-if="props.members.data && props.members.data.length > 0" >
                <div class="bg-white rounded-2xl shadow p-6">
                    <h3 class="text-2xl font-semibold mb-6 text-gray-900">Member List</h3>
                    <div class="overflow-x-auto">
                        <table class="min-w-full divide-y divide-gray-200 text-gray-800">
                            <!-- Table Header -->
                            <thead class="bg-gray-50">
                                <tr>
                                    <th class="px-6 py-3 text-left text-sm font-medium uppercase tracking-wider">#</th>
                                    <th class="px-6 py-3 text-left text-sm font-medium uppercase tracking-wider">Photo</th>
                                    <th class="px-6 py-3 text-left text-sm font-medium uppercase tracking-wider">Name</th>
                                    <th class="px-6 py-3 text-left text-sm font-medium uppercase tracking-wider">Phone</th>
                                    <th class="px-6 py-3 text-left text-sm font-medium uppercase tracking-wider">Division</th>
                                    <th class="px-6 py-3 text-left text-sm font-medium uppercase tracking-wider">District</th>
                                    <th class="px-6 py-3 text-left text-sm font-medium uppercase tracking-wider">Thana</th>
                                    <th class="px-6 py-3 text-center text-sm font-medium uppercase tracking-wider">Action</th>
                                </tr>
                            </thead>
                            <!-- Table Body -->
                            <tbody class="bg-white divide-y divide-gray-200">
                                <tr v-for="(member, index) in props.members.data" :key="member.id" class="hover:bg-gray-50 transition duration-200" >
                                    <td class="px-6 py-4 text-sm">
                                        {{ props.members.from + index }}
                                    </td>
                                    <!-- Photo -->
                                    <td class="px-6 py-4">
                                        <img v-if="member.photo" :src="`/storage/${member.photo}`"  alt="John Doe"
                                            class="w-12 h-12 rounded-full object-cover border border-gray-300">
                                    </td>
                                    <!-- Name -->
                                    <td class="px-6 py-4 text-gray-900 font-medium text-sm">{{ member.name }}</td>
                                    <!-- Phone -->
                                    <td class="px-6 py-4 text-sm">{{ member.phone }}</td>
                                    <!-- Division -->
                                    <td class="px-6 py-4 text-sm">{{ member.division?.name }}</td>
                                    <!-- District -->
                                    <td class="px-6 py-4 text-sm">{{ member.district?.name }}</td>
                                    <!-- Thana -->
                                    <td class="px-6 py-4 text-sm">{{ member.thana?.name }}</td>
                                    <!-- Action -->
                                    <td class="px-6 py-4 text-center">
                                        <Link :href="`/members/profile/${member.slug}`" class="text-blue-600 hover:text-blue-800" title="View Profile">
                                            <svg xmlns="http://www.w3.org/2000/svg"
                                                fill="none" viewBox="0 0 24 24"
                                                stroke-width="1.5" stroke="currentColor"
                                                class="w-5 h-5 inline-block">
                                                <path stroke-linecap="round" stroke-linejoin="round"
                                                    d="M2.458 12C3.732 7.943 7.523 5
                                                        12 5c4.478 0 8.268 2.943 9.542
                                                        7-1.274 4.057-5.064 7-9.542
                                                        7-4.477 0-8.268-2.943-9.542-7z"/>
                                                <path stroke-linecap="round" stroke-linejoin="round"
                                                    d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/>
                                            </svg>
                                        </Link>
                                    </td>
                                </tr>
                                <tr v-if="props.filterApplied && props.members.length === 0">
                                    <td colspan="8" class="px-4 py-2 text-center text-red-700">No members found</td>
                                </tr>
                                <!-- Add more rows here -->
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
            </div>
             <div v-else-if="props.filterApplied && props.members.data && props.members.data.length === 0" class="bg-gray-100 p-6 rounded-2xl max-w-7xl mx-auto shadow-lg mt-6 text-center">
                <div class="bg-white rounded-2xl shadow p-6">
                    <h3 class="text-xl font-semibold text-red-700 mb-2">No Members Found</h3>
                    <p class="text-gray-500">No members match your selected criteria. Try changing your filters.</p>
                </div>
            </div>
        </transition>
        <!-- <transition name="fade" mode="out-in"> -->
            <!-- <div v-if="props.filterApplied && props.members.length === 0" class="bg-gray-100 p-6 rounded-2xl max-w-7xl mx-auto shadow-lg mt-6 text-center">
                <div class="bg-white rounded-2xl shadow p-6">
                    <h3 class="text-xl font-semibold text-red-700 mb-2">No Members Found</h3>
                    <p class="text-gray-500">No members match your selected criteria. Try changing your filters.</p>
                </div>
            </div> -->
        <!-- </transition> -->

     </AppLayout>
</template>
<style scoped>
/* Fade animation */
    .fade-enter-active, .fade-leave-active {
    transition: opacity 0.5s;
    }
    .fade-enter-from, .fade-leave-to {
    opacity: 0;
    }

</style>

