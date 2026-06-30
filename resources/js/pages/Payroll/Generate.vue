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
    })

    const search            = ref('')
    const selectedEmployees = ref([])
    const currentYear       = new Date().getFullYear()

    const form = useForm({
        month:        new Date().getMonth() + 1,
        year:         currentYear,
        employee_ids: [],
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

    const totalGross = computed(() =>
        props.employees
            .filter(e => selectedEmployees.value.includes(Number(e.id)))
            .reduce((sum, e) => sum + (parseFloat(e.gross) || 0), 0)
    )

    const allSelected = computed(() =>
        filteredEmployees.value.length > 0 &&
        filteredEmployees.value.every(e => selectedEmployees.value.includes(Number(e.id)))
    )

    const selectedMonthLabel = computed(() => {
        const m = months.find(m => m.value == form.month)
        return m ? `${m.label} ${form.year}` : ''
    })

    const isGenerated = computed(() =>
        props.existing_months?.some(m => m.month == form.month && m.year == form.year)
    )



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

            <div class="grid grid-cols-1 lg:grid-cols-3 gap-5">

                <!-- Left: Month/Year Select -->
                <div class="lg:col-span-1">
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
                        <div v-if="form.month && form.year"
                             class="rounded-lg p-3 text-sm mb-5"
                             :class="isGenerated ? 'bg-yellow-50 border border-yellow-200 text-yellow-700' : 'bg-green-50 border border-green-200 text-green-700'">
                            <span v-if="isGenerated">
                                ⚠️ Already generated — you can add missing employees only.
                            </span>
                            <span v-else>
                                ✅ Ready to generate for {{ selectedMonthLabel }}
                            </span>
                        </div>

                        <!-- Summary Preview -->
                        <div v-if="selectedEmployees.length > 0"
                             class="bg-blue-50 border border-blue-200 rounded-lg p-3 text-sm mb-5">
                            <p class="text-blue-800 font-medium">{{ selectedEmployees.length }} employees selected</p>
                            <p class="text-blue-600 mt-0.5">
                                Total Gross: ৳ {{ formatAmount(totalGross) }}
                            </p>
                        </div>

                        <button
                            @click="submit"
                            :disabled="form.processing || !form.month || !form.year || selectedEmployees.length === 0"
                            class="w-full py-2.5 bg-blue-900 text-white rounded-lg text-sm font-medium hover:bg-blue-800 disabled:opacity-50 disabled:cursor-not-allowed"
                        >
                            <span v-if="form.processing">⏳ Generating...</span>
                            <span v-else>⚡ Generate Payroll</span>
                        </button>
                    </div>
                </div>

                <!-- Right: Employee List -->
                <div class="lg:col-span-2">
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

                        <div class="overflow-y-auto max-h-96">
                            <table class="w-full text-sm">
                                <thead class="bg-gray-50 sticky top-0">
                                    <tr>
                                        <th class="px-4 py-2 w-10">
                                            <input type="checkbox"
                                                   :checked="allSelected"
                                                   @change="allSelected ? deselectAll() : selectAll()"
                                                   class="rounded border-gray-300" />
                                        </th>
                                        <th class="px-4 py-2 text-left text-xs font-semibold text-gray-500">Employee</th>
                                        <th class="px-4 py-2 text-left text-xs font-semibold text-gray-500">Department</th>
                                        <th class="px-4 py-2 text-right text-xs font-semibold text-gray-500">Gross Salary</th>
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
                                    </tr>
                                    <tr v-if="filteredEmployees.length === 0">
                                        <td colspan="4" class="px-4 py-6 text-center text-gray-400">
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


