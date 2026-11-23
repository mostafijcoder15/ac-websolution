<script setup lang="ts">
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import AppLayout from '@/layouts/AppLayout.vue';
import { invoice as invoiceRoute, create as paymentRoute } from '@/routes';
import { type BreadcrumbItem } from '@/types';
import { Head, Link, useForm } from '@inertiajs/vue3';
import Treeselect from '@zanmato/vue3-treeselect';
import dayjs from 'dayjs';
import flatpickr from 'flatpickr';
import { LoaderCircle } from 'lucide-vue-next';
import { computed, onBeforeUnmount, onMounted, ref } from 'vue';
import { toast } from 'vue3-toastify';

/* ---------------- Breadcrumb ---------------- */
const props = defineProps<{
    invoice: any;
    clients: Array<any>;
    banks: Array<any>;
    branches: Array<any>;
    mobileBanking: Array<any>;
    mobileAccount: Array<any>;
    accounts: Array<any>;
}>();

const breadcrumbs: BreadcrumbItem[] = [{ title: 'Add Payment', href: paymentRoute(props.invoice?.id).url }];

const form = useForm({
    //invoice_no: '',
    invoice_id: '',
    client_id: '',
    amount: '',
    payment_date: '',
    payment_method: '',
    reference_no: '',
    notes: '',

    // [ADD] Remittance sub-channel (frontend-only, NOT persisted).
    // payment_method stays 'Remittance'; actual money lands in bank_* OR mobile_*
    // columns exactly like before, so old rows + old backend keep working.
    remittance_type: '',

    bank_id: '',
    branch_id: '',
    account_no: '',

    mobile_bank_id: '',
    mobile_account_id: '',
    mobile_account_no: '',

    jaccounts: [
        {
            account_id: null,
            debit: '',
            credit: '',
            remarks: '',
        },
    ],
});

const hasError = (field: string) => {
    return !!form.errors[field];
};

// Calculate payment statistics
const totalPaid = computed(() => {
    return props.invoice?.paid_amount || 0;
});

const dueAmount = computed(() => {
    return props.invoice?.due_amount || 0;
});

const paymentStatus = computed(() => {
    const due = Number(dueAmount.value);

    if (due <= 0) {
        return {
            text: 'Fully Paid',
            class: 'bg-green-100 text-green-800',
        };
    }

    if (due > 0 && due < Number(props.invoice?.total_amount || 0)) {
        return {
            text: 'Partially Paid',
            class: 'bg-yellow-100 text-yellow-800',
        };
    }

    if (props.invoice?.due_date && new Date(props.invoice.due_date) < new Date()) {
        return {
            text: 'Overdue',
            class: 'bg-red-100 text-red-800',
        };
    }

    return {
        text: 'Unpaid',
        class: 'bg-gray-100 text-gray-800',
    };
});

//Journal

const addAccountRow = () => {
    form.jaccounts.push({ account_id: null, debit: '', credit: '', remarks: '' });
};

const removeAccountRow = (index: number) => {
    if (form.jaccounts.length > 1) {
        form.jaccounts.splice(index, 1);
    }
};
const totalDebit = computed(() => {
    return form.jaccounts.reduce((sum, row) => sum + Number(row.debit), 0);
});

const totalCredit = computed(() => {
    return form.jaccounts.reduce((sum, row) => sum + Number(row.credit), 0);
});

const isBalanced = computed(() => {
    return totalDebit.value === totalCredit.value && totalDebit.value > 0;
});

/* ---------------- Submit ---------------- */
let shownOnce = false;
const submit = () => {
    form.invoice_id = props.invoice?.id;
    form.client_id = props.invoice?.client_id;

    // [CHANGE] clear old errors before re-validating, so stale highlights don't linger
    form.clearErrors();
    let hasClientError = false;

    // [CHANGE] Amount required + must be > 0 -> now sets form.errors.amount so the
    // existing hasError('amount') / red-border logic in the template highlights it
    if (!form.amount || parseFloat(form.amount) <= 0) {
        form.setError('amount', 'Please enter a valid payment amount');
        hasClientError = true;
    }

    // [CHANGE] Payment Date required -> highlights via hasError('payment_date')
    if (!form.payment_date) {
        form.setError('payment_date', 'Payment date is required');
        hasClientError = true;
    }

    // [CHANGE] Payment Method required -> highlights via hasError('payment_method')
    if (!form.payment_method) {
        form.setError('payment_method', 'Please select a payment method');
        hasClientError = true;
    }

    // [CHANGE] Conditional required fields for bank-based payment methods
    // [ADD] Remittance itself now only requires the channel choice;
    // bank fields are required only when channel === 'Bank' (via showBankFields)
    if (isRemittance.value && !form.remittance_type) {
        form.setError('remittance_type', 'Please select remittance receive via (Bank / Mobile Wallet)');
        hasClientError = true;
    }

    if (showBankFields.value) {
        if (!form.bank_id) {
            form.setError('bank_id', 'Bank is required');
            hasClientError = true;
        }
        if (!form.branch_id) {
            form.setError('branch_id', 'Branch is required');
            hasClientError = true;
        }
    }

    // [CHANGE] Conditional required fields for Mobile Banking
    if (showMobileBankFields.value) {
        if (!form.mobile_bank_id) {
            form.setError('mobile_bank_id', 'Mobile banking is required');
            hasClientError = true;
        }
        if (!form.mobile_account_id) {
            form.setError('mobile_account_id', 'Mobile account is required');
            hasClientError = true;
        }
    }

    // [CHANGE] stop here if any required field is missing, so fields highlight instead of just a toast
    if (hasClientError) {
        toast.error('Please fill in all required fields');
        return;
    }

    // Validate payment amount (original check, kept as-is)
    if (parseFloat(form.amount) > dueAmount.value) {
        // [CHANGE] also set field error so Amount box highlights, not just the toast
        form.setError('amount', `Payment amount cannot exceed due amount of ${dueAmount.value}`);
        toast.error(`Payment amount cannot exceed due amount of ${dueAmount.value}`);
        return;
    }

    if (!isBalanced.value) {
        toast.error('Journal entry must be balanced (Debit = Credit)');
        return;
    }

    // Normalize empty debit/credit ('' from untouched inputs) to 0 —
    // Laravel's sum() crashes with TypeError on non-numeric strings.
    form.jaccounts = form.jaccounts.map((r) => ({
        ...r,
        debit: Number(r.debit) || 0,
        credit: Number(r.credit) || 0,
    }));

    form.post('/payment/store', {
        preserveScroll: true,

        onError: () => {
            if (!shownOnce) {
                toast.error('Please fix the highlighted errors');
                shownOnce = true;
            }
        },

        onSuccess: () => {
            toast.success('Payment created successfully');
            form.reset();
            setTimeout(() => {
                //window.location.href = route('invoices.show', props.invoice?.id)
            }, 1500);
        },
    });
};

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

// [ADD] true only when Receive Method === Remittance (existing values untouched)
const isRemittance = computed(() => form.payment_method === 'Remittance');

const showBankFields = computed(() => {
    // [CHANGE] Remittance removed from the flat list; it now shows bank
    // fields ONLY when remittance_type === 'Bank' (ager moto bank info).
    // All other methods behave exactly as before.
    return (
        ['Card', 'Bank Deposit', 'Bank Transfer', 'Cheque'].includes(form.payment_method) ||
        (isRemittance.value && form.remittance_type === 'Bank')
    );
});

const setAccountNo = () => {
    const branch = props.branches.find((b) => b.id === form.branch_id);

    if (branch) {
        form.account_no = `${branch.account_type}-${branch.bank_account_no}`;
    } else {
        form.account_no = '';
    }
};

const showMobileBankFields = computed(() => {
    // [CHANGE] Mobile block now also opens for Remittance + Mobile Wallet,
    // reusing the exact same mobile_bank/mobile_account fields (bank er moto).
    return form.payment_method === 'Mobile Banking' || (isRemittance.value && form.remittance_type === 'Mobile Wallet');
});

const setMobileAccount = () => {
    const account = props.mobileAccount.find((m) => m.id === form.mobile_account_id);

    if (account) {
        form.mobile_account_no = `${account.account_type}-${account.bank_account_no}`;
    } else {
        form.mobile_account_no = '';
    }
};

const onPaymentTypeChange = () => {
    form.clearErrors('payment_method');

    // [ADD] leaving Remittance clears the channel choice
    if (!isRemittance.value && form.remittance_type) {
        form.remittance_type = '';
        form.clearErrors('remittance_type');
    }

    // [ADD] switching TO Remittance clears both groups so the user must
    // pick a channel first (no stale bank/mobile values leak across)
    if (isRemittance.value && !form.remittance_type) {
        form.bank_id = '';
        form.branch_id = '';
        form.account_no = '';
        form.mobile_bank_id = '';
        form.mobile_account_id = '';
        form.mobile_account_no = '';
        form.clearErrors(['bank_id', 'branch_id', 'account_no', 'mobile_bank_id', 'mobile_account_id', 'mobile_account_no']);
    }

    if (!showBankFields.value) {
        form.bank_id = '';
        form.branch_id = '';
        form.account_no = '';
        form.clearErrors(['bank_id', 'branch_id', 'account_no']);
    }

    if (!showMobileBankFields.value) {
        form.mobile_bank_id = '';
        form.mobile_account_id = '';
        form.mobile_account_no = '';
        form.clearErrors(['mobile_bank_id', 'mobile_account_id', 'mobile_account_no']);
    }
};

// [ADD] switching Bank <-> Mobile Wallet inside Remittance clears the
// opposite group so bank_* and mobile_* are never mixed in one payment
const onRemittanceTypeChange = () => {
    form.clearErrors('remittance_type');

    if (form.remittance_type === 'Bank') {
        form.mobile_bank_id = '';
        form.mobile_account_id = '';
        form.mobile_account_no = '';
        form.clearErrors(['mobile_bank_id', 'mobile_account_id', 'mobile_account_no']);
    }

    if (form.remittance_type === 'Mobile Wallet') {
        form.bank_id = '';
        form.branch_id = '';
        form.account_no = '';
        form.clearErrors(['bank_id', 'branch_id', 'account_no']);
    }
};

/* ---------------- Mounted ---------------- */
/* ---------------- Date Picker ---------------- */
const paymentDateInput = ref<HTMLInputElement | null>(null);
let fp: any = null;

onMounted(() => {
    const today = new Date();
    const formattedToday = today.toLocaleDateString('en-GB').split('/').join('-');
    form.payment_date = formattedToday;

    if (paymentDateInput.value) {
        fp = flatpickr(paymentDateInput.value, {
            dateFormat: 'd-m-Y',
            defaultDate: formattedToday,
            maxDate: 'today',
            onChange: (_, dateStr) => (form.payment_date = dateStr),
        });
    }
});

onBeforeUnmount(() => {
    if (fp) fp.destroy();
});

function buildTree(list) {
    const map = {};
    const roots = [];

    // First pass
    list.forEach((item) => {
        map[item.id] = {
            id: Number(item.id),
            label: item.account_name,
            account_type: item.account_type,
            parent_id: item.parent_id ? Number(item.parent_id) : null,
            children: [],
        };
    });

    // Second pass (attach children)
    list.forEach((item) => {
        const id = Number(item.id);
        const parentId = item.parent_id ? Number(item.parent_id) : null;

        if (parentId && map[parentId]) {
            map[parentId].children.push(map[id]);
        } else {
            roots.push(map[id]);
        }
    });

    // 🔥 Remove empty children property
    function clean(nodes) {
        nodes.forEach((node) => {
            if (node.children.length === 0) {
                delete node.children; // ← only here delete
            } else {
                clean(node.children);
            }
        });
    }

    clean(roots);

    return roots;
}

const treeOptions = computed(() => {
    if (!props.accounts) return [];
    return buildTree(props.accounts);
});

const billingCurrency = (cycle) => {
    if (cycle === 'BDT') return '৳';
    if (cycle === 'USD') return '$';
    return '-';
};
</script>

<template>
    <Head class="font-medium text-indigo-900" title="Add Receive Payment" />
    <AppLayout :breadcrumbs="breadcrumbs">
        <div class="flex h-full flex-1 flex-col gap-4 overflow-x-auto rounded-xl p-4">
            <div class="mt-4 mb-3 flex w-full items-center">
                <h2 class="text-xl font-bold tracking-wide text-gray-800">🏦 Add Receive Payment</h2>
                <div class="ml-auto flex gap-2">
                    <Link :href="invoiceRoute()">
                        <button class="h-10 rounded-lg bg-red-600 px-5 py-2 font-semibold text-white shadow hover:bg-blue-900">Back</button>
                    </Link>
                </div>
            </div>

            <!-- Invoice Info -->
            <div class="mb-5 rounded-xl border border-gray-200 bg-white p-5 shadow-sm">
                <div class="mb-4 flex items-center justify-between">
                    <h2 class="text-lg font-semibold text-indigo-900">
                        {{ invoice?.client.name }}
                    </h2>
                    <span :class="paymentStatus.class" class="rounded-full px-3 py-1 text-sm font-semibold">
                        {{ paymentStatus.text }}
                    </span>
                    <span class="text-md rounded-full bg-indigo-100 px-3 py-1 font-bold text-indigo-700"> #{{ invoice?.invoice_no }} </span>
                </div>

                <div class="grid grid-cols-1 gap-4 text-sm md:grid-cols-5">
                    <!-- Total -->
                    <div class="rounded-lg bg-gray-50 p-4">
                        <p class="mb-1 text-gray-500">Total Amount</p>
                        <p class="text-lg font-semibold text-gray-900">
                            {{ billingCurrency(invoice?.currency) }} {{ parseFloat(invoice?.total_amount || 0).toFixed(2) }}
                        </p>
                    </div>

                    <!-- Paid -->
                    <div class="rounded-lg bg-green-50 p-4">
                        <p class="mb-1 text-green-600">Paid</p>
                        <p class="text-lg font-semibold text-green-700">
                            {{ billingCurrency(invoice?.currency) }} {{ parseFloat(totalPaid).toFixed(2) }}
                        </p>
                    </div>

                    <!-- Due -->
                    <div class="rounded-lg border border-red-100 bg-red-50 p-4">
                        <p class="mb-1 text-red-600">Due Amount</p>
                        <p class="text-lg font-bold text-red-600">{{ billingCurrency(invoice?.currency) }} {{ parseFloat(dueAmount).toFixed(2) }}</p>
                    </div>

                    <div class="rounded-lg border border-blue-100 bg-blue-50 p-4">
                        <p class="mb-1 text-blue-600">Invoice Date</p>
                        <p class="text-lg font-semibold text-blue-700">
                            {{ dayjs(invoice?.invoice_date).format('DD/MM/YYYY') || 'Not set' }}
                        </p>
                    </div>

                    <!-- Payment Info -->
                    <div class="rounded-lg border border-pink-100 bg-pink-50 p-4">
                        <p class="mb-1 text-pink-600">Due Date</p>
                        <p class="text-lg font-semibold text-pink-700">
                            {{ dayjs(invoice?.due_date).format('DD/MM/YYYY') || 'Not set' }}
                        </p>
                    </div>
                </div>
            </div>
            <div class="bg-blue-30 overflow-x-auto rounded-xl border border-gray-200 p-6 shadow-sm">
                <form :form="form" @submit.prevent="submit" class="space-y-6">
                    <div class="grid grid-cols-1 gap-6 md:grid-cols-3">
                        <div class="grid gap-2">
                            <Label class="font-medium text-indigo-900">Amount<span class="text-red-500">*</span></Label>
                            <input
                                v-model="form.amount"
                                type="number"
                                placeholder="Enter amount"
                                :class="[
                                    'w-full rounded-md border bg-white px-3 py-2 text-sm text-gray-900 focus:ring-1',
                                    hasError('amount')
                                        ? 'border-red-500 focus:border-red-500 focus:ring-red-500'
                                        : 'border-indigo-200 focus:border-indigo-500 focus:ring-indigo-500',
                                ]"
                            />
                            <p v-if="hasError('amount')" class="text-xs text-red-500">{{ form.errors.amount }}</p>
                        </div>
                        <div class="grid gap-2">
                            <Label class="font-medium text-indigo-900">Receive Date<span class="text-red-500">*</span></Label>
                            <input
                                ref="paymentDateInput"
                                type="text"
                                placeholder="Select invoice date"
                                :class="[
                                    'w-full rounded-md border bg-white px-3 py-2 text-sm text-gray-900 focus:ring-1',
                                    hasError('payment_date')
                                        ? 'border-red-500 focus:border-red-500 focus:ring-red-500'
                                        : 'border-indigo-200 focus:border-indigo-500 focus:ring-indigo-500',
                                ]"
                            />
                            <p v-if="hasError('payment_date')" class="text-xs text-red-500">{{ form.errors.payment_date }}</p>
                        </div>
                        <div class="grid gap-2">
                            <Label class="font-medium text-indigo-900">Receive Method<span class="text-red-500">*</span></Label>
                            <select
                                v-model="form.payment_method"
                                @change="onPaymentTypeChange"
                                :class="[
                                    'bg-color rounded-md border px-3 py-2 text-gray-900 placeholder-gray-400 shadow-sm',
                                    hasError('payment_method')
                                        ? 'border-red-500 focus:border-red-500 focus:ring-red-500'
                                        : 'border-indigo-200 focus:border-indigo-500 focus:ring-indigo-500',
                                ]"
                            >
                                <option value="">-- Select a type --</option>
                                <option value="Cash">Cash</option>
                                <option value="Cheque">Cheque</option>
                                <option value="Bank Deposit">Bank Deposit</option>
                                <option value="Bank Transfer">Bank Transfer</option>
                                <option value="Card">Card</option>
                                <option value="Mobile Banking">Mobile Banking</option>
                                <option value="Remittance">Remittance</option>
                                <option value="Other">Other</option>
                            </select>
                            <p v-if="hasError('payment_method')" class="text-xs text-red-500">{{ form.errors.payment_method }}</p>
                        </div>
                    </div>
                    <!-- [ADD] Remittance channel selector: only visible when Receive Method = Remittance.
                         Existing Receive Method options untouched. -->
                    <div v-if="isRemittance" class="grid grid-cols-1 gap-6 md:grid-cols-3">
                        <div class="grid gap-2">
                            <Label class="font-medium text-indigo-900">Remittance Receive Via<span class="text-red-500">*</span></Label>
                            <select
                                v-model="form.remittance_type"
                                @change="onRemittanceTypeChange"
                                :class="[
                                    'bg-color rounded-md border px-3 py-2 text-gray-900 placeholder-gray-400 shadow-sm',
                                    hasError('remittance_type')
                                        ? 'border-red-500 focus:border-red-500 focus:ring-red-500'
                                        : 'border-indigo-200 focus:border-indigo-500 focus:ring-indigo-500',
                                ]"
                            >
                                <option value="">-- Select channel --</option>
                                <option value="Bank">Bank</option>
                                <option value="Mobile Wallet">Mobile Wallet</option>
                            </select>
                            <p v-if="hasError('remittance_type')" class="text-xs text-red-500">{{ form.errors.remittance_type }}</p>
                        </div>
                    </div>
                    <div v-if="showBankFields" class="grid grid-cols-1 gap-6 md:grid-cols-3">
                        <!-- Bank -->
                        <div class="grid gap-2">
                            <Label class="font-medium text-indigo-900">Bank<span class="text-red-500">*</span></Label>
                            <select
                                v-model="form.bank_id"
                                @change="
                                    form.branch_id = '';
                                    form.account_no = '';
                                    form.clearErrors('bank_id');
                                "
                                :class="[
                                    'bg-color rounded-md border px-3 py-2 text-gray-900 placeholder-gray-400 shadow-sm',
                                    hasError('bank_id')
                                        ? 'border-red-500 focus:border-red-500 focus:ring-red-500'
                                        : 'border-indigo-200 focus:border-indigo-500 focus:ring-indigo-500',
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
                            <Label class="font-medium text-indigo-900">Branch<span class="text-red-500">*</span></Label>
                            <select
                                v-model="form.branch_id"
                                @change="
                                    form.clearErrors('branch_id');
                                    setAccountNo();
                                "
                                :class="[
                                    'bg-color rounded-md border px-3 py-2 text-gray-900 placeholder-gray-400',
                                    hasError('branch_id') ? 'border-red-500' : 'border-indigo-200',
                                ]"
                            >
                                <option value="">-- Select Branch --</option>
                                <option
                                    v-for="branch in branches.filter((b) => Number(b.bank_id) === Number(form.bank_id))"
                                    :key="branch.id"
                                    :value="branch.id"
                                >
                                    {{ branch.name }} ({{ branch.account_holder_type }})
                                </option>
                            </select>
                        </div>
                        <!-- Account No (from branch) -->
                        <div class="grid gap-2" v-if="form.branch_id">
                            <Label class="font-medium text-indigo-900">Account No<span class="text-red-500">*</span></Label>

                            <input
                                type="text"
                                v-model="form.account_no"
                                readonly
                                :class="[
                                    'w-full rounded-md bg-gray-100 px-3 py-2 text-gray-900',
                                    hasError('account_no') ? 'border border-red-500' : 'border border-indigo-200',
                                ]"
                            />
                        </div>
                    </div>
                    <!-- Mobile Banking (Bkash) -->
                    <div v-if="showMobileBankFields" class="grid grid-cols-1 gap-6 md:grid-cols-3">
                        <!-- Mobile Banking -->
                        <div class="grid gap-2">
                            <Label class="font-medium text-indigo-900"> Mobile Banking<span class="text-red-500">*</span> </Label>

                            <select
                                v-model="form.mobile_bank_id"
                                @change="
                                    form.mobile_account_id = '';
                                    form.mobile_account_no = '';
                                    form.clearErrors('mobile_bank_id');
                                "
                                :class="[
                                    'bg-color rounded-md border px-3 py-2 text-gray-900 placeholder-gray-400 shadow-sm',
                                    hasError('mobile_bank_id')
                                        ? 'border-red-500 focus:border-red-500 focus:ring-red-500'
                                        : 'border-indigo-200 focus:border-indigo-500 focus:ring-indigo-500',
                                ]"
                            >
                                <option value="">-- Select Mobile Banking --</option>
                                <option v-for="bank in mobileBanking" :key="bank.id" :value="bank.id">
                                    {{ bank.bank_name }}
                                </option>
                            </select>
                        </div>

                        <!-- Mobile Account -->
                        <div class="grid gap-2" v-if="form.mobile_bank_id">
                            <Label class="font-medium text-indigo-900"> Mobile Account<span class="text-red-500">*</span> </Label>

                            <select
                                v-model="form.mobile_account_id"
                                @change="
                                    setMobileAccount();
                                    form.clearErrors('mobile_account_id');
                                "
                                :class="[
                                    'bg-color rounded-md border px-3 py-2 text-gray-900 placeholder-gray-400',
                                    hasError('mobile_account_id') ? 'border-red-500' : 'border-indigo-200',
                                ]"
                            >
                                <option value="">-- Select Mobile Account --</option>
                                <option
                                    v-for="account in mobileAccount.filter((a) => Number(a.bank_id) === Number(form.mobile_bank_id))"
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
                                class="w-full rounded-md border border-indigo-200 bg-gray-100 px-3 py-2 text-gray-900"
                            />
                        </div>
                    </div>
                    <!-- Mobile Banking (Bkash) -->
                    <div class="grid grid-cols-1 items-start gap-6 md:grid-cols-1">
                        <div class="grid gap-2">
                            <Label class="font-medium text-indigo-900">Remarks</Label>
                            <textarea
                                id="narration"
                                v-model="form.notes"
                                rows="3"
                                placeholder="Write remarks here..."
                                class="w-full resize-none rounded-lg border border-indigo-200 bg-white px-3 py-2 text-sm text-gray-900 placeholder-gray-400 shadow-sm transition duration-150 ease-in-out focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500 focus:outline-none"
                            ></textarea>
                        </div>
                    </div>

                    <!-- Journal Table -->
                    <div class="mt-6">
                        <h2 class="text-xl font-bold tracking-wide text-gray-800">🏦 Journal Entry</h2>
                    </div>
                    <div class="overflow-x-auto rounded-xl border border-gray-200 shadow-sm">
                        <table class="w-full border-collapse text-sm">
                            <thead class="border-b bg-slate-100">
                                <tr>
                                    <th class="w-[30%] px-4 py-3 text-left text-slate-700">Account</th>
                                    <th class="w-[15%] px-4 py-3 text-right text-slate-700">Debit</th>
                                    <th class="w-[15%] px-4 py-3 text-right text-slate-700">Credit</th>
                                    <th class="w-[30%] px-4 py-3 text-left text-slate-700">Remarks</th>
                                    <th class="w-[10%] px-4 py-3 text-center text-slate-700">Action</th>
                                </tr>
                            </thead>

                            <tbody>
                                <tr v-for="(row, index) in form.jaccounts" :key="index" class="border-b hover:bg-slate-50">
                                    <td class="px-4 py-3">
                                        <Treeselect
                                            v-model="row.account_id"
                                            :options="treeOptions"
                                            :multiple="false"
                                            :disable-branch-nodes="true"
                                            :searchable="true"
                                            :clearable="true"
                                            :append-to-body="true"
                                            :max-height="300"
                                            :z-index="9999"
                                            placeholder="Select Account"
                                            class="journal-treeselect text-gray-900"
                                        />
                                    </td>

                                    <td class="px-4 py-3 text-right">
                                        <Input
                                            type="number"
                                            step="0.01"
                                            min="0"
                                            placeholder="0.00"
                                            v-model.number="row.debit"
                                            class="bg-white text-right text-black"
                                            style="background: white"
                                        />
                                    </td>

                                    <td class="px-4 py-3 text-right">
                                        <Input
                                            type="number"
                                            step="0.01"
                                            v-model.number="row.credit"
                                            min="0"
                                            placeholder="0.00"
                                            class="bg-white text-right text-black"
                                            style="background: white"
                                        />
                                    </td>

                                    <td class="px-4 py-3">
                                        <Input v-model="row.remarks" class="bg-white text-left text-black" style="background: white" />
                                    </td>

                                    <td class="px-4 py-3 text-center">
                                        <button type="button" @click="removeAccountRow(index)" class="rounded-md p-2 text-red-600 hover:bg-red-50">
                                            ✕
                                        </button>
                                    </td>
                                </tr>
                            </tbody>
                            <!-- Footer -->
                            <tfoot>
                                <tr class="border-t bg-slate-50">
                                    <td class="px-4 py-4 text-right font-semibold">Total</td>
                                    <td class="px-4 py-4 text-right font-bold text-indigo-900">
                                        {{ totalDebit.toFixed(2) }}
                                    </td>
                                    <td class="px-4 py-4 text-right font-bold text-indigo-900">
                                        {{ totalCredit.toFixed(2) }}
                                    </td>
                                    <td colspan="2" class="px-4 py-4 text-center">
                                        <span v-if="isBalanced" class="font-semibold text-green-600"> Balanced </span>
                                        <span v-else class="font-semibold text-red-600"> Not Balanced </span>
                                    </td>
                                </tr>
                            </tfoot>
                        </table>
                    </div>
                    <!-- Add Row -->
                    <div class="mt-4 flex justify-end">
                        <button type="button" @click="addAccountRow" class="rounded-lg bg-red-600 px-4 py-2 text-white hover:bg-blue-900">
                            + Add Account
                        </button>
                    </div>
                    <!-- Submit -->
                    <Button
                        type="submit"
                        class="w-full bg-blue-900 px-6 font-semibold text-white hover:bg-blue-600 md:w-auto"
                        :disabled="form.processing"
                    >
                        <LoaderCircle v-if="form.processing" class="mr-2 inline h-4 w-4 animate-spin" />
                        Save Receive Payment
                    </Button>
                </form>
            </div>
        </div>
    </AppLayout>
</template>
