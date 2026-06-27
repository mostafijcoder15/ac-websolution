<template>
    <AppLayout :title="employee.name">
        <div class="p-6 max-w-5xl mx-auto">

            <!-- Header -->
            <div class="flex items-center justify-between mb-6">
                <div class="flex items-center gap-3">
                    <Link :href="route('hr.employee.index')"
                          class="text-gray-400 hover:text-gray-600">← Back</Link>
                    <div>
                        <h1 class="text-2xl font-bold text-gray-800">Employee Profile</h1>
                        <p class="text-sm text-gray-500">Full details of the employee</p>
                    </div>
                </div>
                <Link :href="route('hr.employee.edit', employee.id)"
                      class="flex items-center gap-2 bg-blue-900 text-white px-4 py-2 rounded-lg hover:bg-blue-800 text-sm font-medium">
                    ✏️ Edit
                </Link>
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
                        <div class="flex-1">
                            <div class="flex flex-wrap items-center gap-2">
                                <h2 class="text-xl font-bold text-gray-800">{{ employee.name }}</h2>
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
            <div class="flex gap-2 mb-5 border-b">
                <button v-for="tab in tabs" :key="tab.key"
                        @click="activeTab = tab.key"
                        class="px-4 py-2 text-sm font-medium border-b-2 transition -mb-px"
                        :class="activeTab === tab.key
                            ? 'border-blue-900 text-blue-900'
                            : 'border-transparent text-gray-500 hover:text-gray-700'">
                    {{ tab.label }}
                </button>
            </div>

            <!-- Tab: Personal -->
            <div v-if="activeTab === 'personal'" class="bg-white rounded-xl shadow-sm border p-6">
                <h3 class="text-base font-semibold text-gray-800 mb-4">Personal Information</h3>
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div class="info-row"><span class="info-label">Full Name</span><span class="info-value">{{ employee.name }}</span></div>
                    <div class="info-row"><span class="info-label">বাংলা নাম</span><span class="info-value">{{ employee.name_bn || '—' }}</span></div>
                    <div class="info-row"><span class="info-label">Father's Name</span><span class="info-value">{{ employee.father_name || '—' }}</span></div>
                    <div class="info-row"><span class="info-label">Mother's Name</span><span class="info-value">{{ employee.mother_name || '—' }}</span></div>
                    <div class="info-row"><span class="info-label">Gender</span><span class="info-value capitalize">{{ employee.gender }}</span></div>
                    <div class="info-row"><span class="info-label">Date of Birth</span><span class="info-value">{{ formatDate(employee.date_of_birth) }}</span></div>
                    <div class="info-row"><span class="info-label">NID</span><span class="info-value">{{ employee.nid || '—' }}</span></div>
                    <div class="info-row"><span class="info-label">TIN</span><span class="info-value">{{ employee.tin || '—' }}</span></div>
                    <div class="info-row"><span class="info-label">Phone</span><span class="info-value">{{ employee.phone }}</span></div>
                    <div class="info-row"><span class="info-label">Email</span><span class="info-value">{{ employee.email || '—' }}</span></div>
                    <div class="info-row"><span class="info-label">Religion</span><span class="info-value">{{ employee.religion || '—' }}</span></div>
                    <div class="info-row"><span class="info-label">Marital Status</span><span class="info-value capitalize">{{ employee.marital_status || '—' }}</span></div>
                    <div class="info-row sm:col-span-2"><span class="info-label">Present Address</span><span class="info-value">{{ employee.present_address || '—' }}</span></div>
                    <div class="info-row sm:col-span-2"><span class="info-label">Permanent Address</span><span class="info-value">{{ employee.permanent_address || '—' }}</span></div>
                </div>
            </div>

            <!-- Tab: Job -->
            <div v-if="activeTab === 'job'" class="bg-white rounded-xl shadow-sm border p-6">
                <h3 class="text-base font-semibold text-gray-800 mb-4">Job Information</h3>
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div class="info-row"><span class="info-label">Employee ID</span><span class="info-value font-mono text-blue-700">{{ employee.employee_id }}</span></div>
                    <div class="info-row"><span class="info-label">Department</span><span class="info-value">{{ employee.department?.name }}</span></div>
                    <div class="info-row"><span class="info-label">Designation</span><span class="info-value">{{ employee.designation?.name }}</span></div>
                    <div class="info-row"><span class="info-label">Employment Type</span><span class="info-value capitalize">{{ employee.employment_type?.replace('_', ' ') }}</span></div>
                    <div class="info-row"><span class="info-label">Join Date</span><span class="info-value">{{ formatDate(employee.join_date) }}</span></div>
                    <div class="info-row"><span class="info-label">Confirmation Date</span><span class="info-value">{{ formatDate(employee.confirmation_date) }}</span></div>
                    <div class="info-row"><span class="info-label">Resign Date</span><span class="info-value">{{ formatDate(employee.resign_date) }}</span></div>
                    <div class="info-row"><span class="info-label">Termination Date</span><span class="info-value">{{ formatDate(employee.termination_date) }}</span></div>
                    <div class="info-row"><span class="info-label">Status</span>
                        <span :class="{
                            'bg-green-50 text-green-700': employee.status === 'active',
                            'bg-red-50 text-red-600': employee.status === 'terminated',
                            'bg-yellow-50 text-yellow-700': employee.status === 'resigned',
                        }" class="text-xs px-2 py-0.5 rounded-full font-medium capitalize">
                            {{ employee.status }}
                        </span>
                    </div>
                </div>
            </div>

            <!-- Tab: Salary -->
            <div v-if="activeTab === 'salary'" class="bg-white rounded-xl shadow-sm border p-6">
                <h3 class="text-base font-semibold text-gray-800 mb-4">Salary Structure</h3>

                <div v-if="activeSalary" class="space-y-2">
                    <div class="flex justify-between py-2 border-b text-sm">
                        <span class="text-gray-500">Basic Salary</span>
                        <span class="font-medium">৳ {{ formatAmount(activeSalary.basic_salary) }}</span>
                    </div>
                    <div class="flex justify-between py-2 border-b text-sm">
                        <span class="text-gray-500">House Rent Allowance</span>
                        <span class="font-medium">৳ {{ formatAmount(activeSalary.house_rent_allowance) }}</span>
                    </div>
                    <div class="flex justify-between py-2 border-b text-sm">
                        <span class="text-gray-500">Medical Allowance</span>
                        <span class="font-medium">৳ {{ formatAmount(activeSalary.medical_allowance) }}</span>
                    </div>
                    <div class="flex justify-between py-2 border-b text-sm">
                        <span class="text-gray-500">Transport Allowance</span>
                        <span class="font-medium">৳ {{ formatAmount(activeSalary.transport_allowance) }}</span>
                    </div>
                    <div class="flex justify-between py-2 border-b text-sm">
                        <span class="text-gray-500">Mobile Allowance</span>
                        <span class="font-medium">৳ {{ formatAmount(activeSalary.mobile_allowance) }}</span>
                    </div>
                    <div class="flex justify-between py-2 border-b text-sm">
                        <span class="text-gray-500">Other Allowance</span>
                        <span class="font-medium">৳ {{ formatAmount(activeSalary.other_allowance) }}</span>
                    </div>
                    <div class="flex justify-between py-3 text-base font-bold text-blue-900 bg-blue-50 rounded-lg px-3 mt-2">
                        <span>Gross Salary</span>
                        <span>৳ {{ formatAmount(activeSalary.gross_salary) }}</span>
                    </div>
                    <p class="text-xs text-gray-400 mt-2">
                        Effective from: {{ formatDate(activeSalary.effective_date) }}
                    </p>
                </div>
                <p v-else class="text-gray-400 text-sm">No salary structure found.</p>
            </div>

            <!-- Tab: Bank -->
            <div v-if="activeTab === 'bank'" class="bg-white rounded-xl shadow-sm border p-6">
                <h3 class="text-base font-semibold text-gray-800 mb-4">Bank Information</h3>
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div class="info-row"><span class="info-label">Bank Name</span><span class="info-value">{{ employee.bank_name || '—' }}</span></div>
                    <div class="info-row"><span class="info-label">Branch</span><span class="info-value">{{ employee.bank_branch || '—' }}</span></div>
                    <div class="info-row"><span class="info-label">Account Number</span><span class="info-value font-mono">{{ employee.bank_account_number || '—' }}</span></div>
                    <div class="info-row"><span class="info-label">Routing Number</span><span class="info-value font-mono">{{ employee.bank_routing_number || '—' }}</span></div>
                </div>
            </div>

            <!-- Tab: Emergency -->
            <div v-if="activeTab === 'emergency'" class="bg-white rounded-xl shadow-sm border p-6">
                <h3 class="text-base font-semibold text-gray-800 mb-4">Emergency Contact</h3>
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div class="info-row"><span class="info-label">Name</span><span class="info-value">{{ employee.emergency_contact_name || '—' }}</span></div>
                    <div class="info-row"><span class="info-label">Relation</span><span class="info-value">{{ employee.emergency_contact_relation || '—' }}</span></div>
                    <div class="info-row"><span class="info-label">Phone</span><span class="info-value">{{ employee.emergency_contact_phone || '—' }}</span></div>
                </div>
            </div>

        </div>
    </AppLayout>
</template>

<script setup>
import { ref, computed } from 'vue'
import { Link } from '@inertiajs/vue3'
import AppLayout from '@/Layouts/AppLayout.vue'

const props = defineProps({
    employee: Object,
})

const activeTab = ref('personal')

const tabs = [
    { key: 'personal',  label: 'Personal' },
    { key: 'job',       label: 'Job Info' },
    { key: 'salary',    label: 'Salary' },
    { key: 'bank',      label: 'Bank' },
    { key: 'emergency', label: 'Emergency' },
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

