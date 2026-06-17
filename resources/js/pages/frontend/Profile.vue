<script setup lang="ts">
import AppLayout from '@/frontend/layouts/AppLayout.vue';
// import { membership } from '@/routes';
import { type BreadcrumbItem } from '@/types';
import { Head, Link} from '@inertiajs/vue3';
import dayjs from "dayjs";
// import PlaceholderPattern from '../../components/PlaceholderPattern.vue';

const breadcrumbs: BreadcrumbItem[] = [
    {
        title: 'Membership Profile',
        href: "members/profile",
    },
];

defineProps<{
    member: {
        name: string
        membership_no?: string
        phone: string
        email: string
        address: string
        district_id: number
        district: string
        division_id: number
        division: string
        thana_id: number
        thana: string
        photo: string
        created_at: string
    };
}>();


</script>

<template>
    <Head title="Membership Profile" />

    <AppLayout :breadcrumbs="breadcrumbs" class="screen-container no-print">
        <div class="screen-containe2">
            <div class="flex justify-end mt-6 space-x-3 no-print">
                <!-- <button onclick="window.print()"
                    class="px-5 py-2 bg-green-600 text-white rounded-lg shadow hover:bg-gray-700">
                    Print
                </button> -->
            </div>

          <div class="flex flex-col min-h-screen py-10 px-4 sm:px-8 bg-white">
            <div class="max-w-6xl mx-auto bg-white rounded-2xl shadow-lg overflow-hidden">
                <!-- Header Banner -->
                <div class="relative bg-gradient-to-r from-blue-500 to-indigo-600 h-40">
                <!-- Profile Image -->
                <div class="absolute left-1/2 transform -translate-x-1/2 bottom-[-60px] sm:left-20 sm:translate-x-0">
                    <img
                    v-if="member.photo"
                    :src="`/storage/${member.photo}`"
                    alt="Profile Photo"
                    class="w-32 h-32 sm:w-36 sm:h-36 rounded-full border-4 border-white shadow-lg object-cover"
                    />
                </div>
                </div>

                <!-- Profile Header Info -->
                <div class="mt-20 sm:mt-16 px-4 sm:px-20 flex flex-col sm:flex-row sm:justify-between sm:items-center">
                <div class="text-center sm:text-left">
                    <h1 class="text-2xl sm:text-3xl font-bold text-gray-800">{{ member.name }}</h1>
                    <p class="text-gray-600">Membership No: <span class="font-semibold">{{ member.membership_no }}</span></p>
                    <!-- <p class="text-blue-600 font-medium mt-1">Senior Advocate, Dhaka Court</p> -->
                </div>
                <div class="flex justify-center sm:justify-end mt-4 sm:mt-0 space-x-3">
                    <!-- <button class="bg-blue-600 text-white px-5 py-2 rounded-lg shadow hover:bg-blue-700">Edit Profile</button> -->
                    <Link :href="`/`">
                    <button class="bg-gray-600 text-white px-5 py-2 rounded-lg shadow hover:bg-gray-700">Back</button>
                    </Link>
                </div>
                </div>

                <!-- Details Section -->
                <div class="px-4 sm:px-20 py-10 grid grid-cols-1 md:grid-cols-2 gap-6">
                <!-- Personal Info -->
                <div class="bg-gray-50 p-5 rounded-xl shadow-sm border border-gray-100">
                    <h3 class="text-lg font-semibold text-gray-700 border-b pb-2 mb-3">Personal Information</h3>
                    <ul class="space-y-1 text-gray-700">
                    <li><strong>Full Name:</strong> {{ member.name }}</li>
                    <li><strong>Phone:</strong> {{ member.phone }}</li>
                    <li><strong>Email:</strong> {{ member.email }}</li>
                    <li><strong>Address:</strong> {{ member.address }}</li>
                    <!-- <li><strong>Blood Group:</strong> B+</li>
                    <li><strong>Date of Birth:</strong> 12 Feb 1986</li> -->
                    </ul>
                </div>

                <!-- Professional Info -->
                <!-- <div class="bg-gray-50 p-5 rounded-xl shadow-sm border border-gray-100">
                    <h3 class="text-lg font-semibold text-gray-700 border-b pb-2 mb-3">Professional Information</h3>
                    <ul class="space-y-1 text-gray-700">
                    <li><strong>Profession:</strong> Advocate</li>
                    <li><strong>Chamber:</strong> Rahman & Associates</li>
                    <li><strong>Practice Area:</strong> Civil & Criminal Law</li>
                    <li><strong>Experience:</strong> 12+ Years</li>
                    <li><strong>License No:</strong> BD-567890</li>
                    </ul>
                </div> -->

                <!-- Education & Interests -->
                <!-- <div class="bg-gray-50 p-5 rounded-xl shadow-sm border border-gray-100">
                    <h3 class="text-lg font-semibold text-gray-700 border-b pb-2 mb-3">Education & Interests</h3>
                    <ul class="space-y-1 text-gray-700">
                    <li><strong>Education:</strong> LLB, University of Dhaka</li>
                    <li><strong>Hobby:</strong> Reading, Traveling, Gardening</li>
                    <li><strong>Languages:</strong> Bangla, English</li>
                    </ul>
                </div> -->

                <!-- Location Details -->
                <div class="bg-gray-50 p-5 rounded-xl shadow-sm border border-gray-100">
                    <h3 class="text-lg font-semibold text-gray-700 border-b pb-2 mb-3">Location Details</h3>
                    <ul class="space-y-1 text-gray-700">
                    <li><strong>Division:</strong> {{ member.division?.name }}</li>
                    <li><strong>District:</strong> {{ member.district?.name }}</li>
                    <li><strong>Thana:</strong> {{ member.thana?.name }}</li>
                    <li><strong>Joining Date:</strong> {{ dayjs(member.created_at).format("DD MMM YYYY") }}</li>
                    </ul>
                </div>
                </div>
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
                    <div class="bg-blue-600 h-32 banner"></div>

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
        .print-section{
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
            float: none !important;
            overflow: visible !important;
            background: white !important;
            color: black !important;
        }

        .screen-container {
            display: none;
        }

        .print-section, .print-section * {
            visibility: visible;
        }

        .print-section {
            display: block;
            width: 100%;
            max-width: 100%;
        }

        .no-print {
            display: none !important;
        }

        .print-break-avoid {
            page-break-inside: avoid;
        }

        .profile-card {
            box-shadow: none !important;
            border: 1px solid #e5e7eb !important;
            width: 100% !important;
            max-width: 100% !important;
        }

        .banner {
            background-color: #2563eb !important;
            height: 1.2in;
        }

        .print-margin {
            margin: 0 !important;
        }

        .details-grid {
            display: grid !important;
            grid-template-columns: 1fr 1fr !important;
            gap: 2rem !important;
        }

        .text-blue-600 {
            color: #2563eb;
        }

        .bg-blue-600 {
            background-color: #2563eb !important;
        }
    }

    /* Screen styles */
    .profile-card {
        transition: all 0.3s ease;
    }

    .profile-card:hover {
        transform: translateY(-5px);
        box-shadow: 0 20px 25px -5px rgba(0, 0, 0, 0.1), 0 10px 10px -5px rgba(0, 0, 0, 0.04);
    }



</style>

