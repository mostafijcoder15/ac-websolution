<script setup lang="ts">
    import { ref, computed } from 'vue'
    import { Link, Head } from '@inertiajs/vue3'
    import AppLayout from '@/layouts/AppLayout.vue';
    import { type BreadcrumbItem } from '@/types';

    const breadcrumbs: BreadcrumbItem[] = [
        {
            title: 'Employee Profile',
            href: route('hr.employee.index'),
        },
    ];

    const props = defineProps({
        employee: Object,
    })

    const activeTab = ref('personal')



    const tabs = [
        { key: 'personal',  label: 'Personal',  icon: '👤' },
        { key: 'job',       label: 'Job',       icon: '💼' },
        { key: 'salary',    label: 'Salary',    icon: '💰' },
        { key: 'bank',      label: 'Bank',      icon: '🏦' },
        { key: 'emergency', label: 'Emergency', icon: '🚑' },
    ]

    const activeSalary = computed(() =>
        props.employee.salary_structures?.find(s => s.is_active) ?? null
    )

    const experience = computed(() => {
        if (!props.employee.join_date) return '—'
        const join = new Date(props.employee.join_date)
        const now  = new Date()
        const years  = now.getFullYear() - join.getFullYear()
        const months = now.getMonth() - join.getMonth()
        const total  = years * 12 + months
        const y = Math.floor(total / 12)
        const m = total % 12
        return y > 0 ? `${y}y ${m}m` : `${m} months`
    })

    function formatDate(date) {
        if (!date) return '—'
        return new Date(date).toLocaleDateString('en-BD', {
            day: '2-digit', month: 'short', year: 'numeric'
        })
    }

    function formatAmount(val) {
        return Number(val || 0).toLocaleString('en-BD', { minimumFractionDigits: 2 })
    }
</script>

<template>
    <Head title="Employee Profile" />
    <AppLayout :breadcrumbs="breadcrumbs">
        <div class="flex h-full flex-1 flex-col gap-4 overflow-x-auto rounded-xl p-4">

            <!-- Header -->
            <div class="flex items-center justify-between mb-6">
                <!-- Left Side -->
                <div>
                    <h1 class="text-2xl font-bold text-gray-800">Employee Profile</h1>
                    <p class="text-sm text-gray-500">Full details of the employee</p>
                </div>

                <!-- Right Side -->
                <div class="flex items-center gap-3">
                    <Link :href="route('hr.employee.index')">
                        <button
                            class="px-4 py-2 bg-red-600 text-white rounded-lg shadow hover:bg-blue-900 transition duration-200">
                            ← Back
                        </button>
                    </Link>

                    <Link :href="route('hr.employee.edit', employee.id)">
                        <button
                            class="px-4 py-2 bg-blue-900 text-white rounded-lg shadow hover:bg-blue-800 transition duration-200">
                             Edit
                        </button>
                    </Link>
                </div>
            </div>

            <!-- Profile Card -->
            <div class="bg-white rounded-xl shadow-sm border overflow-hidden mb-5">
                <div class="bg-gradient-to-r from-blue-900 to-blue-700 h-24"></div>
                <div class="px-6 pb-6">
                    <div class="flex flex-col sm:flex-row items-start sm:items-end gap-4 -mt-10 mb-5">
                        <!-- Photo -->
                        <div class="w-20 h-20 rounded-full border-4 border-white bg-white overflow-hidden shadow">
                            <img v-if="employee.photo"
                                 :src="'/storage/' + employee.photo"
                                 class="w-full h-full object-cover" />
                            <div v-else
                                 class="w-full h-full bg-blue-100 flex items-center justify-center text-2xl font-bold text-blue-700">
                                {{ employee.name.charAt(0) }}
                            </div>
                        </div>
                        <!-- Basic Info -->
                        <div class="flex-5">
                            <div class="flex flex-wrap items-center gap-2">
                                <h2 class="text-xl font-bold text-blue-300">{{ employee.name }}</h2>
                                <span class="bg-blue-50 text-blue-700 text-xs font-mono px-2 py-0.5 rounded">
                                    {{ employee.employee_id }}
                                </span>
                                <span
                                    :class="{
                                        'bg-green-50 text-green-700': employee.status === 'active',
                                        'bg-red-50 text-red-600': employee.status === 'terminated',
                                        'bg-yellow-50 text-yellow-700': employee.status === 'resigned',
                                        'bg-gray-100 text-gray-500': employee.status === 'inactive',
                                    }"
                                    class="text-xs px-2 py-0.5 rounded-full font-medium capitalize"
                                >
                                    {{ employee.status }}
                                </span>
                            </div>
                            <p class="text-sm text-gray-500 mt-0.5">
                                {{ employee.designation?.name }} —
                                {{ employee.department?.name }}
                            </p>
                            <p class="text-sm text-gray-400">
                                {{ employee.phone }}
                                <span v-if="employee.email"> · {{ employee.email }}</span>
                            </p>
                        </div>
                        <!-- Employment Type -->
                        <span class="bg-purple-50 text-purple-700 text-xs px-3 py-1 rounded-full capitalize font-medium">
                            {{ employee.employment_type?.replace('_', ' ') }}
                        </span>
                    </div>

                    <!-- Quick Stats -->
                    <div class="grid grid-cols-2 sm:grid-cols-4 gap-4 bg-gray-50 rounded-xl p-4">
                        <div class="text-center">
                            <p class="text-xs text-gray-400 mb-0.5">Join Date</p>
                            <p class="text-sm font-semibold text-gray-700">{{ formatDate(employee.join_date) }}</p>
                        </div>
                        <div class="text-center">
                            <p class="text-xs text-gray-400 mb-0.5">Experience</p>
                            <p class="text-sm font-semibold text-gray-700">{{ experience }}</p>
                        </div>
                        <div class="text-center">
                            <p class="text-xs text-gray-400 mb-0.5">Gross Salary</p>
                            <p class="text-sm font-semibold text-blue-700">
                                ৳ {{ formatAmount(activeSalary?.gross_salary) }}
                            </p>
                        </div>
                        <div class="text-center">
                            <p class="text-xs text-gray-400 mb-0.5">Basic Salary</p>
                            <p class="text-sm font-semibold text-gray-700">
                                ৳ {{ formatAmount(activeSalary?.basic_salary) }}
                            </p>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Tabs -->
            <!-- <div class="flex gap-2 mb-5 border-b">
                <button v-for="tab in tabs" :key="tab.key"
                        @click="activeTab = tab.key"
                        class="px-4 py-2 text-sm font-medium border-b-2 transition -mb-px"
                        :class="activeTab === tab.key
                            ? 'border-blue-900 text-blue-900'
                            : 'border-transparent text-gray-500 hover:text-gray-700'">
                    {{ tab.label }}
                </button>
            </div> -->

            <div class="mb-6 rounded-xl bg-white shadow-sm">
                <nav class="flex flex-wrap">

                    <button
                        v-for="tab in tabs"
                        :key="tab.key"
                        @click="activeTab = tab.key"
                        class="relative px-6 py-4 text-sm font-medium transition-all duration-200"
                        :class="activeTab === tab.key
                            ? 'text-blue-900'
                            : 'text-gray-500 hover:text-blue-900'"
                    >
                        {{ tab.label }}

                        <span
                            v-if="activeTab === tab.key"
                            class="absolute left-0 bottom-0 h-1 w-full rounded-full bg-blue-900"
                        ></span>
                    </button>

                </nav>
            </div>

            <!-- Tab: Personal -->
            <div v-if="activeTab === 'personal'" class="bg-white rounded-xl shadow-sm border p-6">
                <h3 class="text-lg font-semibold text-gray-800 mb-5">Personal Information</h3>

                <div class="grid grid-cols-1 md:grid-cols-2 gap-x-8 gap-y-3">

                    <div class="grid grid-cols-[160px_15px_1fr] items-start">
                        <span class="font-semibold text-gray-700">Full Name</span>
                        <span>:</span>
                        <span class="text-gray-900">{{ employee.name }}</span>
                    </div>

                    <div class="grid grid-cols-[160px_15px_1fr] items-start">
                        <span class="font-semibold text-gray-700">Father's Name</span>
                        <span>:</span>
                        <span class="text-gray-900">{{ employee.father_name || '—' }}</span>
                    </div>

                    <div class="grid grid-cols-[160px_15px_1fr] items-start">
                        <span class="font-semibold text-gray-700">Mother's Name</span>
                        <span>:</span>
                        <span class="text-gray-900">{{ employee.mother_name || '—' }}</span>
                    </div>

                    <div class="grid grid-cols-[160px_15px_1fr] items-start">
                        <span class="font-semibold text-gray-700">Gender</span>
                        <span>:</span>
                        <span class="text-gray-900 capitalize">{{ employee.gender }}</span>
                    </div>

                    <div class="grid grid-cols-[160px_15px_1fr] items-start">
                        <span class="font-semibold text-gray-700">Date of Birth</span>
                        <span>:</span>
                        <span class="text-gray-900">{{ formatDate(employee.date_of_birth) }}</span>
                    </div>

                    <div class="grid grid-cols-[160px_15px_1fr] items-start">
                        <span class="font-semibold text-gray-700">NID</span>
                        <span>:</span>
                        <span class="text-gray-900">{{ employee.nid || '—' }}</span>
                    </div>

                    <div class="grid grid-cols-[160px_15px_1fr] items-start">
                        <span class="font-semibold text-gray-700">Phone</span>
                        <span>:</span>
                        <span class="text-gray-900">{{ employee.phone }}</span>
                    </div>

                    <div class="grid grid-cols-[160px_15px_1fr] items-start">
                        <span class="font-semibold text-gray-700">Email</span>
                        <span>:</span>
                        <span class="text-gray-900">{{ employee.email || '—' }}</span>
                    </div>

                    <!-- Full width -->
                    <div class="md:col-span-2 grid grid-cols-[160px_15px_1fr] items-start">
                        <span class="font-semibold text-gray-700">Present Address</span>
                        <span>:</span>
                        <span class="text-gray-900">{{ employee.present_address || '—' }}</span>
                    </div>

                    <div class="md:col-span-2 grid grid-cols-[160px_15px_1fr] items-start">
                        <span class="font-semibold text-gray-700">Permanent Address</span>
                        <span>:</span>
                        <span class="text-gray-900">{{ employee.permanent_address || '—' }}</span>
                    </div>

                </div>
            </div>

            <!-- Tab: Job -->
            <div v-if="activeTab === 'job'" class="bg-white rounded-xl shadow-sm border p-6">
                <h3 class="text-lg font-semibold text-gray-800 mb-5">Job Information</h3>

                <div class="grid grid-cols-1 md:grid-cols-2 gap-x-8 gap-y-3">

                    <div class="grid grid-cols-[160px_15px_1fr] items-start">
                        <span class="font-semibold text-gray-700">Employee ID</span>
                        <span>:</span>
                        <span class="font-mono text-blue-700">{{ employee.employee_id }}</span>
                    </div>

                    <div class="grid grid-cols-[160px_15px_1fr] items-start">
                        <span class="font-semibold text-gray-700">Department</span>
                        <span>:</span>
                        <span class="text-gray-900">{{ employee.department?.name || '—' }}</span>
                    </div>

                    <div class="grid grid-cols-[160px_15px_1fr] items-start">
                        <span class="font-semibold text-gray-700">Designation</span>
                        <span>:</span>
                        <span class="text-gray-900">{{ employee.designation?.name || '—' }}</span>
                    </div>

                    <div class="grid grid-cols-[160px_15px_1fr] items-start">
                        <span class="font-semibold text-gray-700">Employment Type</span>
                        <span>:</span>
                        <span class="text-gray-900 capitalize">
                            {{ employee.employment_type?.replace('_', ' ') || '—' }}
                        </span>
                    </div>

                    <div class="grid grid-cols-[160px_15px_1fr] items-start">
                        <span class="font-semibold text-gray-700">Join Date</span>
                        <span>:</span>
                        <span class="text-gray-900">{{ formatDate(employee.join_date) }}</span>
                    </div>

                    <div class="grid grid-cols-[160px_15px_1fr] items-start">
                        <span class="font-semibold text-gray-700">Confirmation Date</span>
                        <span>:</span>
                        <span class="text-gray-900">{{ formatDate(employee.confirmation_date) }}</span>
                    </div>

                    <div class="grid grid-cols-[160px_15px_1fr] items-start">
                        <span class="font-semibold text-gray-700">Resign Date</span>
                        <span>:</span>
                        <span class="text-gray-900">{{ formatDate(employee.resign_date) }}</span>
                    </div>

                    <div class="grid grid-cols-[160px_15px_1fr] items-start">
                        <span class="font-semibold text-gray-700">Termination Date</span>
                        <span>:</span>
                        <span class="text-gray-900">{{ formatDate(employee.termination_date) }}</span>
                    </div>

                    <div class="grid grid-cols-[160px_15px_1fr] items-center">
                        <span class="font-semibold text-gray-700">Status</span>
                        <span>:</span>

                        <span>
                            <span
                                :class="{
                                    'bg-green-100 text-green-700': employee.status === 'active',
                                    'bg-red-100 text-red-700': employee.status === 'terminated',
                                    'bg-yellow-100 text-yellow-700': employee.status === 'resigned',
                                }"
                                class="inline-flex px-3 py-1 rounded-full text-xs font-semibold capitalize"
                            >
                                {{ employee.status }}
                            </span>
                        </span>
                    </div>

                </div>
            </div>

            <!-- Tab: Salary -->
            <div v-if="activeTab === 'salary'" class="bg-white rounded-xl shadow-sm border p-6">
                <h3 class="text-lg font-semibold text-gray-800 mb-5">Salary Structure</h3>

                <div v-if="activeSalary">

                    <div class="overflow-hidden rounded-lg border border-gray-200">
                        <table class="w-full text-sm">
                            <tbody class="divide-y divide-gray-200">

                                <tr>
                                    <td class="w-2/3 px-4 py-3 font-medium text-gray-700">Basic Salary</td>
                                    <td class="w-1/3 px-4 py-3 text-right font-semibold text-gray-700">
                                        ৳ {{ formatAmount(activeSalary.basic_salary) }}
                                    </td>
                                </tr>

                                <tr>
                                    <td class="px-4 py-3 font-medium text-gray-700">House Rent Allowance</td>
                                    <td class="px-4 py-3 text-right text-gray-700">
                                        ৳ {{ formatAmount(activeSalary.house_rent_allowance) }}
                                    </td>
                                </tr>

                                <tr>
                                    <td class="px-4 py-3 font-medium text-gray-700">Medical Allowance</td>
                                    <td class="px-4 py-3 text-right text-gray-700">
                                        ৳ {{ formatAmount(activeSalary.medical_allowance) }}
                                    </td>
                                </tr>

                                <tr>
                                    <td class="px-4 py-3 font-medium text-gray-700">Transport Allowance</td>
                                    <td class="px-4 py-3 text-right text-gray-700">
                                        ৳ {{ formatAmount(activeSalary.transport_allowance) }}
                                    </td>
                                </tr>

                                <tr>
                                    <td class="px-4 py-3 font-medium text-gray-700">Mobile Allowance</td>
                                    <td class="px-4 py-3 text-right text-gray-700">
                                        ৳ {{ formatAmount(activeSalary.mobile_allowance) }}
                                    </td>
                                </tr>

                                <tr>
                                    <td class="px-4 py-3 font-medium text-gray-700">Other Allowance</td>
                                    <td class="px-4 py-3 text-right text-gray-700">
                                        ৳ {{ formatAmount(activeSalary.other_allowance) }}
                                    </td>
                                </tr>

                                <tr class="bg-blue-50">
                                    <td class="px-4 py-4 text-base font-bold text-blue-900">
                                        Gross Salary
                                    </td>
                                    <td class="px-4 py-4 text-right text-lg font-bold text-blue-900">
                                        ৳ {{ formatAmount(activeSalary.gross_salary) }}
                                    </td>
                                </tr>

                            </tbody>
                        </table>
                    </div>

                    <div class="mt-4 flex justify-between items-center text-sm">
                        <span class="text-gray-500">Effective From</span>
                        <span class="font-medium text-gray-800">
                            {{ formatDate(activeSalary.effective_date) }}
                        </span>
                    </div>

                </div>

                <div v-else class="text-center py-10 text-gray-400">
                    No salary structure found.
                </div>
            </div>

            <!-- Tab: Bank -->
            <div v-if="activeTab === 'bank'" class="bg-white rounded-xl shadow-sm border p-6">
                <h3 class="text-lg font-semibold text-gray-800 mb-5">Bank Information</h3>

                <div class="grid grid-cols-1 md:grid-cols-2 gap-x-8 gap-y-3">

                    <div class="grid grid-cols-[160px_15px_1fr] items-start">
                        <span class="font-semibold text-gray-700">Bank Name</span>
                        <span>:</span>
                        <span class="text-gray-900">
                            {{ employee.bank_name || '—' }}
                        </span>
                    </div>

                    <div class="grid grid-cols-[160px_15px_1fr] items-start">
                        <span class="font-semibold text-gray-700">Branch</span>
                        <span>:</span>
                        <span class="text-gray-900">
                            {{ employee.bank_branch || '—' }}
                        </span>
                    </div>

                    <div class="grid grid-cols-[160px_15px_1fr] items-start">
                        <span class="font-semibold text-gray-700">Account Number</span>
                        <span>:</span>
                        <span class="font-mono text-gray-900">
                            {{ employee.bank_account_number || '—' }}
                        </span>
                    </div>

                    <div class="grid grid-cols-[160px_15px_1fr] items-start">
                        <span class="font-semibold text-gray-700">Routing Number</span>
                        <span>:</span>
                        <span class="font-mono text-gray-900">
                            {{ employee.bank_routing_number || '—' }}
                        </span>
                    </div>

                </div>
            </div>

            <!-- Tab: Emergency -->
            <div v-if="activeTab === 'emergency'" class="bg-white rounded-xl shadow-sm border p-6">
                <h3 class="text-lg font-semibold text-gray-800 mb-5">Emergency Contact</h3>

                <div class="grid grid-cols-1 md:grid-cols-2 gap-x-8 gap-y-3">

                    <div class="grid grid-cols-[160px_15px_1fr] items-start">
                        <span class="font-semibold text-gray-700">Name</span>
                        <span>:</span>
                        <span class="text-gray-900">
                            {{ employee.emergency_contact_name || '—' }}
                        </span>
                    </div>

                    <div class="grid grid-cols-[160px_15px_1fr] items-start">
                        <span class="font-semibold text-gray-700">Relation</span>
                        <span>:</span>
                        <span class="text-gray-900">
                            {{ employee.emergency_contact_relation || '—' }}
                        </span>
                    </div>

                    <div class="grid grid-cols-[160px_15px_1fr] items-start">
                        <span class="font-semibold text-gray-700">Phone</span>
                        <span>:</span>
                        <span class="text-gray-900">
                            {{ employee.emergency_contact_phone || '—' }}
                        </span>
                    </div>

                </div>
            </div>

        </div>
    </AppLayout>
</template>



