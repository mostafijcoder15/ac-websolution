<script setup lang="ts">
import AppLayout from '@/layouts/AppLayout.vue';
import { membership} from '@/routes';
import { type BreadcrumbItem } from '@/types';
import { Head, Link} from '@inertiajs/vue3';
import dayjs from "dayjs";
// import PlaceholderPattern from '../../components/PlaceholderPattern.vue';
// const membershipEdit = '/membership/edit';

const breadcrumbs: BreadcrumbItem[] = [
    {
        title: 'Membership Profile',
        href: "membership/profile",
    },
];

defineProps<{
    member: {
        // id: number
        name: string
        membership_no?: string
        phone: string
        email: string
        photo: string
        address: string
        district_id: number
        district: string
        division_id: number
        division: string
        thana:string
        thana_id: number
        created_at: string
    };
}>()


const printProfile = () => {
    const screenSection = document.querySelector('.no-print');
    const printSection = document.querySelector('.print-section');

    // Show print section, hide screen section
    screenSection.style.display = 'none';
    printSection.style.display = 'block';

    // Print the document
    window.print();

    // Revert changes after printing
    setTimeout(() => {
        screenSection.style.display = 'block';
        printSection.style.display = 'none';
    }, 500);
};
</script>

<template>
    <Head title="Membership Profile" />

    <AppLayout :breadcrumbs="breadcrumbs" class="no-print">
        <div class="flex justify-end mt-6 space-x-3 no-print">
            <Link :href="membership()">
                <button class="px-5 py-2 bg-red-600 text-white rounded-lg shadow hover:bg-gray-700 mr-5">
                    Back
                </button>
            </Link>

            <button @click="printProfile"
                class="px-5 py-2 bg-green-600 text-white rounded-lg shadow hover:bg-gray-700 mr-5">
                Print
            </button>
        </div>

        <div class="flex h-full flex-1 flex-col gap-4 overflow-x-auto rounded-xl p-4 no-print">
             <div class="max-w-5xl mx-auto p-6">
                <!-- Profile Card -->
                <div class="bg-white shadow-lg rounded-2xl overflow-hidden">
                    <!-- Top Banner -->
                    <div class="bg-green-700 h-32"></div>

                    <!-- Profile Info -->
                    <div class="relative px-6 pb-6">
                    <!-- Profile Image -->
                    <div class="absolute -top-16 left-6">
                        <img :src="`/storage/${member.photo}`" alt="Profile Photo"
                            class="w-32 h-32 rounded-full border-4 border-white shadow-md object-cover">
                    </div>

                    <!-- Name & Membership -->
                    <div class="ml-44 mt-4">
                        <h2 class="text-2xl font-bold text-gray-800">{{ member.name }}</h2>
                        <p v-if="member.membership_no" class="text-gray-500">Membership No: <span class="font-semibold">{{ member.membership_no }}</span></p>
                    </div>
                    </div>

                    <!-- Details Grid -->
                    <div class="px-6 pb-6 grid grid-cols-1 md:grid-cols-2 gap-6">
                    <!-- Left Section -->
                    <div class="space-y-3">
                        <h3 class="text-lg font-semibold text-gray-700 border-b pb-2">Personal Information</h3>
                        <p><span class="font-semibold text-gray-700">Name:</span> {{ member.name }}</p>
                        <p><span class="font-semibold text-gray-700">Phone:</span> {{ member.phone }}</p>
                        <p><span class="font-semibold text-gray-700">Email:</span> {{ member.email }}</p>
                        <p><span class="font-semibold text-gray-700">Address:</span> {{ member.address }}</p>
                    </div>

                    <!-- Right Section -->
                    <div class="space-y-3">
                        <h3 class="text-lg font-semibold text-gray-700 border-b pb-2">Location Details</h3>
                        <p><span class="font-semibold text-gray-700">Division:</span> {{ member.division?.name }}</p>
                        <p><span class="font-semibold text-gray-700">District:</span> {{ member.district?.name }}</p>
                        <p><span class="font-semibold text-gray-700">Thana:</span> {{ member.thana?.name }}</p>
                        <p><span class="font-semibold text-gray-700">Joining Date:</span>  {{ dayjs(member.created_at).format("DD MMM YYYY") }}</p>
                    </div>
                    </div>
                </div>

                <!-- Action Buttons -->
                <div class="flex justify-end mt-6 space-x-3">
                    <Link :href="membership()"><button class="px-5 py-2 bg-red-600 text-white rounded-lg shadow hover:bg-gray-700">Back</button></Link>
                </div>
                </div>

        </div>
    </AppLayout>

    <!-- Print Section (only this part will be printed) -->
    <div class="print-section">
        <!-- Profile Content -->
        <div class="flex h-full flex-1 flex-col gap-4 overflow-x-auto rounded-xl p-4">
            <div class="max-w-5xl mx-auto p-6">
                <!-- Profile Card -->
                <div class="bg-white shadow-lg rounded-2xl overflow-hidden profile-card print-break-avoid">
                    <!-- Top Banner -->
                    <div class="bg-green-700 h-32 banner"></div>

                    <!-- Profile Info -->
                    <div class="relative px-6 pb-6">
                        <!-- Profile Image -->
                        <div class="absolute -top-16 left-6">
                            <img v-if="member.photo" :src="`/storage/${member.photo}`" alt="Profile Photo"
                                class="w-32 h-32 rounded-full border-4 border-white shadow-md object-cover">
                        </div>

                        <!-- Name & Membership -->
                        <div class="ml-44 mt-4">
                            <h2 class="text-2xl font-bold text-gray-800">{{ member.name }}</h2>
                            <p v-if="member.membership_no" class="text-gray-500">Membership No: <span class="font-semibold">{{ member.membership_no }}</span></p>
                        </div>
                    </div>

                    <!-- Details Grid - Two columns side by side -->
                    <div class="px-6 pb-6 details-grid grid grid-cols-1 md:grid-cols-2 gap-6">
                        <!-- Personal Information - Left Side -->
                        <div class="space-y-3">
                            <h3 class="text-lg font-semibold text-gray-700 border-b pb-2">Personal Information</h3>
                            <p><span class="font-semibold">Name:</span> {{ member.name }}</p>
                            <p><span class="font-semibold">Phone:</span> {{ member.phone }}</p>
                            <p><span class="font-semibold">Email:</span> {{ member.email }}</p>
                            <p><span class="font-semibold">Address:</span> {{ member.address }}</p>
                        </div>

                        <!-- Location Details - Right Side -->
                        <div class="space-y-3">
                            <h3 class="text-lg font-semibold text-gray-700 border-b pb-2">Location Details</h3>
                            <p><span class="font-semibold">Division:</span> {{ member.division?.name }}</p>
                            <p><span class="font-semibold">District:</span> {{ member.district?.name }}</p>
                            <p><span class="font-semibold">Thana:</span> {{ member.thana?.name }}</p>
                            <p><span class="font-semibold">Joining Date:</span>  {{ dayjs(member.created_at).format("DD MMM YYYY") }}</p>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</template>

<style scoped>
    @media screen {
            .print-section {
                display: none;
            }
            .screen-container {
                display: block;
            }
        }

        @media print {
            @page {
                margin: 0.5in;
                size: portrait;
            }

            * {
                -webkit-print-color-adjust: exact;
                print-color-adjust: exact;
            }

            @page {
                margin-bottom: 0;
            }
            body::after {
                display: none !important;
            }

            body, html {
                width: 100% !important;
                height: auto !important;
                overflow: visible !important;
                background: white !important;
                color: black !important;
            }

            .no-print {
                display: none !important;
            }

            .screen-container {
                display: none !important;
            }

            .print-section {
                display: block !important;
                width: 100%;
            }

            .print-section * {
                visibility: visible;
            }

            .profile-card {
                box-shadow: none !important;
                border: 1px solid #e5e7eb !important;
                width: 100% !important;
            }

            .banner {
                background-color: green !important;
                height: 1.2in;
            }

            .details-grid {
                display: grid !important;
                grid-template-columns: 1fr 1fr !important;
                gap: 2rem !important;
            }
        }



</style>

