<script setup lang="ts">
import AppLayout from '@/layouts/AppLayout.vue'
import { Button } from '@/components/ui/button'
import { Input } from '@/components/ui/input'
import { Label } from '@/components/ui/label'
import { Head, useForm, Link, router } from '@inertiajs/vue3'
import { LoaderCircle } from 'lucide-vue-next'
import { computed, watch } from 'vue'
import { invoice } from '@/routes'
import { toast } from 'vue3-toastify'
import { type BreadcrumbItem } from '@/types';
import Treeselect from '@zanmato/vue3-treeselect'


import flatpickr from 'flatpickr'
import { ref, onMounted, onBeforeUnmount } from 'vue'

// import BaseModal from '@/components/ui/BaseModal.vue'
// import CreateVendorForm from '@/pages/sales/Partials/CreateVendorForm.vue'

const breadcrumbs: BreadcrumbItem[] = [
    {
        title: 'Edit Invoice',
        href: invoice().url,
    },
];

const invoiceDateInput = ref<HTMLInputElement | null>(null)
const dueDateInput = ref<HTMLInputElement | null>(null)
let invoiceFp: any = null
let dueFp: any = null



const props = defineProps<{
    invoices: any
    services: Array<any>
    serviceCat: Array<any>
    clients: Array<any>
    accounts: Array<any>
}>()

const form = useForm({
  invoice_no: props.invoices.invoice_no ?? '',
  item_type: props.invoices.item_type ?? '',
  client_id: props.invoices.client_id ?? '',
  currency: props.invoices.currency ?? '',
  invoice_date: props.invoices.invoice_date ?? '',
  due_date: props.invoices.due_date ?? '',
  notes: props.invoices.notes ?? '',
  vat: props.invoices.vat ?? 0,
  discount: props.invoices.discount ?? 0,
  sub_total: 0,
  total_amount: 0,

  items: props.invoices?.itemDetails.map((item: any) => ({
    id: item.id ?? null,
    category_id: item.category_id ?? '',
    service_id: item.service_id ?? '',
    quantity: Number(item.quantity),
    unit_price: Number(item.unit_price),
    remarks: item.remarks ?? ''
  })),

  jaccounts: props.invoices?.journal_entry?.details?.map(d => ({
        account_id: d.account_id,
        debit: Number(d.debit),
        credit: Number(d.credit),
        remarks: d.remarks ?? ''
    })) ?? []
})

const addRow = () => {
  form.items.push({
    id: null,
    category_id: '',
    service_id: '',
    quantity: 1,
    unit_price: 0,
    remarks: '',
  })
}


const removeRow = (index: number) => {
  if (form.items.length > 1) {
    form.items.splice(index, 1)
  }
}

const hasError = (field: string) => {
  return !!form.errors[field]
}

/* ---------------- Calculations ---------------- */
const subTotal = computed(() =>
  form.items.reduce(
    (sum, row) => sum + Number(row.quantity) * Number(row.unit_price),
    0
  )
)

const vatAmount = computed(() =>
  (subTotal.value * Number(form.vat || 0)) / 100
)

const discountAmount = computed(() =>
  Number(form.discount || 0)
)

const grandTotal = computed(() =>
  subTotal.value + vatAmount.value - discountAmount.value
)

//Journal

const addAccountRow = () => {
    form.jaccounts.push({ account_id: null, debit: 0, credit: 0, remarks: '' })
}

const removeAccountRow = (index: number) => {
    if (form.jaccounts.length > 1) {
        form.jaccounts.splice(index, 1)
    }
}
const totalDebit = computed(() => {
    return form.jaccounts.reduce((sum, row) => sum + Number(row.debit), 0)
})

const totalCredit = computed(() => {
    return form.jaccounts.reduce((sum, row) => sum + Number(row.credit), 0)
})

const isBalanced = computed(() => {
    return totalDebit.value === totalCredit.value && totalDebit.value > 0
})


let shownOnce = false
const submit = () => {
    form.sub_total = subTotal.value
    form.total_amount = grandTotal.value

    if (form.currency === 'USD') {
        form.jaccounts = []
    }
    form.put(`/invoice/update/${props.invoices.id}`, {
        preserveScroll: true,

        onError: () => {
            if (!shownOnce) {
                toast.error('Please fix the highlighted errors')
                shownOnce = true
            }
        },
        onSuccess: () => {
            toast.success('Invoice updated successfully')
            router.get(invoice().url)
        },
    })
}

onMounted(() => {
    console.log(props.invoices)
    const today = new Date()
    const formattedToday = today.toLocaleDateString('en-GB').split('/').join('-') // Format today's date as dd-mm-yyyy
    if (invoiceDateInput.value) {
        invoiceFp = flatpickr(invoiceDateInput.value, {
        dateFormat: 'd-m-Y',
        defaultDate: form.invoice_date
            ? form.invoice_date
            : new Date(),
        allowInput: true,
        disableMobile: true,
        maxDate: 'today',
        onChange: (_dates, dateStr) => {
            form.invoice_date = dateStr
        },
        })
    }

  // Due Date Picker
    if (dueDateInput.value) {
        dueFp = flatpickr(dueDateInput.value, {
        dateFormat: 'd-m-Y',
        minDate: formattedToday, // initially today
        defaultDate: form.due_date ? form.due_date : null,
        onChange: (_, dateStr) => {
            form.due_date = dateStr
        },
    })
  }
})

onBeforeUnmount(() => {
  if (invoiceFp) invoiceFp.destroy()
  if (dueFp) dueFp.destroy()
})

const getAvailableServices = (rowIndex: number, categoryId: number | string) => {
  const selectedServiceIds = form.items
    .filter((_, i) => i !== rowIndex)
    .map(item => item.service_id)

  return props.services.filter(
    service =>
      service.category_id === categoryId &&
      !selectedServiceIds.includes(service.id)
  )
}

const billingCycleLabel = (cycle) => {
  if (cycle === 'one_time') return 'One Time'
  if (cycle === 'yearly') return 'Yearly'
  if (cycle === 'monthly') return 'Monthly'
  return '-'
}

function buildTree(list) {
    const map = {}
    const roots = []

    // First pass
    list.forEach(item => {
        map[item.id] = {
            id: Number(item.id),
            label: item.account_name,
            parent_id: item.parent_id ? Number(item.parent_id) : null,
            children: []
        }
    })

    // Second pass (attach children)
    list.forEach(item => {
        const id = Number(item.id)
        const parentId = item.parent_id ? Number(item.parent_id) : null

        if (parentId && map[parentId]) {
            map[parentId].children.push(map[id])
        } else {
            roots.push(map[id])
        }
    })

    // 🔥 Remove empty children property
    function clean(nodes) {
        nodes.forEach(node => {
            if (node.children.length === 0) {
                delete node.children   // ← only here delete
            } else {
                clean(node.children)
            }
        })
    }

    clean(roots)

    return roots
}

const treeOptions = computed(() => {
    if (!props.accounts) return []
    return buildTree(props.accounts)
})

const originalJAccounts = ref(
    props.invoices?.journal_entry?.details?.map(d => ({
        account_id: d.account_id,
        debit: Number(d.debit),
        credit: Number(d.credit),
        remarks: d.remarks ?? ''
    })) ?? []
)

watch(
    () => form.currency,
    (currency) => {

        if (currency === 'USD') {
            form.jaccounts = [];
        }

        if (currency === 'BDT' && form.jaccounts.length === 0) {
            form.jaccounts = [...originalJAccounts.value];

            if (form.jaccounts.length === 0) {
                form.jaccounts = [
                    {
                        account_id: null,
                        debit: 0,
                        credit: 0,
                        remarks: ''
                    },
                    {
                        account_id: null,
                        debit: 0,
                        credit: 0,
                        remarks: ''
                    }
                ];
            }
        }
    }
)


</script>


<template>
    <Head class="text-indigo-900 font-medium" title="Update Invoice"/>
    <AppLayout :breadcrumbs="breadcrumbs">
        <!-- <AuthBase title="Create an account" description="Enter your details below to create your account"> -->
        <div class="flex h-full flex-1 flex-col gap-4 overflow-x-auto rounded-xl p-4">

            <div class="flex items-center gap-3 justify-end">
                <Link :href="invoice()">
                    <button
                        class="px-5 py-2 bg-red-600 text-white rounded-lg shadow font-semibold hover:bg-blue-900 h-10"
                    >
                        Back
                    </button>
                </Link>
            </div>

            <div class="overflow-x-auto rounded-xl border border-gray-200 bg-blue-30 shadow-sm p-6">
                <form
                    :form="form"
                    @submit.prevent="submit"
                    class="space-y-6"
                >

                    <!-- Vendor Info -->
                    <div class="grid grid-cols-1 md:grid-cols-3 gap-6">

                        <div class="grid gap-2">
                            <Label class="text-indigo-900 font-medium">Invoice No</Label>
                            <Input v-model="form.invoice_no"
                                placeholder="Purchase no"
                                readonly
                                class="w-full rounded-md border border-indigo-200 bg-gray-100 px-3 py-2
                                    text-sm text-gray-900 cursor-not-allowed" />
                        </div>

                        <div class="grid gap-2">
                            <Label class="text-indigo-900 font-medium">Invoice Date</Label>
                            <input
                            ref="invoiceDateInput"
                            type="text"
                            placeholder="Select purchase date"
                            class="w-full rounded-md border border-indigo-200 bg-white px-3 py-2
                                    text-sm text-gray-900 focus:border-indigo-500 focus:ring-1 focus:ring-indigo-500"
                            />
                        </div>

                        <div class="grid gap-2">
                            <Label class="text-indigo-900 font-medium">Due Date</Label>
                            <input
                            ref="dueDateInput"
                            type="text"
                            placeholder="Select purchase date"
                            class="w-full rounded-md border border-indigo-200 bg-white px-3 py-2
                                    text-sm text-gray-900 focus:border-indigo-500 focus:ring-1 focus:ring-indigo-500"
                            />
                        </div>
                    </div>

                    <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
                        <div class="grid gap-2">
                            <Label class="text-indigo-900 font-medium">Sales Type</Label>
                            <select v-model="form.item_type"
                                @change="form.clearErrors('item_type')"
                                :class="[
                                    'bg-color border placeholder-gray-400 text-gray-900 rounded-md shadow-sm py-2 px-3',
                                    hasError('item_type')
                                        ? 'border-red-500 focus:border-red-500 focus:ring-red-500'
                                        : 'border-indigo-200 focus:border-indigo-500 focus:ring-indigo-500'
                                ]">
                                <option value="">-- Select  --</option>
                                <option value="Service">Service</option>
                                <option value="Product">Product</option>
                            </select>
                        </div>


                        <div class="grid gap-2">
                            <Label class="text-indigo-900 font-medium">Client <span class="text-red-500">*</span></Label>
                            <select v-model="form.client_id"
                                @change="form.clearErrors('client_id')"
                                :class="[
                                    'bg-color border placeholder-gray-400 text-gray-900 rounded-md shadow-sm py-2 px-3',
                                    hasError('client_id')
                                        ? 'border-red-500 focus:border-red-500 focus:ring-red-500'
                                        : 'border-indigo-200 focus:border-indigo-500 focus:ring-indigo-500'
                                ]">
                                <option value="">-- Select client  --</option>
                                <option v-for="client in clients"
                                    :key="client.id"
                                    :value="client.id">
                                    {{ client.name }}
                                </option>
                            </select>
                        </div>

                        <div class="grid gap-2">
                            <Label class="text-indigo-900 font-medium">Currency<span class="text-red-500">*</span></Label>
                            <select v-model="form.currency"
                                @change="form.clearErrors('currency')"
                                :class="[
                                    'bg-color border placeholder-gray-400 text-gray-900 rounded-md shadow-sm py-2 px-3',
                                    hasError('currency')
                                        ? 'border-red-500 focus:border-red-500 focus:ring-red-500'
                                        : 'border-indigo-200 focus:border-indigo-500 focus:ring-indigo-500'
                                ]">
                                <option value="BDT">BDT</option>
                                <option value="USD">USD</option>
                            </select>
                        </div>
                    </div>

                    <div class="grid grid-cols-1 md:grid-cols-1 gap-6 items-start">

                        <div class="grid gap-2">
                            <Label class="text-indigo-900 font-medium">Notes</Label>
                             <textarea
                                id="narration"
                                v-model="form.notes"
                                rows="3"
                                placeholder="Write remarks here..."
                                class="w-full rounded-lg border border-indigo-200 bg-white px-3 py-2 text-sm text-gray-900
                                    placeholder-gray-400 shadow-sm
                                    focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500 focus:outline-none
                                    transition duration-150 ease-in-out resize-none"
                            ></textarea>
                        </div>

                    </div>


                    <div class="mt-6">
                        <h2 class="text-xl font-bold text-gray-800 tracking-wide">
                           📦 Item / Service Entry
                        </h2>
                    </div>

                    <div class="overflow-x-auto rounded-xl border border-gray-200 shadow-sm">
                        <table class="w-full border-collapse text-sm">
                            <thead class="bg-slate-100 border-b">
                                <tr>
                                    <th class="px-4 py-3 text-left font-semibold text-slate-700 w-[23%]">
                                       Category
                                    </th>
                                    <th class="px-4 py-3 text-left font-semibold text-slate-700 w-[25%]">
                                        Items
                                    </th>
                                    <th class="px-4 py-3 text-center font-semibold text-slate-700 w-[10%]">
                                        Qty
                                    </th>
                                    <th class="px-4 py-3 text-right font-semibold text-slate-700 w-[13%]">
                                        Unit Price
                                    </th>
                                    <th class="px-4 py-3 text-left font-semibold text-slate-700 w-[24%]">
                                        Remarks
                                    </th>
                                    <th class="px-4 py-3 text-right font-semibold text-slate-700 w-[15%]">
                                        Amount
                                    </th>
                                    <th class="px-4 py-3 text-center font-semibold text-slate-700 w-[10%]">
                                        Action
                                    </th>
                                </tr>
                            </thead>

                            <tbody>
                                <tr
                                v-for="(row, index) in form.items"
                                :key="index"
                                class="border-b last:border-0 hover:bg-slate-50 transition"
                                >

                                <td class="px-4 py-3">
                                    <input type="hidden" v-model="row.id">
                                    <select
                                    v-model="row.category_id"
                                    @change="row.service_id = ''; form.clearErrors(`items.${index}.category_id`)"
                                    :class="[
                                        'w-full rounded-md border bg-white px-3 py-2 text-sm text-gray-900 placeholder-gray-400 focus:ring-1',
                                        form.errors[`items.${index}.category_id`]
                                        ? 'border-red-500 focus:border-red-500 focus:ring-red-500'
                                        : 'border-slate-300 focus:border-indigo-500 focus:ring-indigo-500'
                                    ]"
                                    >
                                    <option value="">Select category</option>
                                    <option
                                        v-for="category in serviceCat"
                                        :key="category.id"
                                        :value="category.id"
                                    >
                                        {{ category.name }}
                                    </option>
                                    </select>
                                </td>
                                <!-- Service -->
                                <td class="px-4 py-3">
                                    <select
                                        v-model="row.service_id"
                                        @change="form.clearErrors(`items.${index}.service_id`)"
                                        :class="[
                                            'w-full rounded-md px-3 py-2 border bg-white text-sm text-gray-900 placeholder-gray-400',
                                            form.errors[`items.${index}.service_id`]
                                            ? 'border-red-500'
                                            : 'border-slate-300 focus:border-indigo-500 focus:ring-1 focus:ring-indigo-500'
                                        ]"
                                        >
                                        <option value="">Select items</option>

                                        <option
                                            v-for="service in getAvailableServices(index, row.category_id)"
                                            :key="service.id"
                                            :value="service.id"
                                        >
                                            {{ service.name }} - {{ service.service_type ?? '-' }} ( {{ billingCycleLabel(service.billing_cycle) }} )
                                        </option>
                                    </select>

                                </td>

                                <!-- Qty -->
                                <td class="px-4 py-3 text-center">
                                    <Input
                                    type="number"
                                    min="1"
                                    v-model.number="row.quantity"
                                    class="text-center text-black bg-white"
                                    style="background: white;"
                                    />
                                </td>

                                <!-- Unit Price -->
                                <td class="px-4 py-3 text-right">
                                    <Input
                                    type="number"
                                    min="0"
                                    step="0.01"
                                    v-model.number="row.unit_price"
                                    class="text-right bg-white text-black"
                                    style="background: white;"
                                    />
                                </td>

                                <!-- Remarks -->
                                <td class="px-4 py-3">
                                    <Input
                                        type="text"
                                        v-model="row.remarks"
                                        placeholder="Remarks..."
                                        class="text-left bg-white text-black"
                                        style="background: white;"
                                    />
                                </td>

                                <!-- Amount -->
                                <td class="px-4 py-3 text-right font-semibold text-slate-800">
                                    {{ (row.quantity * row.unit_price).toLocaleString() }}
                                </td>

                                <!-- Action -->
                                <td class="px-4 py-3 text-center">
                                    <button
                                    type="button"
                                    @click="removeRow(index)"
                                    class="inline-flex items-center justify-center rounded-md
                                            text-red-600 hover:bg-red-50 p-2 transition"
                                    title="Remove"
                                    >
                                    ✕
                                    </button>
                                </td>
                                </tr>
                            </tbody>

                            <!-- Footer -->
                            <tfoot>
                                <!-- Sub Total -->
                                <tr class="bg-slate-50 border-t">
                                    <td colspan="5" class="px-4 py-2 text-right font-semibold text-slate-700">
                                        Sub Total
                                    </td>
                                    <td colspan="3" class="px-4 py-2 text-left font-semibold text-slate-900">
                                        {{ form.currency }} {{ subTotal.toFixed(2) }}
                                    </td>
                                </tr>

                                <!-- VAT INPUT -->
                                <tr class="bg-slate-50">
                                    <td colspan="5" class="px-4 py-2 text-right font-semibold text-slate-700">
                                        VAT (%)
                                    </td>
                                    <td colspan="3" class="px-4 py-2 text-left">
                                        <div class="flex items-center gap-2">
                                            <input
                                                type="number"
                                                min="0"
                                                step="0.01"
                                                v-model.number="form.vat"
                                                class="w-24 rounded-md border border-slate-300 px-2 py-1 text-sm text-right text-black"
                                            />
                                            <span class="text-slate-600">
                                                = {{ Number(vatAmount) }}
                                            </span>
                                        </div>
                                    </td>
                                </tr>

                                <!-- Discount INPUT -->
                                <tr class="bg-slate-50">
                                    <td colspan="5" class="px-4 py-2 text-right font-semibold text-slate-700">
                                        Discount
                                    </td>
                                    <td colspan="3" class="px-4 py-2 text-left">
                                        <div class="flex items-center gap-2">
                                            <input
                                                type="number"
                                                min="0"
                                                step="0.01"
                                                v-model.number="form.discount"
                                                class="w-24 rounded-md border border-slate-300 px-2 py-1 text-sm text-right text-black"
                                            />
                                        </div>
                                    </td>
                                </tr>

                                <!-- Grand Total -->
                                <tr class="bg-slate-100 border-t">
                                    <td colspan="5" class="px-4 py-3 text-right text-lg font-bold text-slate-800">
                                        Grand Total
                                    </td>
                                    <td colspan="3" class="px-4 py-3 text-left text-lg font-bold text-indigo-900">
                                        {{ form.currency }} {{ grandTotal.toFixed(2) }}

                                        <!-- <div v-if="form.currency === 'USD'" class="text-sm text-gray-500">
                                            ≈ BDT {{ grandTotalBDT.toFixed(2) }}
                                        </div> -->
                                    </td>
                                </tr>
                            </tfoot>

                        </table>
                    </div>

                    <!-- Add Row -->
                    <div class="mt-4 flex justify-end">
                        <button
                        type="button"
                        @click="addRow"
                        class="inline-flex items-center gap-2 rounded-lg
                                 px-4 py-2 text-sm font-semibold text-white
                                 transition  bg-red-600  hover:bg-blue-900"
                        >
                        + Add Service
                        </button>
                    </div>

                    <!-- Journal Table -->
                    <div v-if="form.currency === 'BDT'">
                        <div class="mt-6">
                            <h2 class="text-xl font-bold text-gray-800 tracking-wide">
                                🏦 Accounting Entry
                            </h2>
                        </div>
                        <div class="overflow-x-auto rounded-xl border border-gray-200 shadow-sm">
                            <table class="w-full border-collapse text-sm">
                                <thead class="bg-slate-100 border-b">
                                    <tr>
                                        <th class="px-4 py-3 text-left text-slate-700 w-[30%]">Account</th>
                                        <th class="px-4 py-3 text-right text-slate-700 w-[15%]">Debit</th>
                                        <th class="px-4 py-3 text-right text-slate-700 w-[15%]">Credit</th>
                                        <th class="px-4 py-3 text-left text-slate-700 w-[30%]">Remarks</th>
                                        <th class="px-4 py-3 text-center text-slate-700 w-[10%]">Action</th>
                                    </tr>
                                </thead>

                                <tbody>
                                    <tr v-for="(row,index) in form.jaccounts"
                                        :key="index"
                                        class="border-b hover:bg-slate-50">

                                        <td class="px-4 py-3">
                                            <Treeselect
                                                v-model="row.account_id"
                                                :options="treeOptions"
                                                :multiple="false"
                                                :disable-branch-nodes="true"
                                                :searchable="true"
                                                :clearable="true"
                                                placeholder="Select Account"
                                                class="text-gray-900"
                                            />
                                        </td>

                                        <td class="px-4 py-3 text-right">
                                            <Input type="number" step="0.01"
                                                min="0"
                                                v-model.number="row.debit"
                                                class="text-right text-black bg-white"
                                                style="background: white;" />
                                        </td>

                                        <td class="px-4 py-3 text-right">
                                            <Input type="number" step="0.01"
                                                v-model.number="row.credit"
                                                min="0"
                                                class="text-right text-black bg-white"
                                                style="background: white;" />
                                        </td>

                                        <td class="px-4 py-3">
                                            <Input v-model="row.remarks" class="text-left text-black bg-white"
                                        style="background: white;"/>
                                        </td>

                                        <td class="px-4 py-3 text-center">
                                            <button type="button"
                                                @click="removeAccountRow(index)"
                                                class="text-red-600 hover:bg-red-50 p-2 rounded-md">
                                                ✕
                                            </button>
                                        </td>
                                    </tr>
                                </tbody>
                                <!-- Footer -->
                                <tfoot>
                                    <tr class="bg-slate-50 border-t">
                                        <td class="px-4 py-4 text-right font-semibold">
                                            Total
                                        </td>
                                        <td class="px-4 py-4 text-right font-bold text-indigo-900">
                                            {{ totalDebit.toFixed(2) }}
                                        </td>
                                        <td class="px-4 py-4 text-right font-bold text-indigo-900">
                                            {{ totalCredit.toFixed(2) }}
                                        </td>
                                        <td colspan="2" class="px-4 py-4 text-center">
                                            <span v-if="isBalanced"
                                                class="text-green-600 font-semibold">
                                                Balanced
                                            </span>
                                            <span v-else
                                                class="text-red-600 font-semibold">
                                                Not Balanced
                                            </span>
                                        </td>
                                    </tr>
                                </tfoot>
                            </table>
                        </div>
                        <!-- Add Row -->
                        <div class="mt-4 flex justify-end">
                            <button type="button"
                                @click="addAccountRow"
                                class="px-4 py-2 bg-red-600 text-white rounded-lg hover:bg-blue-900">
                                + Add Account
                            </button>
                        </div>

                    </div>

                    <!-- Submit -->
                    <Button
                        type="submit"
                        class="w-full md:w-auto px-6 bg-blue-900 text-white font-semibold hover:bg-blue-600"
                        :disabled="form.processing"
                    >
                        <LoaderCircle v-if="form.processing" class="h-4 w-4 animate-spin mr-2 inline" />
                        Update Voucher
                    </Button>

                </form>

            </div>
        </div>

    </AppLayout>
</template>
