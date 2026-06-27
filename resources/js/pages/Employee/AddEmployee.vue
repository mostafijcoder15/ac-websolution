<script setup lang="ts">
import AppLayout from '@/layouts/AppLayout.vue';
import { Button } from '@/components/ui/button';
import { Head, Link, useForm } from '@inertiajs/vue3';
import { LoaderCircle } from 'lucide-vue-next';
import { type BreadcrumbItem } from '@/types';
import { ref, computed, onMounted, watch, nextTick } from 'vue'
import type { Instance } from 'flatpickr/dist/types/instance'

// import axios from 'axios';
import { toast } from 'vue3-toastify'
import flatpickr from 'flatpickr'

const breadcrumbs: BreadcrumbItem[] = [
    {
        title: 'Add Employee',
        href: route('hr.employee.index'),
    },
];

const dobRef = ref<HTMLInputElement | null>(null)
const joinDateRef = ref<HTMLInputElement | null>(null)
const confirmationDateRef = ref<HTMLInputElement | null>(null)
const resignDateRef = ref<HTMLInputElement | null>(null)
const terminationDateRef = ref<HTMLInputElement | null>(null)

const props = defineProps({
    departments:   Array,
    designations:  Array,
    salary_grades: Array,
})

const currentStep  = ref(0)
const photoPreview = ref(null)

const steps = [
    'Personal Info',
    'Job Info',
    'Salary',
    'Bank Info',
    'Emergency',
]

// Inertia form
const form = useForm({
    employee_id: '',
    name: '',
    father_name: '',
    mother_name: '',
    gender:  '',
    date_of_birth: '',
    nid: '',
    tin: '',
    phone: '',
    email: '',
    religion: '',
    marital_status: '',
    present_address: '',
    permanent_address: '',
    photo: null,

    department_id: '',
    designation_id: '',
    salary_grade_id: '',
    employment_type: '',
    join_date: '',
    confirmation_date: '',
    resign_date: '',
    termination_date: '',

    // Salary
    basic_salary: 0,
    house_rent_allowance: 0,
    medical_allowance: 0,
    transport_allowance: 0,
    mobile_allowance: 0,
    other_allowance: 0,


    status: 'active',

    bank_name: '',
    bank_branch: '',
    bank_account_number: '',
    bank_routing_number: '',

    emergency_contact_name: '',
    emergency_contact_phone: '',
    emergency_contact_relation: '',
});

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

function calcGross() {} // grossSalary computed handles it

function applyGrade() {
    const grade = props.salary_grades.find(g => g.id == form.salary_grade_id)
    if (!grade) return
    form.basic_salary          = parseFloat(grade.min_basic)
    form.house_rent_allowance  = parseFloat(grade.min_basic) * (grade.hra_percent / 100)
    form.medical_allowance     = parseFloat(grade.medical_allowance)
    form.transport_allowance   = parseFloat(grade.transport_allowance)
    form.mobile_allowance      = parseFloat(grade.mobile_allowance)
}
function formatAmount(val) {
    return Number(val || 0).toLocaleString('en-BD', { minimumFractionDigits: 2 })
}



function copyAddress() {
    form.permanent_address = form.present_address
}

function onPhotoChange(e) {
    const file = e.target.files[0]
    if (!file) return
    form.photo = file
    photoPreview.value = URL.createObjectURL(file)
}

// Track which fields have errors per step
const stepErrors = ref<Record<string, string>>({})

const stepValidationRules = {
    0: [
        { field: 'name',          check: () => !!form.name,          message: 'Full name is required' },
        { field: 'gender',        check: () => !!form.gender,        message: 'Gender is required' },
        { field: 'date_of_birth', check: () => !!form.date_of_birth, message: 'Date of birth is required' },
        { field: 'phone',         check: () => !!form.phone,         message: 'Phone number is required' },
    ],
    1: [
        { field: 'department_id',   check: () => !!form.department_id,   message: 'Department is required' },
        { field: 'designation_id',  check: () => !!form.designation_id,  message: 'Designation is required' },
        { field: 'employment_type', check: () => !!form.employment_type, message: 'Employment type is required' },
        { field: 'join_date',       check: () => !!form.join_date,       message: 'Join date is required' },
    ],
    2: [
        { field: 'basic_salary', check: () => form.basic_salary > 0, message: 'Basic salary must be greater than 0' },
    ],
}

function nextStep() {
    stepErrors.value = {}

    const rules = stepValidationRules[currentStep.value]
    if (!rules) {
        currentStep.value++
        return
    }

    const failed = rules.filter(r => !r.check())

    if (failed.length > 0) {
        // Populate per-field errors
        failed.forEach(r => {
            stepErrors.value[r.field] = r.message
        })

        // Single toast listing all missing fields
        toast.error(failed.map(r => r.message).join('\n'), {
            autoClose: 4000,
            style: { whiteSpace: 'pre-line' },
        })
        return
    }

    currentStep.value++
}

// // Step 1 validation before next
// const stepValidations = {
//     0: () => form.name && form.gender && form.date_of_birth && form.phone,
//     1: () => form.department_id && form.designation_id && form.employment_type && form.join_date,
//     2: () => form.basic_salary > 0,
// }

// function nextStep() {
//     const validate = stepValidations[currentStep.value]
//     if (validate && !validate()) {
//         // trigger Inertia validation by posting (optional)
//         // or show inline warning
//         alert('Please fill all required fields before proceeding.')
//         return
//     }
//     currentStep.value++
// }

let shownOnce = false
function submit() {
    form.post(route('hr.employee.store'), {
        forceFormData: true, // for file upload
        onError: () => {
            if (!shownOnce) {
                toast.error('Please fix the highlighted errors')
                shownOnce = true
            }
        },
        onSuccess: () => {
            toast.success('Employee created successfully')
            form.reset()
        },
    })
}

const fpInstances = new Map<string, Instance>()

const baseOptions = {
    dateFormat: 'Y-m-d',
    disableMobile: true,
}

function initFlatpickr(
    el: HTMLInputElement | null,
    key: string,
    extra: object,
    onChange: (dateStr: string) => void
) {
    if (!el || fpInstances.has(key)) return
    const instance = flatpickr(el, {
        ...baseOptions,
        ...extra,
        onChange: (_: Date[], dateStr: string) => onChange(dateStr),
    }) as Instance
    fpInstances.set(key, instance)
}

function initStep(step: number) {
    nextTick(() => {
        if (step === 0) {
            initFlatpickr(dobRef.value, 'dob', { maxDate: 'today' }, v => (form.date_of_birth = v))
        }
        if (step === 1) {
            initFlatpickr(joinDateRef.value,         'join',         {}, v => (form.join_date = v))
            initFlatpickr(confirmationDateRef.value, 'confirmation', {}, v => (form.confirmation_date = v))
            initFlatpickr(resignDateRef.value,       'resign',       {}, v => (form.resign_date = v))
            initFlatpickr(terminationDateRef.value,  'termination',  {}, v => (form.termination_date = v))
        }
    })
}

// init step 0 on mount, then watch for step changes
onMounted(() => initStep(0))
watch(currentStep, (step) => initStep(step))

// Clear individual field error as soon as user fills it
watch(() => form.name,          v => { if (v)  delete stepErrors.value.name })
watch(() => form.gender,        v => { if (v)  delete stepErrors.value.gender })
watch(() => form.date_of_birth, v => { if (v)  delete stepErrors.value.date_of_birth })
watch(() => form.phone,         v => { if (v)  delete stepErrors.value.phone })
watch(() => form.department_id, v => { if (v)  delete stepErrors.value.department_id })
watch(() => form.designation_id,v => { if (v)  delete stepErrors.value.designation_id })
watch(() => form.employment_type,v => { if (v) delete stepErrors.value.employment_type })
watch(() => form.join_date,     v => { if (v)  delete stepErrors.value.join_date })
watch(() => form.basic_salary,  v => { if (v > 0) delete stepErrors.value.basic_salary })

</script>

<template>
    <Head class="text-indigo-900 font-medium" title="Add Client"/>
    <AppLayout :breadcrumbs="breadcrumbs">
        <div class="flex h-full flex-1 flex-col gap-4 overflow-x-auto rounded-xl p-4">
            <Link :href="route('hr.employee.index')" class="text-end"><button class="px-5 py-2 bg-red-600 text-white rounded-lg shadow hover:bg-blue-900">Back</button></Link>
            <div class="overflow-x-auto rounded-xl border border-gray-200 bg-blue-30 shadow-sm p-6">
                <!-- Step Indicators -->
                <div class="flex items-center gap-2 mb-8">
                    <template v-for="(step, index) in steps" :key="index">
                        <div class="flex items-center gap-2">
                            <div
                                class="w-8 h-8 rounded-full flex items-center justify-center text-sm font-semibold transition-all"
                                :class="currentStep > index
                                    ? 'bg-green-500 text-white'
                                    : currentStep === index
                                        ? 'bg-blue-900 text-white'
                                        : 'bg-gray-100 text-gray-400'"
                            >
                                <span v-if="currentStep > index">✓</span>
                                <span v-else>{{ index + 1 }}</span>
                            </div>
                            <span class="text-xs font-medium hidden sm:block"
                                :class="currentStep === index ? 'text-blue-900' : 'text-gray-400'">
                                {{ step }}
                            </span>
                        </div>
                        <div v-if="index < steps.length - 1"
                            class="flex-1 h-0.5 mx-1"
                            :class="currentStep > index ? 'bg-green-400' : 'bg-gray-200'" />
                    </template>
                </div>
                <form
                    :form="form"
                    @submit.prevent="submit"
                    class="space-y-6"
                    enctype="multipart/form-data"
                >

                    <!-- Step 1: Personal Info -->
                    <div v-if="currentStep === 0">
                        <h2 class="text-lg font-semibold text-gray-800 mb-5">Personal Information</h2>
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-6">

                            <!-- Photo -->
                            <div class="md:col-span-2 flex items-center gap-5">
                                <div class="w-20 h-20 rounded-full bg-gray-100 overflow-hidden border flex items-center justify-center">
                                    <img v-if="photoPreview" :src="photoPreview" class="w-full h-full object-cover" />
                                    <span v-else class="text-3xl text-gray-300">👤</span>
                                </div>
                                <div>
                                    <label class="block text-sm font-medium text-gray-700 mb-1">Photo</label>
                                    <input type="file" accept="image/*" @change="onPhotoChange"
                                        class="text-sm text-gray-500 file:mr-3 file:py-1.5 file:px-3 file:rounded file:border-0 file:text-sm file:bg-blue-50 file:text-blue-700 hover:file:bg-blue-100" />
                                </div>
                            </div>

                            <div>
                                <label class="text-indigo-900 font-medium">Full Name <span class="text-red-500">*</span></label>
                                <input
                                v-model="form.name"
                                type="text"
                                placeholder="English name"
                                class="w-full rounded-md border px-3 py-2 text-sm text-gray-900"
                                :class="(form.errors.name || stepErrors.name)
                                    ? 'border-red-400 bg-red-50 ring-1 ring-red-400'
                                    : 'border-indigo-200 bg-gray-100'"
                            />
                            <p v-if="stepErrors.name || form.errors.name" class="text-xs text-red-500 mt-1">
                                {{ stepErrors.name || form.errors.name }}
                            </p>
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
                                <select v-model="form.gender" class="w-full rounded-md border border-indigo-200 bg-white px-3 py-2 text-sm text-gray-900"
                                :class="(form.errors.gender || stepErrors.gender)
                                ? 'border-red-400 bg-red-50 ring-1 ring-red-400'
                                : 'border-indigo-200 bg-white'">
                                    <option value="">— Select —</option>
                                    <option value="male">Male</option>
                                    <option value="female">Female</option>
                                    <option value="other">Other</option>
                                </select>
                                <p v-if="stepErrors.gender || form.errors.gender" class="text-xs text-red-500 mt-1">
                                    {{ stepErrors.gender || form.errors.gender }}
                                </p>
                            </div>

                            <div>
                                <label class="text-indigo-900 font-medium">Date of Birth <span class="text-red-500">*</span></label>
                                <input ref="dobRef"
                                    type="text"
                                    placeholder="Select Date of Birth"
                                    class="w-full rounded-md border border-indigo-200 bg-gray-100 px-3 py-2
                                    text-sm text-gray-900 cursor-not-allowed"
                                    :class="(form.errors.date_of_birth || stepErrors.date_of_birth)
                                        ? 'border-red-400 bg-red-50 ring-1 ring-red-400'
                                        : 'border-indigo-200 bg-white'"
                                    readonly />
                                <p v-if="stepErrors.date_of_birth || form.errors.date_of_birth" class="text-xs text-red-500 mt-1">
                                    {{ stepErrors.date_of_birth || form.errors.date_of_birth }}
                                </p>
                            </div>

                            <div>
                                <label class="text-indigo-900 font-medium">NID Number</label>
                                <input v-model="form.nid" type="text" class="w-full rounded-md border border-indigo-200 bg-gray-100 px-3 py-2
                                    text-sm text-gray-900 cursor-not-allowed" placeholder="National ID" />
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
                                :class="(form.errors.phone || stepErrors.phone)
                                ? 'border-red-400 bg-red-50 ring-1 ring-red-400'
                                : 'border-indigo-200 bg-gray-100'"
                                placeholder="01XXXXXXXXX" />
                                <p v-if="stepErrors.phone || form.errors.phone" class="text-xs text-red-500 mt-1">
                                    {{ stepErrors.phone || form.errors.phone }}
                                </p>
                            </div>

                            <div>
                                <label class="text-indigo-900 font-medium">Email</label>
                                <input v-model="form.email" type="email" class="w-full rounded-md border border-indigo-200 bg-gray-100 px-3 py-2
                                    text-sm text-gray-900 cursor-not-allowed" />
                                <p v-if="form.errors.email" class="form-error">{{ form.errors.email }}</p>
                            </div>

                            <div>
                                <label class="text-indigo-900 font-medium">Religion</label>
                                <select v-model="form.religion" class="w-full rounded-md border border-indigo-200 bg-white px-3 py-2 text-sm text-gray-900">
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
                                <select v-model="form.marital_status" class="w-full rounded-md border border-indigo-200 bg-white px-3 py-2 text-sm text-gray-900">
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
                                <textarea v-model="form.present_address" class="w-full rounded-lg border border-indigo-200 bg-white px-3 py-2 text-sm text-gray-900
                                    placeholder-gray-400 shadow-sm
                                    focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500 focus:outline-none
                                    transition duration-150 ease-in-out resize-none" rows="2"></textarea>
                            </div>

                            <div class="md:col-span-2">
                                <div class="flex items-center justify-between mb-1">
                                    <label class="text-indigo-900 font-medium">Permanent Address</label>
                                    <button type="button" @click="copyAddress"
                                            class="text-xs text-red-700 hover:underline">
                                        Same as present
                                    </button>
                                </div>
                                <textarea v-model="form.permanent_address" class="w-full rounded-lg border border-indigo-200 bg-white px-3 py-2 text-sm text-gray-900
                                    placeholder-gray-400 shadow-sm
                                    focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500 focus:outline-none
                                    transition duration-150 ease-in-out resize-none" rows="2"></textarea>
                            </div>

                        </div>
                    </div>

                    <!-- Step 2: Job Info -->
                    <div v-if="currentStep === 1">
                        <h2 class="text-lg font-semibold text-gray-800 mb-5">Job Information</h2>
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                            <div>
                                <label class="text-indigo-900 font-medium">Department <span class="text-red-500">*</span></label>
                                <select v-model="form.department_id" class="w-full rounded-md border border-indigo-200 bg-white px-3 py-2 text-sm text-gray-900"
                                        :class="(form.errors.department_id || stepErrors.department_id)
                                    ? 'border-red-400 bg-red-50 ring-1 ring-red-400'
                                    : 'border-indigo-200 bg-gray-100'"
                                        @change="form.designation_id = ''">
                                    <option value="">— Select Department —</option>
                                    <option v-for="dept in departments" :key="dept.id" :value="dept.id">
                                        {{ dept.name }}
                                    </option>
                                </select>
                                <p v-if="stepErrors.department_id || form.errors.department_id" class="text-xs text-red-500 mt-1">
                                    {{ stepErrors.department_id || form.errors.department_id }}
                                </p>
                            </div>
                            <div>
                                <label class="text-indigo-900 font-medium">Designation <span class="text-red-500">*</span></label>
                                <select v-model="form.designation_id" class="w-full rounded-md border border-indigo-200 bg-white px-3 py-2 text-sm text-gray-900"
                                        :class="(form.errors.designation_id || stepErrors.designation_id)
                                    ? 'border-red-400 bg-red-50 ring-1 ring-red-400'
                                    : 'border-indigo-200 bg-gray-100'">
                                    <option value="">— Select Designation —</option>
                                    <option
                                        v-for="desig in filteredDesignations"
                                        :key="desig.id"
                                        :value="desig.id"
                                    >
                                        {{ desig.name }}
                                    </option>
                                </select>
                                <p v-if="stepErrors.designation_id || form.errors.designation_id" class="text-xs text-red-500 mt-1">
                                    {{ stepErrors.designation_id || form.errors.designation_id }}
                                </p>
                            </div>
                            <div>
                                <label class="text-indigo-900 font-medium">Employment Type <span class="text-red-500">*</span></label>
                                <select v-model="form.employment_type" class="w-full rounded-md border border-indigo-200 bg-white px-3 py-2 text-sm text-gray-900"
                                        :class="form.errors.employment_type ? 'border-red-400' : ''">
                                    <option value="">— Select Type —</option>
                                    <option value="permanent">Permanent</option>
                                    <option value="contractual">Contractual</option>
                                    <option value="part_time">Part Time</option>
                                    <option value="probation">Probation</option>
                                    <option value="intern">Intern</option>
                                </select>
                                <p v-if="stepErrors.employment_type || form.errors.employment_type" class="text-xs text-red-500 mt-1">
                                    {{ stepErrors.employment_type || form.errors.employment_type }}
                                </p>
                            </div>

                            <div>
                                <label class="text-indigo-900 font-medium">Salary Grade</label>
                                <select v-model="form.salary_grade_id" class="w-full rounded-md border border-indigo-200 bg-white px-3 py-2 text-sm text-gray-900" @change="applyGrade">
                                    <option value="">— Select Grade —</option>
                                    <option v-for="grade in salary_grades" :key="grade.id" :value="grade.id">
                                        {{ grade.name }} ({{ grade.min_basic }} - {{ grade.max_basic }})
                                    </option>
                                </select>
                            </div>

                             <div>
                                <label class="text-indigo-900 font-medium">Join Date <span class="text-red-500">*</span></label>
                                <input
                                ref="joinDateRef"
                                type="text"
                                placeholder="Select Join Date"
                                class="w-full rounded-md border border-indigo-200 bg-gray-100 px-3 py-2
                                    text-sm text-gray-900 cursor-not-allowed"
                                    :class="form.errors.join_date ? 'border-red-400' : ''" />
                                <p v-if="form.errors.join_date" class="form-error">{{ form.errors.join_date }}</p>
                            </div>

                            <div>
                                <label class="text-indigo-900 font-medium">Confirmation Date</label>
                                <input
                                ref="confirmationDateRef"
                                type="text"
                                placeholder="Select Confirmation Date"
                                class="w-full rounded-md border border-indigo-200 bg-gray-100 px-3 py-2
                                    text-sm text-gray-900 cursor-not-allowed" />
                            </div>

                            <div>
                                <label class="text-indigo-900 font-medium">Resign Date</label>
                                <input
                                ref="resignDateRef"
                                type="text"
                                placeholder="Select Resign Date"
                                class="w-full rounded-md border border-indigo-200 bg-gray-100 px-3 py-2
                                    text-sm text-gray-900 cursor-not-allowed" />
                            </div>

                            <div>
                                <label class="text-indigo-900 font-medium">Termination Date</label>
                                <input
                                ref="terminationDateRef"
                                type="text"
                                placeholder="Select Termination Date"
                                class="w-full rounded-md border border-indigo-200 bg-gray-100 px-3 py-2
                                    text-sm text-gray-900 cursor-not-allowed" />
                            </div>
                        </div>
                    </div>

                    <!-- Step 3: Salary Structure -->
                    <div v-if="currentStep === 2">
                        <h2 class="text-lg font-semibold text-gray-800 mb-5">Salary Structure</h2>
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-6">

                            <div>
                                <label class="text-indigo-900 font-medium">Basic Salary <span class="text-red-500">*</span></label>
                                <input v-model.number="form.basic_salary" type="number" class="w-full rounded-md border border-indigo-200 bg-gray-100 px-3 py-2
                                text-sm text-gray-900 cursor-not-allowed"
                                    :class="(form.errors.basic_salary || stepErrors.basic_salary)
                                    ? 'border-red-400 bg-red-50 ring-1 ring-red-400'
                                    : 'border-indigo-200 bg-gray-100'"
                                    @input="calcGross" placeholder="0.00" />

                                <p v-if="stepErrors.basic_salary || form.errors.basic_salary" class="text-xs text-red-500 mt-1">
                                    {{ stepErrors.basic_salary || form.errors.basic_salary }}
                                </p>
                            </div>

                            <div>
                                <label class="text-indigo-900 font-medium">House Rent Allowance</label>
                                <input v-model.number="form.house_rent_allowance" type="number" class="w-full rounded-md border border-indigo-200 bg-gray-100 px-3 py-2
                                text-sm text-gray-900 cursor-not-allowed"
                                    @input="calcGross" placeholder="0.00" />
                                <p class="text-xs text-gray-400 mt-1">Standard: 50% of Basic</p>
                            </div>

                            <div>
                                <label class="text-indigo-900 font-medium">Medical Allowance</label>
                                <input v-model.number="form.medical_allowance" type="number" class="w-full rounded-md border border-indigo-200 bg-gray-100 px-3 py-2
                                text-sm text-gray-900 cursor-not-allowed"
                                    @input="calcGross" placeholder="0.00" />
                            </div>

                            <div>
                                <label class="text-indigo-900 font-medium">Transport Allowance</label>
                                <input v-model.number="form.transport_allowance" type="number" class="w-full rounded-md border border-indigo-200 bg-gray-100 px-3 py-2
                                text-sm text-gray-900 cursor-not-allowed"
                                    @input="calcGross" placeholder="0.00" />
                            </div>

                            <div>
                                <label class="text-indigo-900 font-medium">Mobile Allowance</label>
                                <input v-model.number="form.mobile_allowance" type="number" class="w-full rounded-md border border-indigo-200 bg-gray-100 px-3 py-2
                                text-sm text-gray-900 cursor-not-allowed"
                                    @input="calcGross" placeholder="0.00" />
                            </div>

                            <div>
                                <label class="text-indigo-900 font-medium">Other Allowance</label>
                                <input v-model.number="form.other_allowance" type="number" class="w-full rounded-md border border-indigo-200 bg-gray-100 px-3 py-2
                                text-sm text-gray-900 cursor-not-allowed"
                                    @input="calcGross" placeholder="0.00" />
                            </div>

                            <!-- Gross Summary -->
                            <div class="md:col-span-2 bg-blue-50 border border-blue-200 rounded-lg p-4">
                                <div class="flex justify-between text-sm text-gray-600 mb-1">
                                    <span>Basic</span>
                                    <span>{{ formatAmount(form.basic_salary) }}</span>
                                </div>
                                <div class="flex justify-between text-sm text-gray-600 mb-1">
                                    <span>HRA</span>
                                    <span>{{ formatAmount(form.house_rent_allowance) }}</span>
                                </div>
                                <div class="flex justify-between text-sm text-gray-600 mb-1">
                                    <span>Medical</span>
                                    <span>{{ formatAmount(form.medical_allowance) }}</span>
                                </div>
                                <div class="flex justify-between text-sm text-gray-600 mb-1">
                                    <span>Transport</span>
                                    <span>{{ formatAmount(form.transport_allowance) }}</span>
                                </div>
                                <div class="flex justify-between text-sm text-gray-600 mb-1">
                                    <span>Mobile</span>
                                    <span>{{ formatAmount(form.mobile_allowance) }}</span>
                                </div>
                                <div class="flex justify-between text-sm text-gray-600 mb-2">
                                    <span>Other</span>
                                    <span>{{ formatAmount(form.other_allowance) }}</span>
                                </div>
                                <div class="border-t border-blue-200 pt-2 flex justify-between font-bold text-blue-900">
                                    <span>Gross Salary</span>
                                    <span>৳ {{ formatAmount(grossSalary) }}</span>
                                </div>
                            </div>

                        </div>
                    </div>

                    <!-- Step 4: Bank Info -->
                    <div v-if="currentStep === 3">
                        <h2 class="text-lg font-semibold text-gray-800 mb-5">Bank Information</h2>
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-6">

                            <div>
                                <label class="text-indigo-900 font-medium">Bank Name</label>
                                <input v-model="form.bank_name" type="text" class="w-full rounded-md border border-indigo-200 bg-gray-100 px-3 py-2
                                    text-sm text-gray-900 cursor-not-allowed"
                                    placeholder="e.g. Dutch-Bangla Bank" />
                            </div>

                            <div>
                                <label class="text-indigo-900 font-medium">Branch Name</label>
                                <input v-model="form.bank_branch" type="text" class="w-full rounded-md border border-indigo-200 bg-gray-100 px-3 py-2
                                    text-sm text-gray-900 cursor-not-allowed"
                                    placeholder="e.g. Motijheel Branch" />
                            </div>

                            <div>
                                <label class="text-indigo-900 font-medium">Account Number</label>
                                <input v-model="form.bank_account_number" type="text" class="w-full rounded-md border border-indigo-200 bg-gray-100 px-3 py-2
                                    text-sm text-gray-900 cursor-not-allowed"
                                    placeholder="Account number" />
                            </div>

                            <div>
                                <label class="text-indigo-900 font-medium">Routing Number</label>
                                <input v-model="form.bank_routing_number" type="text" class="w-full rounded-md border border-indigo-200 bg-gray-100 px-3 py-2
                                    text-sm text-gray-900 cursor-not-allowed"
                                    placeholder="BEFTN routing number" />
                            </div>

                        </div>
                    </div>

                    <!-- Step 5: Emergency Contact -->
                    <div v-if="currentStep === 4">
                        <h2 class="text-lg font-semibold text-gray-800 mb-5">Emergency Contact</h2>
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-6">

                            <div>
                                <label class="text-indigo-900 font-medium">Contact Name</label>
                                <input v-model="form.emergency_contact_name" type="text" class="w-full rounded-md border border-indigo-200 bg-gray-100 px-3 py-2
                                    text-sm text-gray-900 cursor-not-allowed"
                                    placeholder="Full name" />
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
                                    text-sm text-gray-900 cursor-not-allowed"
                                    placeholder="01XXXXXXXXX" />
                            </div>

                        </div>
                    </div>

                    <!-- Navigation Buttons -->
                    <div class="flex justify-between mt-8 pt-4 border-t">
                        <button
                            v-if="currentStep > 0"
                            type="button"
                            @click="currentStep--"
                            class="px-5 py-2 text-sm border rounded-lg text-gray-600 hover:bg-gray-50"
                        >
                            ← Previous
                        </button>
                        <div v-else></div>

                        <div class="flex gap-3">
                            <Link :href="route('hr.employee.index')"
                                class="px-5 py-2 text-sm border rounded-lg text-gray-600 hover:bg-gray-50">
                                Cancel
                            </Link>
                            <button
                                v-if="currentStep < steps.length - 1"
                                type="button"
                                @click="nextStep"
                                class="px-5 py-2 text-sm bg-blue-900 text-white rounded-lg hover:bg-blue-800"
                            >
                                Next →
                            </button>
                            <Button
                                v-else
                                type="submit"
                                class="w-full md:w-auto px-6 bg-blue-900 text-white font-semibold hover:bg-blue-600"
                                :disabled="form.processing"
                            >
                                <LoaderCircle v-if="form.processing" class="h-4 w-4 animate-spin mr-2 inline" />
                                Save Eployee
                            </Button>
                        </div>
                    </div>
                </form>
            </div>
        </div>
    </AppLayout>
</template>


