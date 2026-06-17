<script setup lang="ts">
import AppLayout from '@/layouts/AppLayout.vue'
import { Button } from '@/components/ui/button'
import { Input } from '@/components/ui/input'
import { Label } from '@/components/ui/label'
import { Head, useForm, Link } from '@inertiajs/vue3'
import { LoaderCircle } from 'lucide-vue-next'
import { computed, ref, onMounted, onBeforeUnmount } from 'vue'
import { sales } from '@/routes'
import { toast } from 'vue3-toastify'
import { type BreadcrumbItem } from '@/types'
import flatpickr from 'flatpickr'
import Treeselect from '@zanmato/vue3-treeselect'

//import BaseModal from '@/components/ui/BaseModal.vue'
//import CreateVendorForm from '@/pages/purchase/Partials/CreateVendorForm.vue'

/* ---------------- Breadcrumb ---------------- */
const breadcrumbs: BreadcrumbItem[] = [
  { title: 'Create Sales Voucher', href: sales().url },
]

/* ---------------- Props ---------------- */
const props = defineProps<{
  invoice_no: string
  services: Array<any>
  serviceCat: Array<any>
  vendors: Array<any>
  clients: Array<any>
  banks: Array<any>
  branches: Array<any>
  mobileBanking: Array<any>
  mobileAccount: Array<any>
  accounts: Array<any>
}>()

/* ---------------- Date Picker ---------------- */
const voucherDateInput = ref<HTMLInputElement | null>(null)
let fp: any = null

/* ---------------- Modal ---------------- */
// const showModal = ref(false)
// const selectedVendor = ref<any>(null)

// const openCreateModal = () => {
//   selectedVendor.value = null
//   showModal.value = true
// }

/* ---------------- FORM ---------------- */
const form = useForm({
  invoice_no: '',
  item_type: 'Service',
  vendor_id: '',
  client_id: '',
  invoice_date: '',
  status: 'pending',
  payment_type: '',
  remarks: '',

  currency: 'BDT',
  exchange_rate: '',

  sub_total: 0,
  discount: 0,
  vat: 0,
  total_amount: 0,
  total_amount_bdt: 0,

  bank_id: '',
  branch_id: '',
  account_no: '',

  mobile_bank_id: '',
  mobile_account_id: '',
  mobile_account_no: '',

  items: [
    {
      category_id: '',
      service_id: '',
      quantity: 1,
      unit_price: 0,
    },
  ],

  jaccounts: [
    {
        account_id: null,
        debit: 0,
        credit: 0,
        remarks: '',
    }
  ],
})

const hasError = (field: string) => {
  return !!form.errors[field]
}
/* ---------------- Rows ---------------- */
const addRow = () => {
  form.items.push({
    category_id: '',
    service_id: '',
    quantity: 1,
    unit_price: 0,
  })
}

const removeRow = (index: number) => {
  if (form.items.length > 1) {
    form.items.splice(index, 1)
  }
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

const grandTotalBDT = computed(() => {
  if (form.currency === 'USD') {
    return grandTotal.value * Number(form.exchange_rate || 1)
  }
  return grandTotal.value
})
/* ---------------- Helpers ---------------- */
const showBankFields = computed(() => {
  return ['Card', 'Bank Deposit', 'Cheque'].includes(form.payment_type)
})



const setAccountNo = () => {
  const branch = props.branches.find(
    b => b.id === form.branch_id
  )

  if (branch) {
    form.account_no = `${branch.account_type}-${branch.bank_account_no}`
  } else {
    form.account_no = ''
  }
}

const showMobileBankFields = computed(() => {
  return form.payment_type === 'Mobile Banking'
})

const setMobileAccount = () => {
  const account = props.mobileAccount.find(
    m => m.id === form.mobile_account_id
  )

  if (account) {
    form.mobile_account_no = `${account.account_type}-${account.bank_account_no}`
  } else {
    form.mobile_account_no = ''
  }
}

const onPaymentTypeChange = () => {
  form.clearErrors('payment_type')

  if (!showBankFields.value) {
    form.bank_id = ''
    form.branch_id = ''
    form.account_no = ''
    form.clearErrors(['bank_id', 'branch_id', 'account_no'])
  }

  if (!showMobileBankFields.value) {
    form.mobile_bank_id = ''
    form.mobile_account_id = ''
    form.mobile_account_no = ''
    form.clearErrors(['mobile_bank_id', 'mobile_account_id','mobile_account_no'])
  }
}

const getAvailableServices = (rowIndex: number, categoryId: number | string) => {
  const selected = form.items
    .filter((_, i) => i !== rowIndex)
    .map(item => item.service_id)

  return props.services.filter(
    s => s.category_id === categoryId && !selected.includes(s.id)
  )
}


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

// onError: () => {
//   nextTick(() => {
//     const el = document.querySelector('[class*="border-red-500"]')
//     el?.scrollIntoView({ behavior: 'smooth', block: 'center' })
//   })
// }


/* ---------------- Submit ---------------- */
let shownOnce = false
const submit = () => {
    // if (!isBalanced.value) {
    //     toast.error("Debit & Credit must be equal")
    //     return
    // }
  form.sub_total = Number(subTotal.value) || 0
  form.vat = Number(vatAmount.value) || 0
  form.discount = Number(discountAmount.value) || 0
  form.total_amount = Number(grandTotal.value) || 0
  form.total_amount_bdt = Number(grandTotalBDT.value) || 0

  form.post('/sales/store', {
    preserveScroll: true,

    onError: () => {
      if (!shownOnce) {
        toast.error('Please fix the highlighted errors')
        shownOnce = true
      }
    },

    onSuccess: () => {
      toast.success('Sales created successfully')
      form.reset()
    },

    // onError: (errors) => {
    //   console.error(errors)
    //   toast.error('Please fix the errors')
    // },
  })
}


/* ---------------- Mounted ---------------- */
onMounted(() => {
  form.invoice_no = props.invoice_no

  const today = new Date()
  const formattedToday = today.toLocaleDateString('en-GB').split('/').join('-')
  form.invoice_date = formattedToday

  if (voucherDateInput.value) {
    fp = flatpickr(voucherDateInput.value, {
      dateFormat: 'd-m-Y',
      defaultDate: formattedToday,
      maxDate: 'today',
      onChange: (_, dateStr) => (form.invoice_date = dateStr),
    })
  }
})

onBeforeUnmount(() => {
  if (fp) fp.destroy()
})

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
            account_type: item.account_type,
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
</script>



<template>
    <Head class="text-indigo-900 font-medium" title="Create Purchase Voucher"/>
    <AppLayout :breadcrumbs="breadcrumbs">
        <!-- <AuthBase title="Create an account" description="Enter your details below to create your account"> -->
        <div class="flex h-full flex-1 flex-col gap-4 overflow-x-auto rounded-xl p-4">

            <div class="flex items-center gap-3 justify-end">
                <Link :href="sales()">
                    <button
                        class="px-5 py-2 bg-red-600 text-white rounded-lg shadow font-semibold hover:bg-blue-900 h-10"
                    >
                        Back
                    </button>
                </Link>

                <!-- <button
                    @click="openCreateModal"
                    class="px-5 py-2 bg-blue-900 text-white rounded-lg shadow font-semibold hover:bg-blue-600 h-10"
                >
                    Add New Vendor
                </button> -->
            </div>

            <div class="overflow-x-auto rounded-xl border border-gray-200 bg-blue-30 shadow-sm p-6">
                <form
                    :form="form"
                    @submit.prevent="submit"
                    class="space-y-6"
                >

                    <!-- Vendor Info -->
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">

                        <div class="grid gap-2">
                            <Label class="text-indigo-900 font-medium">Sales No</Label>
                            <Input v-model="form.invoice_no"
                                placeholder="Purchase no"
                                readonly
                                class="w-full rounded-md border border-indigo-200 bg-gray-100 px-3 py-2
                                    text-sm text-gray-900 cursor-not-allowed" />
                        </div>
                        <div class="grid gap-2">
                            <Label class="text-indigo-900 font-medium">Sales Type</Label>
                            <select v-model="form.item_type"
                                class="bg-color border border-indigo-200 placeholder-gray-400 text-gray-900 focus:border-indigo-500 focus:ring-indigo-500 rounded-md shadow-sm py-2 px-3">
                                <option value="">-- Select  --</option>
                                <option value="Service">Service</option>
                                <option value="Product">Product</option>
                            </select>
                        </div>
                        <div class="grid gap-2">
                            <Label class="text-indigo-900 font-medium">Vendor<span class="text-red-500">*</span></Label>
                            <select v-model="form.vendor_id"
                            @change="form.clearErrors('vendor_id')"
                            :class="[
                                'bg-color border placeholder-gray-400 text-gray-900 rounded-md shadow-sm py-2 px-3',
                                hasError('vendor_id')
                                    ? 'border-red-500 focus:border-red-500 focus:ring-red-500'
                                    : 'border-indigo-200 focus:border-indigo-500 focus:ring-indigo-500'
                            ]">
                                <option value="">-- Select Vendor  --</option>
                                <option v-for="vendor in vendors"
                                    :key="vendor.id"
                                    :value="vendor.id">
                                    {{ vendor.name }}
                                </option>
                            </select>

                        </div>

                        <div class="grid gap-2">
                            <Label class="text-indigo-900 font-medium">Client<span class="text-red-500">*</span></Label>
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
                    </div>
                     <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                        <div class="grid gap-2">
                            <Label class="text-indigo-900 font-medium">Sales Date</Label>
                            <input
                            ref="voucherDateInput"
                            type="text"
                            placeholder="Select purchase date"
                            class="w-full rounded-md border border-indigo-200 bg-white px-3 py-2
                                    text-sm text-gray-900 focus:border-indigo-500 focus:ring-1 focus:ring-indigo-500"
                            />
                        </div>

                        <div class="grid gap-2">
                            <Label class="text-indigo-900 font-medium">Payment Status</Label>
                            <select v-model="form.status"
                                class="bg-color border border-indigo-200 placeholder-gray-400 text-gray-900 focus:border-indigo-500 focus:ring-indigo-500 rounded-md shadow-sm py-2 px-3">
                                <option value="">-- Select Status  --</option>
                                <option value="pending">Pending</option>
                                <option value="paid">Paid</option>
                                <option value="partial">Partial</option>
                            </select>

                        </div>
                    </div>

                    <div class="grid grid-cols-1 md:grid-cols-2 gap-6 items-start">
                        <div class="grid gap-2">
                            <Label class="text-indigo-900 font-medium">Payment Type<span class="text-red-500">*</span></Label>
                            <select v-model="form.payment_type"
                                @change="onPaymentTypeChange"
                                :class="[
                                    'bg-color border placeholder-gray-400 text-gray-900 rounded-md shadow-sm py-2 px-3',
                                    hasError('payment_type')
                                        ? 'border-red-500 focus:border-red-500 focus:ring-red-500'
                                        : 'border-indigo-200 focus:border-indigo-500 focus:ring-indigo-500'
                                ]">
                                <option value="">-- Select a type  --</option>
                                <option value="Cash" >Cash</option>
                                <option value="Cheque">Cheque</option>
                                <option value="Bank Deposit">Bank Deposit</option>
                                <option value="Card">Card</option>
                                <option value="Mobile Banking">Mobile Banking</option>
                                <option value="Other">Other</option>
                            </select>

                        </div>

                         <div class="grid gap-2">
                            <Label class="text-indigo-900 font-medium">Currency</Label>

                            <!-- Dynamic grid -->
                            <div
                                class="grid gap-3"
                                :class="form.currency === 'USD' ? 'grid-cols-2' : 'grid-cols-1'"
                            >
                                <!-- Currency -->
                                <select
                                    v-model="form.currency"
                                    class="bg-color border border-indigo-200 placeholder-gray-400 text-gray-900
                                        focus:border-indigo-500 focus:ring-indigo-500 rounded-md shadow-sm py-2 px-3"
                                >
                                    <option value="BDT">BDT</option>
                                    <option value="USD">USD</option>
                                </select>

                                <!-- Exchange Rate -->
                                <input
                                    v-if="form.currency === 'USD'"
                                    type="number"
                                    step="0.01"
                                    min="0"
                                    v-model.number="form.exchange_rate"
                                    placeholder="Exchange Rate"
                                    class="w-full rounded-md border border-indigo-200 bg-white px-3 py-2
                                        text-sm text-gray-900 focus:border-indigo-500 focus:ring-1 focus:ring-indigo-500"
                                />
                            </div>
                        </div>

                    </div>

                    <div v-if="showBankFields" class="grid grid-cols-1 md:grid-cols-3 gap-6">
                        <!-- Bank -->
                        <div class="grid gap-2">
                            <Label class="text-indigo-900 font-medium">Bank<span class="text-red-500">*</span></Label>
                            <select v-model="form.bank_id"
                            @change="
                                form.branch_id = '';
                                form.account_no = '';
                                form.clearErrors('bank_id')
                            "
                            :class="[
                                'bg-color border placeholder-gray-400 text-gray-900 rounded-md shadow-sm py-2 px-3',
                                hasError('bank_id')
                                    ? 'border-red-500 focus:border-red-500 focus:ring-red-500'
                                    : 'border-indigo-200 focus:border-indigo-500 focus:ring-indigo-500'
                            ]"
                            >
                            <option value="">-- Select Bank --</option>
                            <option v-for="bank in banks" :key="bank.id" :value="bank.id">
                                {{ bank.bank_name }}
                            </option>
                            </select>

                        </div>

                        <!-- Branch -->
                        <div class="grid gap-2" v-if="form.bank_id">
                            <Label class="text-indigo-900 font-medium">Branch<span class="text-red-500">*</span></Label>
                            <select
                            v-model="form.branch_id"
                            @change="form.clearErrors('branch_id'); setAccountNo()"
                            :class="[
                                'bg-color border placeholder-gray-400 text-gray-900 rounded-md py-2 px-3',
                                hasError('branch_id')
                                ? 'border-red-500'
                                : 'border-indigo-200'
                            ]"
                            >
                            <option value="">-- Select Branch --</option>
                            <option
                                v-for="branch in branches.filter(b => b.bank_id === form.bank_id)"
                                :key="branch.id"
                                :value="branch.id"
                            >
                                {{ branch.name }} ({{ branch.account_holder_type }})
                            </option>
                            </select>

                        </div>

                        <!-- Account No (from branch) -->
                        <div class="grid gap-2" v-if="form.branch_id">
                            <Label class="text-indigo-900 font-medium">Account No<span class="text-red-500">*</span></Label>

                            <input
                            type="text"
                            v-model="form.account_no"
                            readonly
                            :class="[
                                'w-full rounded-md px-3 py-2 bg-gray-100 text-gray-900',
                                hasError('account_no')
                                ? 'border border-red-500'
                                : 'border border-indigo-200'
                            ]"
                            />
                        </div>

                    </div>

                    <!-- Mobile Banking (Bkash) -->
                    <div v-if="showMobileBankFields" class="grid grid-cols-1 md:grid-cols-3 gap-6">

                        <!-- Mobile Banking -->
                        <div class="grid gap-2">
                            <Label class="text-indigo-900 font-medium">
                                Mobile Banking<span class="text-red-500">*</span>
                            </Label>

                            <select
                                v-model="form.mobile_bank_id"
                                @change="
                                    form.mobile_account_id = '';
                                    form.mobile_account_no = '';
                                    form.clearErrors('mobile_bank_id')
                                "
                                :class="[
                                    'bg-color border placeholder-gray-400 text-gray-900 rounded-md shadow-sm py-2 px-3',
                                    hasError('mobile_bank_id')
                                        ? 'border-red-500 focus:border-red-500 focus:ring-red-500'
                                        : 'border-indigo-200 focus:border-indigo-500 focus:ring-indigo-500'
                                ]"
                            >
                                <option value="">-- Select Mobile Banking --</option>
                                <option
                                    v-for="bank in mobileBanking"
                                    :key="bank.id"
                                    :value="bank.id"
                                >
                                    {{ bank.bank_name }}
                                </option>
                            </select>
                        </div>

                        <!-- Mobile Account -->
                        <div class="grid gap-2" v-if="form.mobile_bank_id">
                            <Label class="text-indigo-900 font-medium">
                                Mobile Account<span class="text-red-500">*</span>
                            </Label>

                            <select
                                v-model="form.mobile_account_id"
                                @change="setMobileAccount(); form.clearErrors('mobile_account_id')"
                                :class="[
                                    'bg-color border placeholder-gray-400 text-gray-900 rounded-md py-2 px-3',
                                    hasError('mobile_account_id')
                                        ? 'border-red-500'
                                        : 'border-indigo-200'
                                ]"
                            >
                                <option value="">-- Select Mobile Account --</option>
                                <option
                                    v-for="account in mobileAccount.filter(a => a.bank_id === form.mobile_bank_id)"
                                    :key="account.id"
                                    :value="account.id"
                                >
                                    {{ account.bank_account_no }} ({{ account.account_type }})
                                </option>
                            </select>
                        </div>

                        <!-- Mobile Account Info -->
                        <div class="grid gap-2" v-if="form.mobile_account_id">
                            <input
                                type="hidden"
                                v-model="form.mobile_account_no"
                                readonly
                                class="w-full rounded-md px-3 py-2 bg-gray-100 text-gray-900 border border-indigo-200"
                            />
                        </div>

                    </div>
                    <!-- Mobile Banking (Bkash) -->

                    <div class="grid grid-cols-1 md:grid-cols-1 gap-6 items-start">

                        <div class="grid gap-2">
                            <Label class="text-indigo-900 font-medium">Remarks</Label>
                             <textarea
                                id="narration"
                                v-model="form.remarks"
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
                                    <th class="px-4 py-3 text-left font-semibold text-slate-700 w-[35%]">
                                        Category
                                    </th>
                                    <th class="px-4 py-3 text-left font-semibold text-slate-700 w-[35%]">
                                        Items
                                    </th>
                                    <th class="px-4 py-3 text-center font-semibold text-slate-700 w-[10%]">
                                        Qty
                                    </th>
                                    <th class="px-4 py-3 text-right font-semibold text-slate-700 w-[15%]">
                                        Unit Price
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
                                    <td colspan="4" class="px-4 py-2 text-right font-semibold text-slate-700">
                                        Sub Total
                                    </td>
                                    <td colspan="2" class="px-4 py-2 text-left font-semibold text-slate-900">
                                        {{ form.currency }} {{ subTotal.toFixed(2) }}
                                    </td>
                                </tr>

                                <!-- VAT INPUT -->
                                <tr class="bg-slate-50">
                                    <td colspan="4" class="px-4 py-2 text-right font-semibold text-slate-700">
                                        VAT (%)
                                    </td>
                                    <td colspan="2" class="px-4 py-2 text-left">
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
                                    <td colspan="4" class="px-4 py-2 text-right font-semibold text-slate-700">
                                        Discount
                                    </td>
                                    <td colspan="2" class="px-4 py-2 text-left">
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
                                    <td colspan="4" class="px-4 py-3 text-right text-lg font-bold text-slate-800">
                                        Grand Total
                                    </td>
                                    <td colspan="2" class="px-4 py-3 text-left text-lg font-bold text-indigo-900">
                                        {{ form.currency }} {{ grandTotal.toFixed(2) }}

                                        <div v-if="form.currency === 'USD'" class="text-sm text-gray-500">
                                            ≈ BDT {{ grandTotalBDT.toFixed(2) }}
                                        </div>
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
                    <!-- Submit -->
                    <Button
                        type="submit"
                        class="w-full md:w-auto px-6 bg-blue-900 text-white font-semibold hover:bg-blue-600"
                        :disabled="form.processing"
                    >
                        <LoaderCircle v-if="form.processing" class="h-4 w-4 animate-spin mr-2 inline" />
                        Save Voucher
                    </Button>

                </form>

            </div>
        </div>
    <!-- </AuthBase> -->
     <!-- <BaseModal
            :show="showModal"
            :title="'Add Vendor'"
            @close="showModal = false"
        >

            <CreateVendorForm
                :vendor="selectedVendor"
                @success="handleSuccess"
                @close="showModal = false"
            />

        </BaseModal> -->
    </AppLayout>
</template>





