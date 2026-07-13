<script setup lang="ts">
import AppLayout from '@/layouts/AppLayout.vue'
import { Button } from '@/components/ui/button'
import { Input } from '@/components/ui/input'
import { Label } from '@/components/ui/label'
import { Head, useForm, Link} from '@inertiajs/vue3'
import { LoaderCircle } from 'lucide-vue-next'
 import { computed, ref, onMounted, onBeforeUnmount } from 'vue'
 import { create as paymentRoute , invoice as invoiceRoute  } from '@/routes'
 import { toast } from 'vue3-toastify'
 import { type BreadcrumbItem } from '@/types'
 import flatpickr from 'flatpickr'
 import Treeselect from '@zanmato/vue3-treeselect'
 import dayjs from "dayjs";

/* ---------------- Breadcrumb ---------------- */
const props = defineProps<{
  invoice: any
  clients: Array<any>
  banks: Array<any>
  branches: Array<any>
  mobileBanking: Array<any>
  mobileAccount: Array<any>
  accounts: Array<any>
}>()

const breadcrumbs: BreadcrumbItem[] = [
  { title: 'Add Payment', href: paymentRoute(props.invoice?.id).url },
]

const form = useForm({
  //invoice_no: '',
  invoice_id: '',
  client_id: '',
  amount: '',
  payment_date: '',
  payment_method: '',
  reference_no: '',
  notes: '',

  bank_id: '',
  branch_id: '',
  account_no: '',

  mobile_bank_id: '',
  mobile_account_id: '',
  mobile_account_no: '',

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

// Calculate payment statistics
const totalPaid = computed(() => {
  return props.invoice?.paid_amount || 0
})

const dueAmount = computed(() => {
  return props.invoice?.due_amount || 0
})

const paymentStatus = computed(() => {
  const due = Number(dueAmount.value)

  if (due <= 0) {
    return {
      text: 'Fully Paid',
      class: 'bg-green-100 text-green-800'
    }
  }

  if (due > 0 && due < Number(props.invoice?.total_amount || 0)) {
    return {
      text: 'Partially Paid',
      class: 'bg-yellow-100 text-yellow-800'
    }
  }

  if (
    props.invoice?.due_date &&
    new Date(props.invoice.due_date) < new Date()
  ) {
    return {
      text: 'Overdue',
      class: 'bg-red-100 text-red-800'
    }
  }

  return {
    text: 'Unpaid',
    class: 'bg-gray-100 text-gray-800'
  }
})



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

/* ---------------- Submit ---------------- */
let shownOnce = false
const submit = () => {

  form.invoice_id = props.invoice?.id
  form.client_id  = props.invoice?.client_id

  // [CHANGE] clear old errors before re-validating, so stale highlights don't linger
  form.clearErrors()
  let hasClientError = false

  // [CHANGE] Amount required + must be > 0 -> now sets form.errors.amount so the
  // existing hasError('amount') / red-border logic in the template highlights it
  if (!form.amount || parseFloat(form.amount) <= 0) {
    form.setError('amount', 'Please enter a valid payment amount')
    hasClientError = true
  }

  // [CHANGE] Payment Date required -> highlights via hasError('payment_date')
  if (!form.payment_date) {
    form.setError('payment_date', 'Payment date is required')
    hasClientError = true
  }

  // [CHANGE] Payment Method required -> highlights via hasError('payment_method')
  if (!form.payment_method) {
    form.setError('payment_method', 'Please select a payment method')
    hasClientError = true
  }

  // [CHANGE] Conditional required fields for bank-based payment methods
  if (showBankFields.value) {
    if (!form.bank_id) { form.setError('bank_id', 'Bank is required'); hasClientError = true }
    if (!form.branch_id) { form.setError('branch_id', 'Branch is required'); hasClientError = true }
  }

  // [CHANGE] Conditional required fields for Mobile Banking
  if (showMobileBankFields.value) {
    if (!form.mobile_bank_id) { form.setError('mobile_bank_id', 'Mobile banking is required'); hasClientError = true }
    if (!form.mobile_account_id) { form.setError('mobile_account_id', 'Mobile account is required'); hasClientError = true }
  }

  // [CHANGE] stop here if any required field is missing, so fields highlight instead of just a toast
  if (hasClientError) {
    toast.error('Please fill in all required fields')
    return
  }

    // Validate payment amount (original check, kept as-is)
  if (parseFloat(form.amount) > dueAmount.value) {
    // [CHANGE] also set field error so Amount box highlights, not just the toast
    form.setError('amount', `Payment amount cannot exceed due amount of ${dueAmount.value}`)
    toast.error(`Payment amount cannot exceed due amount of ${dueAmount.value}`)
    return
  }

  if (!isBalanced.value) {
    toast.error('Journal entry must be balanced (Debit = Credit)')
    return
  }

  form.post('/payment/store', {
    preserveScroll: true,

    onError: () => {
      if (!shownOnce) {
        toast.error('Please fix the highlighted errors')
        shownOnce = true
      }
    },

    onSuccess: () => {
      toast.success('Payment created successfully')
      form.reset()
      setTimeout(() => {
        //window.location.href = route('invoices.show', props.invoice?.id)
      }, 1500)
    },
  })
}

/* ---------------- Submit ---------------- */
// let shownOnce = false
// const submit = () => {

//   form.invoice_id = props.invoice?.id
//   form.client_id  = props.invoice?.client_id
//     // Validate payment amount
//   if (parseFloat(form.amount) > dueAmount.value) {
//     toast.error(`Payment amount cannot exceed due amount of ${dueAmount.value}`)
//     return
//   }

//   if (parseFloat(form.amount) <= 0) {
//     toast.error('Please enter a valid payment amount')
//     return
//   }

//   if (!isBalanced.value) {
//     toast.error('Journal entry must be balanced (Debit = Credit)')
//     return
//   }

//   form.post('/payment/store', {
//     preserveScroll: true,

//     onError: () => {
//       if (!shownOnce) {
//         toast.error('Please fix the highlighted errors')
//         shownOnce = true
//       }
//     },

//     onSuccess: () => {
//       toast.success('Payment created successfully')
//       form.reset()
//       setTimeout(() => {
//         //window.location.href = route('invoices.show', props.invoice?.id)
//       }, 1500)
//     },
//   })
// }

const showBankFields = computed(() => {
  return ['Card', 'Bank Deposit', 'Bank Transfer', 'Cheque'].includes(form.payment_method)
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
  return form.payment_method === 'Mobile Banking'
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
  form.clearErrors('payment_method')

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


/* ---------------- Mounted ---------------- */
/* ---------------- Date Picker ---------------- */
const paymentDateInput = ref<HTMLInputElement | null>(null)
let fp: any = null

onMounted(() => {
  const today = new Date()
  const formattedToday = today.toLocaleDateString('en-GB').split('/').join('-')
  form.payment_date = formattedToday

  if (paymentDateInput.value) {
    fp = flatpickr(paymentDateInput.value, {
      dateFormat: 'd-m-Y',
      defaultDate: formattedToday,
      maxDate: 'today',
      onChange: (_, dateStr) => (form.payment_date = dateStr),
    })
  }
})

onBeforeUnmount(() => {
  if (fp) fp.destroy()
})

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

const billingCurrency = (cycle) => {
  if (cycle === 'BDT') return '৳'
  if (cycle === 'USD') return '$'
  return '-'
}

</script>



<template>
    <Head class="text-indigo-900 font-medium" title="Add Payment"/>
    <AppLayout :breadcrumbs="breadcrumbs">

         <div class="flex h-full flex-1 flex-col gap-4 overflow-x-auto rounded-xl p-4">


            <div class="flex w-full items-center mt-4 mb-3">
                <h2 class="text-xl font-bold text-gray-800 tracking-wide">
                    🏦 Add Payment
                </h2>
                <div class="ml-auto flex gap-2">
                    <Link :href="invoiceRoute()">
                        <button
                            class="px-5 py-2 bg-red-600 text-white rounded-lg shadow font-semibold hover:bg-blue-900 h-10"
                        >
                            Back
                        </button>
                    </Link>
                </div>
            </div>

            <!-- Invoice Info -->
            <div class="bg-white border border-gray-200 rounded-xl shadow-sm p-5 mb-5">
                <div class="flex items-center justify-between mb-4">
                    <h2 class="text-lg font-semibold text-indigo-900">
                         {{ invoice?.client.name }}
                    </h2>
                    <span :class="paymentStatus.class" class="px-3 py-1 rounded-full text-sm font-semibold">
                        {{ paymentStatus.text }}
                    </span>
                    <span class="text-md font-bold bg-indigo-100 text-indigo-700 px-3 py-1 rounded-full">
                        #{{ invoice?.invoice_no }}
                    </span>

                </div>

                <div class="grid grid-cols-1 md:grid-cols-5 gap-4 text-sm">
                    <!-- Total -->
                    <div class="bg-gray-50 rounded-lg p-4">
                        <p class="text-gray-500 mb-1">Total Amount</p>
                        <p class="text-lg font-semibold text-gray-900">
                            {{ billingCurrency(invoice?.currency) }} {{ parseFloat(invoice?.total_amount || 0).toFixed(2) }}
                        </p>
                    </div>

                    <!-- Paid -->
                    <div class="bg-green-50 rounded-lg p-4">
                        <p class="text-green-600 mb-1">Paid</p>
                        <p class="text-lg font-semibold text-green-700">
                            {{ billingCurrency(invoice?.currency) }} {{ parseFloat(totalPaid).toFixed(2) }}
                        </p>
                    </div>

                    <!-- Due -->
                    <div class="bg-red-50 rounded-lg p-4 border border-red-100">
                        <p class="text-red-600 mb-1">Due Amount</p>
                        <p class="text-lg font-bold text-red-600">
                            {{ billingCurrency(invoice?.currency) }} {{ parseFloat(dueAmount).toFixed(2) }}
                        </p>
                    </div>

                    <div class="bg-blue-50 rounded-lg p-4 border border-blue-100">
                        <p class="text-blue-600 mb-1">Invoice Date</p>
                        <p class="text-lg font-semibold text-blue-700">

                            {{ dayjs(invoice?.invoice_date).format('DD/MM/YYYY') || 'Not set' }}
                        </p>
                    </div>

                    <!-- Payment Info -->
                    <div class="bg-pink-50 rounded-lg p-4 border border-pink-100">
                        <p class="text-pink-600 mb-1">Due Date</p>
                        <p class="text-lg font-semibold text-pink-700">

                            {{ dayjs(invoice?.due_date).format('DD/MM/YYYY') || 'Not set' }}
                        </p>
                    </div>
                </div>
            </div>
             <div class="overflow-x-auto rounded-xl border border-gray-200 bg-blue-30 shadow-sm p-6">
                <form
                    :form="form"
                    @submit.prevent="submit"
                    class="space-y-6">
                    <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
                        <div class="grid gap-2">
                            <Label class="text-indigo-900 font-medium">Amount<span class="text-red-500">*</span></Label>
                            <input v-model="form.amount"
                            type="number"
                            placeholder="Enter amount"
                            :class="[
                                'w-full rounded-md border bg-white px-3 py-2 text-sm text-gray-900 focus:ring-1',
                                hasError('amount')
                                    ? 'border-red-500 focus:border-red-500 focus:ring-red-500'
                                    : 'border-indigo-200 focus:border-indigo-500 focus:ring-indigo-500'
                            ]"
                            />
                             <p v-if="hasError('amount')" class="text-red-500 text-xs">{{ form.errors.amount }}</p>
                        </div>
                        <div class="grid gap-2">
                            <Label class="text-indigo-900 font-medium">Payment Date<span class="text-red-500">*</span></Label>
                            <input
                            ref="paymentDateInput"
                            type="text"
                            placeholder="Select invoice date"
                            :class="[
                                'w-full rounded-md border bg-white px-3 py-2 text-sm text-gray-900 focus:ring-1',
                                hasError('payment_date')
                                    ? 'border-red-500 focus:border-red-500 focus:ring-red-500'
                                    : 'border-indigo-200 focus:border-indigo-500 focus:ring-indigo-500'
                            ]"
                            />
                            <p v-if="hasError('payment_date')" class="text-red-500 text-xs">{{ form.errors.payment_date }}</p>
                        </div>
                        <div class="grid gap-2">
                            <Label class="text-indigo-900 font-medium">Payment Method<span class="text-red-500">*</span></Label>
                            <select v-model="form.payment_method"
                                @change="onPaymentTypeChange"
                                :class="[
                                    'bg-color border placeholder-gray-400 text-gray-900 rounded-md shadow-sm py-2 px-3',
                                    hasError('payment_method')
                                        ? 'border-red-500 focus:border-red-500 focus:ring-red-500'
                                        : 'border-indigo-200 focus:border-indigo-500 focus:ring-indigo-500'
                                ]">
                                <option value="">-- Select a type  --</option>
                                <option value="Cash" >Cash</option>
                                <option value="Cheque">Cheque</option>
                                <option value="Bank Deposit">Bank Deposit</option>
                                <option value="Bank Transfer">Bank Transfer</option>
                                <option value="Card">Card</option>
                                <option value="Mobile Banking">Mobile Banking</option>
                                <option value="Other">Other</option>
                            </select>
                             <p v-if="hasError('payment_method')" class="text-red-500 text-xs">{{ form.errors.payment_method }}</p>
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
                                v-for="branch in branches.filter(b => Number(b.bank_id) === Number(form.bank_id))"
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
                                     v-for="account in mobileAccount.filter(a => Number(a.bank_id) === Number(form.mobile_bank_id))"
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
                                type="text"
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

                    <!-- Journal Table -->
                    <div class="mt-6">
                        <h2 class="text-xl font-bold text-gray-800 tracking-wide">
                            🏦 Journal Entry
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
                        Save Payment
                    </Button>
                </form>
             </div>
         </div>
    </AppLayout>
</template>





