<script setup lang="ts">
import AppLayout from '@/layouts/AppLayout.vue';
import { Button } from '@/components/ui/button';
import {  Head, useForm, Link } from '@inertiajs/vue3';
import { LoaderCircle } from 'lucide-vue-next';
import { type BreadcrumbItem } from '@/types';
import {  ref, computed, onMounted} from 'vue';
import flatpickr from 'flatpickr';


// import axios from 'axios';
import { toast } from 'vue3-toastify'


const breadcrumbs: BreadcrumbItem[] = [
    {
        title: 'Edit Employee',
        href: route('hr.employee.index'),
    },
];

const props = defineProps({
    employee:      Object,
    departments:   Array,
    designations:  Array,
    salary_grades: Array,
})

//console.log(props.employee)

const currentStep  = ref(0)
const photoPreview = ref(null)
const dobRef          = ref(null)
const joinDateRef     = ref(null)
const confirmDateRef  = ref(null)
const resignDateRef   = ref(null)
const terminationDateRef = ref(null)

let fpDob         = null
let fpJoin        = null
let fpConfirm     = null
let fpResign      = null
let fpTermination = null

const steps = ['Personal Info', 'Job Info', 'Salary', 'Bank Info', 'Emergency']

const activeSalary = props.employee.salary_structures?.[0] ?? {}

const form = useForm({
    // Personal
    name:              props.employee.name,
    name_bn:           props.employee.name_bn ?? '',
    father_name:       props.employee.father_name ?? '',
    mother_name:       props.employee.mother_name ?? '',
    gender:            props.employee.gender,
    date_of_birth:
        props.employee?.date_of_birth
            ? toInputDate(props.employee.date_of_birth)
            : '',

    join_date:
        props.employee?.join_date
            ? toInputDate(props.employee.join_date)
            : '',

    confirmation_date:
        props.employee?.confirmation_date
            ? toInputDate(props.employee.confirmation_date)
            : '',

    resign_date:
        props.employee?.resign_date
            ? toInputDate(props.employee.resign_date)
            : '',

    termination_date:
        props.employee?.termination_date
            ? toInputDate(props.employee.termination_date)
            : '',
    nid:               props.employee.nid ?? '',
    tin:               props.employee.tin ?? '',
    phone:             props.employee.phone,
    email:             props.employee.email ?? '',
    religion:          props.employee.religion ?? '',
    marital_status:    props.employee.marital_status ?? '',
    present_address:   props.employee.present_address ?? '',
    permanent_address: props.employee.permanent_address ?? '',
    status:            props.employee.status,
    photo:             null,
    // Job
    department_id:     props.employee.department_id,
    designation_id:    props.employee.designation_id,
    salary_grade_id:   props.employee.salary_grade_id ?? '',
    employment_type:   props.employee.employment_type,
    // Salary
    basic_salary:         Number(activeSalary.basic_salary         ?? 0),
    house_rent_allowance: Number(activeSalary.house_rent_allowance ?? 0),
    medical_allowance:    Number(activeSalary.medical_allowance    ?? 0),
    transport_allowance:  Number(activeSalary.transport_allowance  ?? 0),
    mobile_allowance:     Number(activeSalary.mobile_allowance     ?? 0),
    other_allowance:      Number(activeSalary.other_allowance      ?? 0),
    // Bank
    bank_name:             props.employee.bank_name ?? '',
    bank_branch:           props.employee.bank_branch ?? '',
    bank_account_number:   props.employee.bank_account_number ?? '',
    bank_routing_number:   props.employee.bank_routing_number ?? '',
    // Emergency
    emergency_contact_name:     props.employee.emergency_contact_name ?? '',
    emergency_contact_phone:    props.employee.emergency_contact_phone ?? '',
    emergency_contact_relation: props.employee.emergency_contact_relation ?? '',
})

const filteredDesignations = computed(() =>
    props.designations.filter(d => !form.department_id || d.department_id == form.department_id)
)

const grossSalary = computed(() =>
    (form.basic_salary || 0) +
    (form.house_rent_allowance || 0) +
    (form.medical_allowance || 0) +
    (form.transport_allowance || 0) +
    (form.mobile_allowance || 0) +
    (form.other_allowance || 0)
)

function applyGrade() {
    const grade = props.salary_grades.find(g => g.id == form.salary_grade_id)
    if (!grade) return
    form.basic_salary         = parseFloat(grade.min_basic)
    form.house_rent_allowance = parseFloat(grade.min_basic) * (grade.hra_percent / 100)
    form.medical_allowance    = parseFloat(grade.medical_allowance)
    form.transport_allowance  = parseFloat(grade.transport_allowance)
    form.mobile_allowance     = parseFloat(grade.mobile_allowance)
}

function onPhotoChange(e) {
    const file = e.target.files[0]
    if (!file) return
    form.photo = file
    photoPreview.value = URL.createObjectURL(file)
}

function formatAmount(val) {
    return Number(val || 0).toLocaleString('en-BD', { minimumFractionDigits: 2 })
}

// Date convert helper
function toInputDate(date) {
    if (!date) return ''

    return date.split('T')[0]
}

// Flatpickr config
const fpConfig = (field, defaultDate = '') => ({
    dateFormat: "Y-m-d",      // value stored in form
    altInput: true,
    altFormat: "d-m-Y",       // displayed to user
    allowInput: true,
    defaultDate,

    onChange(selectedDates, dateStr) {
        form[field] = dateStr
    }
})

onMounted(() => {

    fpDob = flatpickr(
        dobRef.value,
        fpConfig("date_of_birth", form.date_of_birth)
    )

    fpJoin = flatpickr(
        joinDateRef.value,
        fpConfig("join_date", form.join_date)
    )

    fpConfirm = flatpickr(
        confirmDateRef.value,
        fpConfig("confirmation_date", form.confirmation_date)
    )

    fpResign = flatpickr(
        resignDateRef.value,
        fpConfig("resign_date", form.resign_date)
    )

    fpTermination = flatpickr(
        terminationDateRef.value,
        fpConfig("termination_date", form.termination_date)
    )

})


let shownOnce = false
const submit = () => {

    form.put(route('hr.employee.update', props.employee.id), {
        preserveScroll: true,

        onError: () => {
            if (!shownOnce) {
                toast.error('Please fix the highlighted errors')
                shownOnce = true
            }
        },
        onSuccess: () => {
            toast.success('Employee updated successfully')
            router.get(route('hr.employee.index'))
        },
    })
}




</script>

<template>
    <Head title="Edit Employee"/>
    <AppLayout :breadcrumbs="breadcrumbs">
        <!-- <AuthBase title="Create an account" description="Enter your details below to create your account"> -->
        <div class="flex h-full flex-1 flex-col gap-4 overflow-x-auto rounded-xl p-4">
            <div class="flex items-start justify-between mb-6">
                <div>
                    <h1 class="text-2xl font-bold text-gray-800">
                        Edit Employee
                    </h1>

                    <p class="text-sm text-gray-500">
                        <span class="font-mono text-blue-700">
                            {{ employee.employee_id }}
                        </span>
                        — {{ employee.name }}
                    </p>
                </div>

                <Link :href="route('hr.employee.index')">
                    <button
                        class="px-5 py-2 bg-red-600 text-white rounded-lg shadow hover:bg-blue-900 transition"
                    >
                        Back
                    </button>
                </Link>
            </div>

            <div class="overflow-x-auto rounded-xl border border-gray-200 bg-blue-30 shadow-sm p-6">
                <!-- Step Indicators -->
                <div class="flex items-center gap-2 mb-8">
                    <template v-for="(step, index) in steps" :key="index">
                        <div class="flex items-center gap-2">
                            <div
                                class="w-8 h-8 rounded-full flex items-center justify-center text-sm font-semibold transition-all cursor-pointer"
                                :class="currentStep === index
                                    ? 'bg-blue-900 text-white'
                                    : 'bg-gray-100 text-gray-500 hover:bg-gray-200'"
                                @click="currentStep = index"
                            >
                                {{ index + 1 }}
                            </div>
                            <span class="text-xs font-medium hidden sm:block"
                                :class="currentStep === index ? 'text-blue-900' : 'text-gray-400'">
                                {{ step }}
                            </span>
                        </div>
                        <div v-if="index < steps.length - 1"
                            class="flex-1 h-0.5 mx-1 bg-gray-200" />
                    </template>
                </div>

                <form
                    :form="form"
                    @submit.prevent="submit"
                    class="space-y-6"
                >

                    <!-- Step 1: Personal Info -->
                    <div v-show="currentStep === 0">
                        <h2 class="text-lg font-semibold text-gray-800 mb-5">Personal Information</h2>
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-6">

                            <!-- Photo -->
                            <div class="md:col-span-2 flex items-center gap-6">
                                <div class="w-20 h-20 rounded-full bg-gray-100 overflow-hidden border-2 border-blue-100 flex items-center justify-center">
                                    <img v-if="photoPreview" :src="photoPreview" class="w-full h-full object-cover" />
                                    <img v-else-if="employee.photo" :src="'/storage/' + employee.photo" class="w-full h-full object-cover" />
                                    <span v-else class="text-3xl text-gray-300">👤</span>
                                </div>
                                <div>
                                    <label class="block text-sm font-medium text-gray-700 mb-1">Photo</label>
                                    <input type="file" accept="image/*" @change="onPhotoChange"
                                        class="text-sm text-gray-500 file:mr-3 file:py-1.5 file:px-3 file:rounded file:border-0 file:text-sm file:bg-blue-50 file:text-blue-700 hover:file:bg-blue-100" />
                                    <p class="text-xs text-gray-400 mt-1">JPG, PNG max 2MB</p>
                                </div>
                            </div>

                            <div>
                                <label class="text-indigo-900 font-medium">Full Name <span class="text-red-500">*</span></label>
                                <input v-model="form.name" type="text" class="w-full rounded-md border border-indigo-200 bg-gray-100 px-3 py-2
                                    text-sm text-gray-900 cursor-not-allowed"
                                    :class="form.errors.name ? 'border-red-400' : ''" />
                                <p v-if="form.errors.name" class="form-error">{{ form.errors.name }}</p>
                            </div>

                            <div>
                                <label class="text-indigo-900 font-medium">Father's Name</label>
                                <input v-model="form.father_name" type="text" class="w-full rounded-md border border-indigo-200 bg-gray-100 px-3 py-2
                                    text-sm text-gray-900 cursor-not-allowed" />
                            </div>

                            <div>
                                <label class="text-indigo-900 font-medium">Mother's Name</label>
                                <input v-model="form.mother_name" type="text" class="w-full rounded-md border border-indigo-200 bg-gray-100 px-3 py-2
                                    text-sm text-gray-900 cursor-not-allowed" />
                            </div>

                            <div>
                                <label class="text-indigo-900 font-medium">Gender <span class="text-red-500">*</span></label>
                                <select v-model="form.gender" class="w-full rounded-md border border-indigo-200 bg-gray-100 px-3 py-2
                                    text-sm text-gray-900 cursor-not-allowed"
                                        :class="form.errors.gender ? 'border-red-400' : ''">
                                    <option value="">— Select —</option>
                                    <option value="male">Male</option>
                                    <option value="female">Female</option>
                                    <option value="other">Other</option>
                                </select>
                                <p v-if="form.errors.gender" class="form-error">{{ form.errors.gender }}</p>
                            </div>

                            <div>
                                <label class="text-indigo-900 font-medium">Date of Birth <span class="text-red-500">*</span></label>
                                <input ref="dobRef"
                                    type="text"
                                    class="w-full rounded-md border border-indigo-200 bg-white px-3 py-2
                                    text-sm text-gray-900 focus:border-indigo-500 focus:ring-1 focus:ring-indigo-500"
                                    placeholder="DD-MM-YYYY"
                                    :class="form.errors.date_of_birth ? 'border-red-400' : ''" />
                                <p v-if="form.errors.date_of_birth" class="form-error">{{ form.errors.date_of_birth }}</p>
                            </div>

                            <div>
                                <label class="text-indigo-900 font-medium">NID Number</label>
                                <input v-model="form.nid" type="text" class="w-full rounded-md border border-indigo-200 bg-gray-100 px-3 py-2
                                    text-sm text-gray-900 cursor-not-allowed" />
                                <p v-if="form.errors.nid" class="form-error">{{ form.errors.nid }}</p>
                            </div>

                            <div>
                                <label class="text-indigo-900 font-medium">TIN Number</label>
                                <input v-model="form.tin" type="text" class="w-full rounded-md border border-indigo-200 bg-gray-100 px-3 py-2
                                    text-sm text-gray-900 cursor-not-allowed" />
                            </div>

                            <div>
                                <label class="text-indigo-900 font-medium">Phone <span class="text-red-500">*</span></label>
                                <input v-model="form.phone" type="text" class="w-full rounded-md border border-indigo-200 bg-gray-100 px-3 py-2
                                    text-sm text-gray-900 cursor-not-allowed"
                                    :class="form.errors.phone ? 'border-red-400' : ''" />
                                <p v-if="form.errors.phone" class="form-error">{{ form.errors.phone }}</p>
                            </div>

                            <div>
                                <label class="text-indigo-900 font-medium">Email</label>
                                <input v-model="form.email" type="email" class="w-full rounded-md border border-indigo-200 bg-gray-100 px-3 py-2
                                    text-sm text-gray-900 cursor-not-allowed" />
                                <p v-if="form.errors.email" class="form-error">{{ form.errors.email }}</p>
                            </div>

                            <div>
                                <label class="text-indigo-900 font-medium">Religion</label>
                                <select v-model="form.religion" class="w-full rounded-md border border-indigo-200 bg-gray-100 px-3 py-2
                                    text-sm text-gray-900 cursor-not-allowed">
                                    <option value="">— Select —</option>
                                    <option value="Islam">Islam</option>
                                    <option value="Hindu">Hindu</option>
                                    <option value="Christian">Christian</option>
                                    <option value="Buddhist">Buddhist</option>
                                    <option value="Other">Other</option>
                                </select>
                            </div>

                            <div>
                                <label class="text-indigo-900 font-medium">Marital Status</label>
                                <select v-model="form.marital_status" class="w-full rounded-md border border-indigo-200 bg-gray-100 px-3 py-2
                                    text-sm text-gray-900 cursor-not-allowed">
                                    <option value="">— Select —</option>
                                    <option value="single">Single</option>
                                    <option value="married">Married</option>
                                    <option value="divorced">Divorced</option>
                                    <option value="widowed">Widowed</option>
                                </select>
                            </div>

                            <div>
                                <label class="text-indigo-900 font-medium">Status</label>
                                <select v-model="form.status" class="w-full rounded-md border border-indigo-200 bg-gray-100 px-3 py-2
                                    text-sm text-gray-900 cursor-not-allowed">
                                    <option value="active">Active</option>
                                    <option value="inactive">Inactive</option>
                                    <option value="resigned">Resigned</option>
                                    <option value="terminated">Terminated</option>
                                    <option value="retired">Retired</option>
                                </select>
                            </div>

                            <div class="md:col-span-2">
                                <label class="text-indigo-900 font-medium">Present Address</label>
                                <textarea v-model="form.present_address" class="w-full rounded-md border border-indigo-200 bg-gray-100 px-3 py-2
                                    text-sm text-gray-900 cursor-not-allowed" rows="2"></textarea>
                            </div>

                            <div class="md:col-span-2">
                                <div class="flex items-center justify-between mb-1">
                                    <label class="text-indigo-900 font-medium mb-0">Permanent Address</label>
                                    <button type="button" @click="form.permanent_address = form.present_address"
                                            class="text-xs text-blue-600 hover:underline">
                                        Same as present
                                    </button>
                                </div>
                                <textarea v-model="form.permanent_address" class="w-full rounded-md border border-indigo-200 bg-gray-100 px-3 py-2
                                    text-sm text-gray-900 cursor-not-allowed" rows="2"></textarea>
                            </div>

                        </div>
                    </div>

                    <!-- Step 2: Job Info -->
                    <div v-show="currentStep === 1">
                        <h2 class="text-lg font-semibold text-gray-800 mb-5">Job Information</h2>
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-5">

                            <div>
                                <label class="text-indigo-900 font-medium">Department <span class="text-red-500">*</span></label>
                                <select v-model="form.department_id" class="w-full rounded-md border border-indigo-200 bg-gray-100 px-3 py-2
                                    text-sm text-gray-900 cursor-not-allowed"
                                        :class="form.errors.department_id ? 'border-red-400' : ''"
                                        @change="form.designation_id = ''">
                                    <option value="">— Select Department —</option>
                                    <option v-for="dept in departments" :key="dept.id" :value="dept.id">
                                        {{ dept.name }}
                                    </option>
                                </select>
                                <p v-if="form.errors.department_id" class="form-error">{{ form.errors.department_id }}</p>
                            </div>

                            <div>
                                <label class="text-indigo-900 font-medium">Designation <span class="text-red-500">*</span></label>
                                <select v-model="form.designation_id" class="w-full rounded-md border border-indigo-200 bg-gray-100 px-3 py-2
                                    text-sm text-gray-900 cursor-not-allowed"
                                        :class="form.errors.designation_id ? 'border-red-400' : ''">
                                    <option value="">— Select Designation —</option>
                                    <option v-for="desig in filteredDesignations" :key="desig.id" :value="desig.id">
                                        {{ desig.name }}
                                    </option>
                                </select>
                                <p v-if="form.errors.designation_id" class="form-error">{{ form.errors.designation_id }}</p>
                            </div>

                            <div>
                                <label class="text-indigo-900 font-medium">Employment Type <span class="text-red-500">*</span></label>
                                <select v-model="form.employment_type" class="w-full rounded-md border border-indigo-200 bg-gray-100 px-3 py-2
                                    text-sm text-gray-900 cursor-not-allowed"
                                        :class="form.errors.employment_type ? 'border-red-400' : ''">
                                    <option value="">— Select Type —</option>
                                    <option value="permanent">Permanent</option>
                                    <option value="contractual">Contractual</option>
                                    <option value="part_time">Part Time</option>
                                    <option value="probation">Probation</option>
                                    <option value="intern">Intern</option>
                                </select>
                                <p v-if="form.errors.employment_type" class="form-error">{{ form.errors.employment_type }}</p>
                            </div>

                            <div>
                                <label class="text-indigo-900 font-medium">Salary Grade</label>
                                <select v-model="form.salary_grade_id" class="w-full rounded-md border border-indigo-200 bg-gray-100 px-3 py-2
                                    text-sm text-gray-900 cursor-not-allowed" @change="applyGrade">
                                    <option value="">— Select Grade —</option>
                                    <option v-for="grade in salary_grades" :key="grade.id" :value="grade.id">
                                        {{ grade.name }} ({{ grade.min_basic }} - {{ grade.max_basic }})
                                    </option>
                                </select>
                            </div>

                            <div>
                                <label class="text-indigo-900 font-medium">Join Date <span class="text-red-500">*</span></label>
                                <input ref="joinDateRef"
                                type="text"
                                placeholder="DD-MM-YYYY"
                                class="w-full rounded-md border border-indigo-200 bg-gray-100 px-3 py-2
                                    text-sm text-gray-900 cursor-not-allowed"
                                    :class="form.errors.join_date ? 'border-red-400' : ''" />
                                <p v-if="form.errors.join_date" class="form-error">{{ form.errors.join_date }}</p>
                            </div>

                            <div>
                                <label class="text-indigo-900 font-medium">Confirmation Date</label>
                                <input
                                ref="confirmDateRef"
                                type="text"
                                placeholder="DD-MM-YYYY"
                                class="w-full rounded-md border border-indigo-200 bg-gray-100 px-3 py-2
                                    text-sm text-gray-900 cursor-not-allowed" />
                            </div>

                            <div>
                                <label class="text-indigo-900 font-medium">Resign Date</label>
                                <input
                                ref="resignDateRef"
                                type="text"
                                placeholder="DD-MM-YYYY"
                                class="w-full rounded-md border border-indigo-200 bg-gray-100 px-3 py-2
                                    text-sm text-gray-900 cursor-not-allowed" />
                            </div>

                            <div>
                                <label class="text-indigo-900 font-medium">Termination Date</label>
                                <input
                                ref="terminationDateRef"
                                type="text"
                                placeholder="DD-MM-YYYY"
                                class="w-full rounded-md border border-indigo-200 bg-gray-100 px-3 py-2
                                    text-sm text-gray-900 cursor-not-allowed" />
                            </div>

                        </div>
                    </div>

                    <!-- Step 3: Salary -->
                    <div v-show="currentStep === 2">
                        <h2 class="text-lg font-semibold text-gray-800 mb-5">Salary Structure</h2>
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-5">

                            <div>
                                <label class="text-indigo-900 font-medium">Basic Salary <span class="text-red-500">*</span></label>
                                <input v-model.number="form.basic_salary" type="number" class="w-full rounded-md border border-indigo-200 bg-gray-100 px-3 py-2
                                    text-sm text-gray-900 cursor-not-allowed"
                                    :class="form.errors.basic_salary ? 'border-red-400' : ''" />
                                <p v-if="form.errors.basic_salary" class="form-error">{{ form.errors.basic_salary }}</p>
                            </div>

                            <div>
                                <label class="text-indigo-900 font-medium">House Rent Allowance</label>
                                <input v-model.number="form.house_rent_allowance" type="number" class="w-full rounded-md border border-indigo-200 bg-gray-100 px-3 py-2
                                    text-sm text-gray-900 cursor-not-allowed" />
                                <p class="text-xs text-gray-400 mt-1">Standard: 50% of Basic</p>
                            </div>

                            <div>
                                <label class="text-indigo-900 font-medium">Medical Allowance</label>
                                <input v-model.number="form.medical_allowance" type="number" class="w-full rounded-md border border-indigo-200 bg-gray-100 px-3 py-2
                                    text-sm text-gray-900 cursor-not-allowed" />
                            </div>

                            <div>
                                <label class="text-indigo-900 font-medium">Transport Allowance</label>
                                <input v-model.number="form.transport_allowance" type="number" class="w-full rounded-md border border-indigo-200 bg-gray-100 px-3 py-2
                                    text-sm text-gray-900 cursor-not-allowed" />
                            </div>

                            <div>
                                <label class="text-indigo-900 font-medium">Mobile Allowance</label>
                                <input v-model.number="form.mobile_allowance" type="number" class="w-full rounded-md border border-indigo-200 bg-gray-100 px-3 py-2
                                    text-sm text-gray-900 cursor-not-allowed" />
                            </div>

                            <div>
                                <label class="text-indigo-900 font-medium">Other Allowance</label>
                                <input v-model.number="form.other_allowance" type="number" class="w-full rounded-md border border-indigo-200 bg-gray-100 px-3 py-2
                                    text-sm text-gray-900 cursor-not-allowed" />
                            </div>

                            <!-- Gross Summary -->
                            <div class="md:col-span-2 bg-blue-50 border border-blue-200 rounded-lg p-4">
                                <div class="flex justify-between text-sm text-gray-600 mb-1">
                                    <span>Basic</span><span>{{ formatAmount(form.basic_salary) }}</span>
                                </div>
                                <div class="flex justify-between text-sm text-gray-600 mb-1">
                                    <span>HRA</span><span>{{ formatAmount(form.house_rent_allowance) }}</span>
                                </div>
                                <div class="flex justify-between text-sm text-gray-600 mb-1">
                                    <span>Medical</span><span>{{ formatAmount(form.medical_allowance) }}</span>
                                </div>
                                <div class="flex justify-between text-sm text-gray-600 mb-1">
                                    <span>Transport</span><span>{{ formatAmount(form.transport_allowance) }}</span>
                                </div>
                                <div class="flex justify-between text-sm text-gray-600 mb-1">
                                    <span>Mobile</span><span>{{ formatAmount(form.mobile_allowance) }}</span>
                                </div>
                                <div class="flex justify-between text-sm text-gray-600 mb-2">
                                    <span>Other</span><span>{{ formatAmount(form.other_allowance) }}</span>
                                </div>
                                <div class="border-t border-blue-200 pt-2 flex justify-between font-bold text-blue-900">
                                    <span>Gross Salary</span>
                                    <span>৳ {{ formatAmount(grossSalary) }}</span>
                                </div>
                            </div>

                        </div>
                    </div>

                    <!-- Step 4: Bank Info -->
                    <div v-show="currentStep === 3">
                        <h2 class="text-lg font-semibold text-gray-800 mb-5">Bank Information</h2>
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-5">

                            <div>
                                <label class="text-indigo-900 font-medium">Bank Name</label>
                                <input v-model="form.bank_name" type="text" class="w-full rounded-md border border-indigo-200 bg-gray-100 px-3 py-2
                                    text-sm text-gray-900 cursor-not-allowed" />
                            </div>

                            <div>
                                <label class="text-indigo-900 font-medium">Branch Name</label>
                                <input v-model="form.bank_branch" type="text" class="w-full rounded-md border border-indigo-200 bg-gray-100 px-3 py-2
                                    text-sm text-gray-900 cursor-not-allowed" />
                            </div>

                            <div>
                                <label class="text-indigo-900 font-medium">Account Number</label>
                                <input v-model="form.bank_account_number" type="text" class="w-full rounded-md border border-indigo-200 bg-gray-100 px-3 py-2
                                    text-sm text-gray-900 cursor-not-allowed" />
                            </div>

                            <div>
                                <label class="text-indigo-900 font-medium">Routing Number</label>
                                <input v-model="form.bank_routing_number" type="text" class="w-full rounded-md border border-indigo-200 bg-gray-100 px-3 py-2
                                    text-sm text-gray-900 cursor-not-allowed" />
                            </div>

                        </div>
                    </div>

                    <!-- Step 5: Emergency Contact -->
                    <div v-show="currentStep === 4">
                        <h2 class="text-lg font-semibold text-gray-800 mb-5">Emergency Contact</h2>
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-5">

                            <div>
                                <label class="text-indigo-900 font-medium">Contact Name</label>
                                <input v-model="form.emergency_contact_name" type="text" class="w-full rounded-md border border-indigo-200 bg-gray-100 px-3 py-2
                                    text-sm text-gray-900 cursor-not-allowed" />
                            </div>

                            <div>
                                <label class="text-indigo-900 font-medium">Relation</label>
                                <select v-model="form.emergency_contact_relation" class="w-full rounded-md border border-indigo-200 bg-gray-100 px-3 py-2
                                    text-sm text-gray-900 cursor-not-allowed">
                                    <option value="">— Select —</option>
                                    <option value="Father">Father</option>
                                    <option value="Mother">Mother</option>
                                    <option value="Spouse">Spouse</option>
                                    <option value="Sibling">Sibling</option>
                                    <option value="Friend">Friend</option>
                                    <option value="Other">Other</option>
                                </select>
                            </div>

                            <div>
                                <label class="text-indigo-900 font-medium">Contact Phone</label>
                                <input v-model="form.emergency_contact_phone" type="text" class="w-full rounded-md border border-indigo-200 bg-gray-100 px-3 py-2
                                    text-sm text-gray-900 cursor-not-allowed" />
                            </div>

                        </div>
                    </div>

                    <!-- Navigation -->
                    <div class="flex justify-between mt-8 pt-4 border-t">
                        <button v-if="currentStep > 0" type="button" @click="currentStep--"
                                class="px-5 py-2 text-sm border rounded-lg text-gray-600 hover:bg-gray-50">
                            ← Previous
                        </button>
                        <div v-else></div>

                        <div class="flex gap-3">
                            <Link :href="route('hr.employee.index')"
                                class="px-5 py-2 text-sm border rounded-lg text-gray-600 hover:bg-gray-50">
                                Cancel
                            </Link>
                            <button v-if="currentStep < steps.length - 1"
                                    type="button" @click="currentStep++"
                                    class="px-5 py-2 text-sm bg-blue-900 text-white rounded-lg hover:bg-blue-800">
                                Next →
                            </button>
                            <Button
                                v-else
                                type="submit"
                                class="w-full md:w-auto px-6 bg-blue-900 text-white font-semibold hover:bg-blue-600"
                                :disabled="form.processing"
                            >
                                <LoaderCircle v-if="form.processing" class="h-4 w-4 animate-spin mr-2 inline" />
                                Update Employee
                            </Button>
                        </div>
                    </div>
                </form>
            </div>
        </div>
    <!-- </AuthBase> -->
    </AppLayout>
</template>
