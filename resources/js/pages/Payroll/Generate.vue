<script setup lang="ts">
    import { ref, computed } from 'vue'
    import { Head, Link, useForm } from '@inertiajs/vue3'
    import AppLayout from '@/layouts/AppLayout.vue'
    import { type BreadcrumbItem } from '@/types';

    const breadcrumbs: BreadcrumbItem[] = [
        {
            title: 'Generate Payroll',
            href: route('payroll.index'),
        },
    ];

    const props = defineProps({
        employees:       Array,
        existing_months: Array,
        pf_policies:     Array,
    })

    const search            = ref('')
    const selectedEmployees = ref([])
    const currentYear       = new Date().getFullYear()

    // Per-employee PF override: { employee_id: pf_policy_id }
    const pfOverrides = ref<Record<number, number | null>>({})

    const form = useForm({
        month:        new Date().getMonth() + 1,
        year:         currentYear,
        employee_ids: [],
        pf_overrides: {},
    })

    const months = [
        { value: 1,  label: 'January' },   { value: 2,  label: 'February' },
        { value: 3,  label: 'March' },     { value: 4,  label: 'April' },
        { value: 5,  label: 'May' },       { value: 6,  label: 'June' },
        { value: 7,  label: 'July' },      { value: 8,  label: 'August' },
        { value: 9,  label: 'September' }, { value: 10, label: 'October' },
        { value: 11, label: 'November' },  { value: 12, label: 'December' },
    ]

    const years = computed(() => {
        const y = []
        for (let i = currentYear - 2; i <= currentYear + 1; i++) y.push(i)
        return y
    })

    const filteredEmployees = computed(() =>
        props.employees.filter(e =>
            e.name.toLowerCase().includes(search.value.toLowerCase()) ||
            e.employee_id.toLowerCase().includes(search.value.toLowerCase())
        )
    )

    // ─── PF Helpers ──────────────────────────────────────────────────

    // Employee এর effective policy (override বা default)
    function getEffectivePolicy(emp) {
        const overrideId = pfOverrides.value[emp.id]
        if (overrideId) {
            return props.pf_policies.find(p => p.id === overrideId) ?? null
        }
        return props.pf_policies.find(p => p.id === emp.pf_policy_id) ?? null
    }

    function getPfEmployee(emp): number {
        return parseFloat(getEffectivePolicy(emp)?.employee_contribution ?? 0) || 0
    }

    // function getPfEmployer(emp): number {
    //     return parseFloat(getEffectivePolicy(emp)?.employer_contribution ?? 0) || 0
    // }

    function getNetSalary(emp): number {
        return (parseFloat(emp.gross) || 0) - getPfEmployee(emp)
    }

    // Override change handler
    function onPfChange(empId: number, policyId: string) {
        pfOverrides.value[empId] = policyId ? Number(policyId) : null
    }

    // ─── Summary ─────────────────────────────────────────────────────

    const selectedEmpObjects = computed(() =>
        props.employees.filter(e => selectedEmployees.value.includes(Number(e.id)))
    )

    const totalGross = computed(() =>
        selectedEmpObjects.value.reduce((s, e) => s + (parseFloat(e.gross) || 0), 0)
    )

    const totalPfEmployee = computed(() =>
        selectedEmpObjects.value.reduce((s, e) => s + getPfEmployee(e), 0)
    )

    const totalNetPayable = computed(() =>
        selectedEmpObjects.value.reduce((s, e) => s + getNetSalary(e), 0)
    )

    const allSelected = computed(() =>
        filteredEmployees.value.length > 0 &&
        filteredEmployees.value.every(e => selectedEmployees.value.includes(Number(e.id)))
    )

    const selectedMonthLabel = computed(() => {
        const m = months.find(m => m.value == form.month)
        return m ? `${m.label} ${form.year}` : ''
    })

    // const isGenerated = computed(() =>
    //     props.existing_months?.some(m => m.month == form.month && m.year == form.year)
    // )

    // ✅ নতুন — current month এর full info
    const currentMonthStatus = computed(() =>
        props.existing_months?.find(m => m.month == form.month && m.year == form.year) ?? null
    )

    const isGenerated = computed(() => currentMonthStatus.value !== null)

    // Paid/Disbursed হলে lock
    const isLocked = computed(() =>
        ['approved', 'disbursed'].includes(currentMonthStatus.value?.status)
    )


    // const totalGross = computed(() =>
    //     props.employees
    //         .filter(e => selectedEmployees.value.includes(Number(e.id)))
    //         .reduce((sum, e) => sum + (parseFloat(e.gross) || 0), 0)
    // )

    // const allSelected = computed(() =>
    //     filteredEmployees.value.length > 0 &&
    //     filteredEmployees.value.every(e => selectedEmployees.value.includes(Number(e.id)))
    // )

    // const selectedMonthLabel = computed(() => {
    //     const m = months.find(m => m.value == form.month)
    //     return m ? `${m.label} ${form.year}` : ''
    // })

    // const isGenerated = computed(() =>
    //     props.existing_months?.some(m => m.month == form.month && m.year == form.year)
    // )



    function toggleEmployee(id) {
        const numId = Number(id)
        const idx = selectedEmployees.value.indexOf(numId)
        if (idx === -1) selectedEmployees.value.push(numId)
        else selectedEmployees.value.splice(idx, 1)
    }


    function selectAll() {
        filteredEmployees.value.forEach(e => {
            const numId = Number(e.id)
            if (!selectedEmployees.value.includes(numId)) {
                selectedEmployees.value.push(numId)
            }
        })
    }

    function deselectAll() {
        selectedEmployees.value = []
    }

    function formatAmount(val) {
        return Number(val || 0).toLocaleString('en-BD', { minimumFractionDigits: 2 })
    }

    function submit() {
        form.employee_ids = selectedEmployees.value
        form.pf_overrides = pfOverrides.value
        form.post(route('payroll.generate'))
    }
</script>

<template>
    <Head class="text-indigo-900 font-medium" title="Generate Payroll"/>
    <AppLayout :breadcrumbs="breadcrumbs">
        <div class="flex h-full flex-1 flex-col gap-4 overflow-x-auto rounded-xl p-4">

            <div class="flex items-center justify-between mb-6">
                 <div>
                    <h1 class="text-2xl font-bold text-gray-800">Generate Payroll</h1>
                    <p class="text-sm text-gray-500">Select month, year & employees</p>
                </div>
                <Link :href="route('payroll.index')">
                    <button
                        class="px-4 py-2 bg-red-600 text-white rounded-lg shadow hover:bg-blue-900 transition duration-200">
                        ← Back
                    </button>
                </Link>

            </div>

            <!-- Flash -->
            <div v-if="$page.props.flash?.error"
                 class="mb-4 bg-red-50 border border-red-200 text-red-700 px-4 py-3 rounded-lg text-sm">
                {{ $page.props.flash.error }}
            </div>

            <div class="grid grid-cols-1 lg:grid-cols-4 gap-5">

                <!-- Left: Month/Year Select -->
                <div class="lg:col-span-1 space-y-4">
                    <div class="bg-white rounded-xl border shadow-sm p-5">
                        <h2 class="font-semibold text-gray-800 mb-4">Payroll Period</h2>

                        <div class="mb-4">
                            <label class="block text-sm font-medium text-gray-700 mb-1">
                                Month <span class="text-red-500">*</span>
                            </label>
                            <select v-model="form.month"
                                    class="w-full rounded-md border border-indigo-200 bg-white px-3 py-2 text-sm text-gray-900">
                                <option value="">— Select Month —</option>
                                <option v-for="m in months" :key="m.value" :value="m.value">
                                    {{ m.label }}
                                </option>
                            </select>
                            <p v-if="form.errors.month" class="text-red-500 text-xs mt-1">{{ form.errors.month }}</p>
                        </div>

                        <div class="mb-5">
                            <label class="block text-sm font-medium text-gray-700 mb-1">
                                Year <span class="text-red-500">*</span>
                            </label>
                            <select v-model="form.year"
                                    class="w-full rounded-md border border-indigo-200 bg-white px-3 py-2 text-sm text-gray-900">
                                <option v-for="y in years" :key="y" :value="y">{{ y }}</option>
                            </select>
                        </div>

                        <!-- Status -->
                        <!-- <div v-if="form.month && form.year"
                             class="rounded-lg p-3 text-sm mb-5"
                             :class="isGenerated ? 'bg-yellow-50 border border-yellow-200 text-yellow-700' : 'bg-green-50 border border-green-200 text-green-700'">
                            <span v-if="isGenerated">
                                ⚠️ Already generated — you can add missing employees only.
                            </span>
                            <span v-else>
                                ✅ Ready to generate for {{ selectedMonthLabel }}
                            </span>
                        </div> -->

                        <div v-if="form.month && form.year"
                            class="rounded-lg p-3 text-sm mb-4"
                            :class="{
                                'bg-red-50 border border-red-200 text-red-700'    : isLocked,
                                'bg-yellow-50 border border-yellow-200 text-yellow-700' : isGenerated && !isLocked,
                                'bg-green-50 border border-green-200 text-green-700'    : !isGenerated,
                            }">
                            <span v-if="isLocked">
                                🔒 {{ currentMonthStatus?.status === 'disbursed' ? 'Already Paid' : 'Already Approved' }}
                                — cannot regenerate.
                            </span>
                            <span v-else-if="isGenerated">
                                ⚠️ Already generated — you can add missing employees only.
                            </span>
                            <span v-else>
                                ✅ Ready for {{ selectedMonthLabel }}
                            </span>
                        </div>

                        <!-- Summary Preview -->
                        <!-- <div v-if="selectedEmployees.length > 0"
                             class="bg-blue-50 border border-blue-200 rounded-lg p-3 text-sm mb-5">
                            <p class="text-blue-800 font-medium">{{ selectedEmployees.length }} employees selected</p>
                            <p class="text-blue-600 mt-0.5">
                                Total Gross: ৳ {{ formatAmount(totalGross) }}
                            </p>
                        </div> -->
                        <!-- ── Summary Card ── -->
                        <div v-if="selectedEmployees.length > 0"
                             class="bg-indigo-50 border border-indigo-200 rounded-lg p-3 text-sm space-y-1.5">
                            <p class="font-semibold text-indigo-800 mb-2">
                                {{ selectedEmployees.length }} Employees Selected
                            </p>
                            <div class="flex justify-between text-gray-600">
                                <span>Total Gross</span>
                                <span class="font-medium">৳ {{ formatAmount(totalGross) }}</span>
                            </div>
                            <div class="flex justify-between text-red-500">
                                <span>PF Deduction</span>
                                <span class="font-medium">− ৳ {{ formatAmount(totalPfEmployee) }}</span>
                            </div>
                            <div class="flex justify-between text-green-700 border-t border-indigo-200 pt-1.5 font-semibold">
                                <span>Net Payable</span>
                                <span>৳ {{ formatAmount(totalNetPayable) }}</span>
                            </div>
                        </div>

                        <!-- <button
                            @click="submit"
                            :disabled="form.processing || !form.month || !form.year || selectedEmployees.length === 0"
                            class="w-full py-2.5 bg-blue-900 text-white rounded-lg text-sm font-medium hover:bg-blue-800 disabled:opacity-50 disabled:cursor-not-allowed"
                        >
                            <span v-if="form.processing">⏳ Generating...</span>
                            <span v-else>⚡ Generate Payroll</span>
                        </button> -->

                        <button
                            @click="submit"
                            :disabled="form.processing || !form.month || !form.year || selectedEmployees.length === 0 || isLocked"
                            class="w-full py-2.5 mt-4 text-white rounded-lg text-sm font-medium transition
                                disabled:opacity-50 disabled:cursor-not-allowed"
                            :class="isLocked ? 'bg-gray-400 cursor-not-allowed' : 'bg-blue-900 hover:bg-blue-800'">

                            <span v-if="form.processing">⏳ Processing...</span>
                            <span v-else-if="isLocked">🔒 Already Paid</span>
                            <span v-else-if="isGenerated">➕ Add Missing Employees</span>
                            <span v-else>⚡ Generate Payroll</span>
                        </button>
                    </div>
                </div>

                <!-- Right: Employee List -->
                <div class="lg:col-span-3">
                    <div class="bg-white rounded-xl border shadow-sm overflow-hidden">
                        <div class="flex items-center justify-between p-4 border-b">
                            <h2 class="font-semibold text-gray-800">
                                Active Employees ({{ employees.length }})
                            </h2>
                            <div class="flex gap-2">
                                <button @click="selectAll"
                                        class="text-xs text-blue-600 hover:underline font-medium">
                                    Select All
                                </button>
                                <span class="text-gray-300">|</span>
                                <button @click="deselectAll"
                                        class="text-xs text-gray-500 hover:underline font-medium">
                                    Deselect All
                                </button>
                            </div>
                        </div>

                        <!-- Search -->
                        <div class="p-3 border-b">
                            <input v-model="search" type="text" placeholder="Search employee..."
                                   class="w-full border border-gray-200 rounded-lg px-3 py-1.5 text-sm text-gray-900 focus:outline-none focus:ring-2 focus:ring-blue-500" />
                        </div>

                        <div class="overflow-x-auto overflow-y-auto max-h-96">
                            <table class="min-w-[1100px] w-full text-sm">
                                <thead class="bg-gray-50 sticky top-0">
                                    <tr>
                                        <th class="px-4 py-2 w-10">
                                            <input type="checkbox"
                                                   :checked="allSelected"
                                                   @change="allSelected ? deselectAll() : selectAll()"
                                                   class="rounded border-gray-300" />
                                        </th>
                                        <th class="px-4 py-2 text-left text-xs font-semibold text-gray-500">Employee</th>
                                        <th class="px-4 py-2 text-left text-xs font-semibold text-gray-500">Dept</th>
                                        <th class="px-4 py-2 text-right text-xs font-semibold text-gray-500">Gross</th>
                                        <!-- PF Column -->
                                        <th class="px-3 py-2 text-center text-xs font-semibold text-indigo-600">
                                            PF Policy
                                        </th>
                                        <th class="px-3 py-2 text-right text-xs font-semibold text-red-500">
                                            PF Cut
                                        </th>
                                        <th class="px-3 py-2 text-right text-xs font-semibold text-green-600">
                                            Net Pay
                                        </th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <tr v-for="emp in filteredEmployees" :key="emp.id"
                                        class="border-t hover:bg-gray-50 cursor-pointer"
                                        @click="toggleEmployee(emp.id)">
                                        <td class="px-4 py-2.5">
                                            <input type="checkbox"
                                                   :checked="selectedEmployees.includes(emp.id)"
                                                   @click.stop="toggleEmployee(emp.id)"
                                                   class="rounded border-gray-300" />
                                        </td>
                                        <td class="px-4 py-2.5">
                                            <p class="font-medium text-gray-800">{{ emp.name }}</p>
                                            <p class="text-xs text-gray-400 font-mono">{{ emp.employee_id }}</p>
                                        </td>
                                        <td class="px-4 py-2.5 text-gray-500 text-xs">{{ emp.department }}</td>
                                        <td class="px-4 py-2.5 text-right font-medium text-gray-700">
                                            ৳ {{ formatAmount(emp.gross) }}
                                        </td>

                                        <!-- PF Policy Dropdown -->
                                        <td class="px-3 py-2.5 text-center" @click.stop>
                                            <select
                                                :value="pfOverrides[emp.id] ?? emp.pf_policy_id ?? ''"
                                                @change="onPfChange(emp.id, ($event.target as HTMLSelectElement).value)"
                                                class="text-xs rounded border border-indigo-200 px-2 py-1
                                                       bg-white text-gray-700 focus:outline-none focus:ring-1
                                                       focus:ring-indigo-400 min-w-[130px]">
                                                <option value="">— No PF —</option>
                                                <option v-for="p in pf_policies" :key="p.id" :value="p.id">
                                                    {{ p.label }} (৳{{ p.employee_contribution }})
                                                </option>
                                            </select>
                                        </td>

                                        <!-- PF Cut -->
                                        <td class="px-3 py-2.5 text-right text-red-500 font-medium text-xs">
                                            <span v-if="getPfEmployee(emp) > 0">
                                                − ৳ {{ formatAmount(getPfEmployee(emp)) }}
                                            </span>
                                            <span v-else class="text-gray-300">—</span>
                                        </td>

                                        <!-- Net Pay -->
                                        <td class="px-3 py-2.5 text-right font-semibold text-green-700 text-xs">
                                            ৳ {{ formatAmount(getNetSalary(emp)) }}
                                        </td>
                                    </tr>
                                    <tr v-if="filteredEmployees.length === 0">
                                        <td colspan="7" class="px-4 py-6 text-center text-gray-400">
                                            No employees found
                                        </td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>

            </div>
        </div>
    </AppLayout>
</template>


