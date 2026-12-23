<script setup lang="ts">
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import AppLayout from '@/layouts/AppLayout.vue';
import { purchase } from '@/routes';
import { type BreadcrumbItem } from '@/types';
import { Head, Link, useForm } from '@inertiajs/vue3';
import { LoaderCircle } from 'lucide-vue-next';
import { computed } from 'vue';
import { toast } from 'vue3-toastify';

import flatpickr from 'flatpickr';
import { onBeforeUnmount, onMounted, ref } from 'vue';

import BaseModal from '@/components/ui/BaseModal.vue';
import CreateVendorForm from '@/pages/purchase/Partials/CreateVendorForm.vue';
import Treeselect from '@zanmato/vue3-treeselect';

const breadcrumbs: BreadcrumbItem[] = [
    {
        title: 'Create Purchase Voucher',
        href: purchase().url,
    },
];

const voucherDateInput = ref<HTMLInputElement | null>(null);
let fp: any = null;

const props = defineProps<{
    purchase_no: string;
    services: Array<any>;
    serviceCat: Array<any>;
    vendors: {
        type: Array;
        default: () => [];
    };
    banks: Array<any>;
    branches: Array<any>;
    mobileBanking: Array<any>;
    mobileAccount: Array<any>;
    accounts: Array<any>;
}>();

/* ---------------- Modal State ---------------- */
const showModal = ref(false);
const selectedVendor = ref<any>(null);

/* ---------------- Create ---------------- */
function openCreateModal() {
    selectedVendor.value = null;
    showModal.value = true;
}

const form = useForm({
    voucher_no: '',
    vendor_id: '',
    voucher_date: '',
    status: 'pending',
    payment_type: '',
    remarks: '',
    total_amount: 0,
    currency: 'BDT',
    exchange_rate: '',
    dual_currency_amount: '',
    total_amount_bdt: 0,

    bank_id: '',
    branch_id: '',
    account_no: '',

    mobile_bank_id: '',
    mobile_account_id: '',
    mobile_account_no: '',

    item_type: 'Service',

    items: [{ category_id: '', service_id: '', quantity: 1, unit_price: '' }],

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

const addRow = () => {
    form.items.push({ category_id: '', service_id: '', quantity: 1, unit_price: '' });
};

const removeRow = (index: number) => {
    if (form.items.length > 1) {
        form.items.splice(index, 1);
    }
};

const grandTotal = computed<number>(() => {
    return form.items.reduce((sum, row) => {
        return sum + Number(row.quantity) * Number(row.unit_price);
    }, 0);
});

const grandTotalBDT = computed<number>(() => {
    if (isDualCurrencyCard.value) {
        return Number(grandTotal.value);
    }
    if (form.currency === 'USD' && form.exchange_rate) {
        return Number(grandTotal.value) * Number(form.exchange_rate);
    }
    return Number(grandTotal.value);
});

const showBankFields = computed(() => {
    return ['Card', 'Bank Deposit', 'Bank Transfer', 'Cheque', 'Dual Currency Card (USD)'].includes(form.payment_type);
});

const isDualCurrencyCard = computed(() => form.payment_type === 'Dual Currency Card (USD)');

const availableBanks = computed(() => {
    return props.banks.filter((bank) => {
        const type = bank.currency_type || 'BDT';
        return type === 'Dual Currency (BDT & USD)' || type === form.currency;
    });
});

const onCurrencyChange = () => {
    if (isDualCurrencyCard.value) {
        form.currency = 'USD';
        return;
    }

    if (form.bank_id && !availableBanks.value.some((b) => b.id === form.bank_id)) {
        form.bank_id = '';
        form.branch_id = '';
        form.account_no = '';
    }
};

const setAccountNo = () => {
    const branch = props.branches.find((b) => b.id === form.branch_id);

    if (branch) {
        form.account_no = `${branch.account_type}-${branch.bank_account_no}`;
    } else {
        form.account_no = '';
    }
};

const showMobileBankFields = computed(() => {
    return form.payment_type === 'Mobile Banking';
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
    form.clearErrors('payment_type');

    if (isDualCurrencyCard.value) {
        form.currency = 'USD';
    } else {
        form.dual_currency_amount = '';
        form.clearErrors('dual_currency_amount');
    }

    if (form.bank_id && !availableBanks.value.some((b) => b.id === form.bank_id)) {
        form.bank_id = '';
        form.branch_id = '';
        form.account_no = '';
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

const submit = () => {
    form.total_amount = grandTotal.value;

    // Normalize empty debit/credit ('' from untouched inputs) to 0 —
    // Laravel's sum() crashes with TypeError on non-numeric strings.
    form.jaccounts = form.jaccounts.map((r) => ({
        ...r,
        debit: Number(r.debit) || 0,
        credit: Number(r.credit) || 0,
    }));

    form.post('/purchase/store', {
        onSuccess: () => {
            toast.success('Purchase created successfully');
            form.reset();
        },
        onError: (errors) => {
            const first = Object.values(errors)[0];
            toast.error(first ? String(first) : 'Please fix the errors');
        },
    });
};

onMounted(() => {
    form.voucher_no = props.purchase_no;
    const today = new Date();
    const formattedToday = today.toLocaleDateString('en-GB').split('/').join('-');
    form.voucher_date = formattedToday;

    if (voucherDateInput.value) {
        fp = flatpickr(voucherDateInput.value, {
            dateFormat: 'd-m-Y',
            defaultDate: formattedToday,
            maxDate: 'today',
            onChange: (_, dateStr) => (form.voucher_date = dateStr),
        });
    }
});

onBeforeUnmount(() => {
    if (fp) fp.destroy();
});

const getAvailableServices = (rowIndex: number, categoryId: number | string) => {
    const selectedServiceIds = form.items.filter((_, i) => i !== rowIndex).map((item) => item.service_id);

    return props.services.filter((service) => service.category_id === categoryId && !selectedServiceIds.includes(service.id));
};

function handleSuccess() {
    showModal.value = false;
    toast.success('Vendor created successfully', { position: 'top-right' });
}

const billingCycleLabel = (cycle) => {
    if (cycle === 'one_time') return 'One Time';
    if (cycle === 'yearly') return 'Yearly';
    if (cycle === 'monthly') return 'Monthly';
    return '-';
};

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
</script>

<template>
    <Head class="font-medium text-indigo-900" title="Create Purchase Voucher" />
    <AppLayout :breadcrumbs="breadcrumbs">
        <!-- <AuthBase title="Create an account" description="Enter your details below to create your account"> -->
        <div class="flex h-full flex-1 flex-col gap-4 overflow-x-auto rounded-xl p-4">
            <div class="flex items-center justify-end gap-3">
                <Link :href="purchase()">
                    <button class="h-10 rounded-lg bg-red-600 px-5 py-2 font-semibold text-white shadow hover:bg-blue-900">Back</button>
                </Link>

                <button @click="openCreateModal" class="h-10 rounded-lg bg-blue-900 px-5 py-2 font-semibold text-white shadow hover:bg-blue-600">
                    Add New Vendor
                </button>
            </div>

            <div class="bg-blue-30 overflow-x-auto rounded-xl border border-gray-200 p-6 shadow-sm">
                <form :form="form" @submit.prevent="submit" class="space-y-6">
                    <!-- Vendor Info -->
                    <div class="grid grid-cols-1 gap-6 md:grid-cols-3">
                        <div class="grid gap-2">
                            <Label class="font-medium text-indigo-900">Purchase No</Label>
                            <Input
                                v-model="form.voucher_no"
                                placeholder="Purchase no"
                                readonly
                                class="w-full cursor-not-allowed rounded-md border border-indigo-200 bg-gray-100 px-3 py-2 text-sm text-gray-900"
                            />
                        </div>
                        <div class="grid gap-2">
                            <Label class="font-medium text-indigo-900">Purchase Type</Label>
                            <select
                                v-model="form.item_type"
                                @change="form.clearErrors('item_type')"
                                :class="[
                                    'bg-color rounded-md border px-3 py-2 text-gray-900 placeholder-gray-400 shadow-sm',
                                    hasError('item_type')
                                        ? 'border-red-500 focus:border-red-500 focus:ring-red-500'
                                        : 'border-indigo-200 focus:border-indigo-500 focus:ring-indigo-500',
                                ]"
                            >
                                <option value="">-- Select --</option>
                                <option value="Service">Service</option>
                                <option value="Product">Product</option>
                            </select>
                            <p v-if="form.errors.item_type" class="text-xs text-red-600">{{ form.errors.item_type }}</p>
                        </div>

                        <div class="grid gap-2">
                            <Label class="font-medium text-indigo-900">Vendor<span class="text-red-500">*</span></Label>
                            <select
                                v-model="form.vendor_id"
                                @change="form.clearErrors('vendor_id')"
                                :class="[
                                    'bg-color rounded-md border px-3 py-2 text-gray-900 placeholder-gray-400 shadow-sm',
                                    hasError('vendor_id')
                                        ? 'border-red-500 focus:border-red-500 focus:ring-red-500'
                                        : 'border-indigo-200 focus:border-indigo-500 focus:ring-indigo-500',
                                ]"
                            >
                                <option value="">-- Select Vendor --</option>
                                <option v-for="vendor in vendors" :key="vendor.id" :value="vendor.id">
                                    {{ vendor.name }}
                                </option>
                            </select>
                            <p v-if="form.errors.vendor_id" class="text-xs text-red-600">{{ form.errors.vendor_id }}</p>
                        </div>
                    </div>
                    <div class="grid grid-cols-1 gap-6 md:grid-cols-2">
                        <div class="grid gap-2">
                            <Label class="font-medium text-indigo-900">Purchase Date</Label>
                            <input
                                ref="voucherDateInput"
                                type="text"
                                placeholder="Select purchase date"
                                :class="[
                                    'w-full rounded-md border bg-white px-3 py-2 text-sm text-gray-900 focus:ring-1',
                                    hasError('voucher_date')
                                        ? 'border-red-500 focus:border-red-500 focus:ring-red-500'
                                        : 'border-indigo-200 focus:border-indigo-500 focus:ring-indigo-500',
                                ]"
                            />
                            <p v-if="form.errors.voucher_date" class="text-xs text-red-600">{{ form.errors.voucher_date }}</p>
                        </div>

                        <div class="grid gap-2">
                            <Label class="font-medium text-indigo-900">Payment Status</Label>
                            <select
                                v-model="form.status"
                                @change="form.clearErrors('status')"
                                :class="[
                                    'bg-color rounded-md border px-3 py-2 text-gray-900 placeholder-gray-400 shadow-sm',
                                    hasError('status')
                                        ? 'border-red-500 focus:border-red-500 focus:ring-red-500'
                                        : 'border-indigo-200 focus:border-indigo-500 focus:ring-indigo-500',
                                ]"
                            >
                                <option value="">-- Select Status --</option>
                                <option value="pending">Pending</option>
                                <option value="paid">Paid</option>
                                <option value="partial">Partial</option>
                            </select>
                            <p v-if="form.errors.status" class="text-xs text-red-600">{{ form.errors.status }}</p>
                        </div>
                    </div>

                    <div class="grid grid-cols-1 items-start gap-6 md:grid-cols-2">
                        <div class="grid gap-2">
                            <Label class="font-medium text-indigo-900">Payment Type<span class="text-red-500">*</span></Label>
                            <select
                                v-model="form.payment_type"
                                @change="onPaymentTypeChange"
                                :class="[
                                    'bg-color rounded-md border px-3 py-2 text-gray-900 placeholder-gray-400 shadow-sm',
                                    hasError('payment_type')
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
                                <option value="Dual Currency Card (USD)">Dual Currency Card (USD)</option>
                                <option value="Other">Other</option>
                            </select>
                            <p v-if="form.errors.payment_type" class="text-xs text-red-600">{{ form.errors.payment_type }}</p>
                        </div>

                        <div class="grid gap-2">
                            <Label class="font-medium text-indigo-900">Currency</Label>

                            <!-- Dynamic grid -->
                            <div class="grid gap-3" :class="isDualCurrencyCard ? 'grid-cols-3' : form.currency === 'USD' ? 'grid-cols-2' : 'grid-cols-1'">
                                <!-- Currency -->
                                <select
                                    v-model="form.currency"
                                    @change="onCurrencyChange"
                                    :disabled="isDualCurrencyCard"
                                    :class="[
                                        'bg-color rounded-md border px-3 py-2 text-gray-900 placeholder-gray-400 shadow-sm focus:ring-1 disabled:cursor-not-allowed disabled:bg-gray-100',
                                        hasError('currency')
                                            ? 'border-red-500 focus:border-red-500 focus:ring-red-500'
                                            : 'border-indigo-200 focus:border-indigo-500 focus:ring-indigo-500',
                                    ]"
                                >
                                    <option value="BDT">BDT</option>
                                    <option value="USD">USD</option>
                                </select>

                                <!-- Dual Currency Amount -->
                                <div v-if="isDualCurrencyCard" class="grid gap-1">
                                    <input
                                        type="number"
                                        step="0.01"
                                        min="0"
                                        v-model.number="form.dual_currency_amount"
                                        placeholder="Dual Currency Amount"
                                        :class="[
                                            'w-full rounded-md border bg-white px-3 py-2 text-sm text-gray-900 focus:ring-1',
                                            hasError('dual_currency_amount')
                                                ? 'border-red-500 focus:border-red-500 focus:ring-red-500'
                                                : 'border-indigo-200 focus:border-indigo-500 focus:ring-indigo-500',
                                        ]"
                                    />
                                    <p v-if="form.errors.dual_currency_amount" class="text-xs text-red-600">{{ form.errors.dual_currency_amount }}</p>
                                </div>

                                <!-- Exchange Rate -->
                                <div v-if="form.currency === 'USD'" class="grid gap-1">
                                    <input
                                        type="number"
                                        step="0.01"
                                        min="0"
                                        v-model.number="form.exchange_rate"
                                        placeholder="Exchange Rate"
                                        :class="[
                                            'w-full rounded-md border bg-white px-3 py-2 text-sm text-gray-900 focus:ring-1',
                                            hasError('exchange_rate')
                                                ? 'border-red-500 focus:border-red-500 focus:ring-red-500'
                                                : 'border-indigo-200 focus:border-indigo-500 focus:ring-indigo-500',
                                        ]"
                                    />
                                    <p v-if="form.errors.exchange_rate" class="text-xs text-red-600">{{ form.errors.exchange_rate }}</p>
                                </div>
                            </div>
                            <p v-if="form.errors.currency" class="text-xs text-red-600">{{ form.errors.currency }}</p>
                        </div>
                    </div>

                    <!-- Bank -->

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
                                <option v-for="bank in availableBanks" :key="bank.id" :value="bank.id">
                                    {{ bank.bank_name }}
                                </option>
                            </select>
                            <p v-if="form.errors.bank_id" class="text-xs text-red-600">{{ form.errors.bank_id }}</p>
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
                                <option v-for="branch in branches.filter((b) => b.bank_id === form.bank_id)" :key="branch.id" :value="branch.id">
                                    {{ branch.name }} ({{ branch.account_holder_type }})
                                </option>
                            </select>
                            <p v-if="form.errors.branch_id" class="text-xs text-red-600">{{ form.errors.branch_id }}</p>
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
                            <p v-if="form.errors.account_no" class="text-xs text-red-600">{{ form.errors.account_no }}</p>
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
                            <p v-if="form.errors.mobile_bank_id" class="text-xs text-red-600">{{ form.errors.mobile_bank_id }}</p>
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
                                    v-for="account in mobileAccount.filter((a) => a.bank_id === form.mobile_bank_id)"
                                    :key="account.id"
                                    :value="account.id"
                                >
                                    {{ account.bank_account_no }} ({{ account.account_type }})
                                </option>
                            </select>
                            <p v-if="form.errors.mobile_account_id" class="text-xs text-red-600">{{ form.errors.mobile_account_id }}</p>
                        </div>

                        <!-- Mobile Account Info -->
                        <div class="grid gap-2" v-if="form.mobile_account_id">
                            <input
                                type="hidden"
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
                                v-model="form.remarks"
                                rows="3"
                                placeholder="Write remarks here..."
                                class="w-full resize-none rounded-lg border border-indigo-200 bg-white px-3 py-2 text-sm text-gray-900 placeholder-gray-400 shadow-sm transition duration-150 ease-in-out focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500 focus:outline-none"
                            ></textarea>
                        </div>
                    </div>

                    <div class="mt-6">
                        <h2 class="text-xl font-bold tracking-wide text-gray-800">📦 Item / Service Entry</h2>
                    </div>

                    <div class="overflow-x-auto rounded-xl border border-gray-200 shadow-sm">
                        <table class="w-full border-collapse text-sm">
                            <thead class="border-b bg-slate-100">
                                <tr>
                                    <th class="w-[35%] px-4 py-3 text-left font-semibold text-slate-700">Category</th>
                                    <th class="w-[35%] px-4 py-3 text-left font-semibold text-slate-700">Items</th>
                                    <th class="w-[10%] px-4 py-3 text-center font-semibold text-slate-700">Qty</th>
                                    <th class="w-[20%] px-4 py-3 text-right font-semibold text-slate-700">Unit Price</th>
                                    <th class="w-[20%] px-4 py-3 text-right font-semibold text-slate-700">Amount</th>
                                    <th class="w-[5%] px-4 py-3 text-center font-semibold text-slate-700">Action</th>
                                </tr>
                            </thead>

                            <tbody>
                                <tr v-for="(row, index) in form.items" :key="index" class="border-b transition last:border-0 hover:bg-slate-50">
                                    <td class="px-4 py-3">
                                        <select
                                            v-model="row.category_id"
                                            @change="
                                                row.service_id = '';
                                                form.clearErrors(`items.${index}.category_id`);
                                            "
                                            :class="[
                                                'w-full rounded-md border bg-white px-3 py-2 text-sm text-gray-900 placeholder-gray-400 focus:ring-1',
                                                form.errors[`items.${index}.category_id`]
                                                    ? 'border-red-500 focus:border-red-500 focus:ring-red-500'
                                                    : 'border-slate-300 focus:border-indigo-500 focus:ring-indigo-500',
                                            ]"
                                        >
                                            <option value="">Select category</option>
                                            <option v-for="category in serviceCat" :key="category.id" :value="category.id">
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
                                                'w-full rounded-md border bg-white px-3 py-2 text-sm text-gray-900 placeholder-gray-400',
                                                form.errors[`items.${index}.service_id`]
                                                    ? 'border-red-500'
                                                    : 'border-slate-300 focus:border-indigo-500 focus:ring-1 focus:ring-indigo-500',
                                            ]"
                                        >
                                            <option value="">Select items</option>
                                            <option
                                                v-for="service in getAvailableServices(index, row.category_id)"
                                                :key="service.id"
                                                :value="service.id"
                                            >
                                                {{ service.name }} - {{ service.service_type ?? '-' }} (
                                                {{ billingCycleLabel(service.billing_cycle) }} )
                                            </option>
                                        </select>
                                        <p v-if="form.errors[`items.${index}.service_id`]" class="mt-1 text-xs text-red-600">
                                            {{ form.errors[`items.${index}.service_id`] }}
                                        </p>
                                    </td>

                                    <!-- Qty -->
                                    <td class="px-4 py-3 text-center">
                                        <Input
                                            type="number"
                                            min="1"
                                            v-model.number="row.quantity"
                                            :class="[
                                                'bg-white text-center text-black',
                                                form.errors[`items.${index}.quantity`] ? 'border-red-500 focus:border-red-500' : '',
                                            ]"
                                            style="background: white"
                                        />
                                        <p v-if="form.errors[`items.${index}.quantity`]" class="mt-1 text-xs text-red-600">
                                            {{ form.errors[`items.${index}.quantity`] }}
                                        </p>
                                    </td>

                                    <!-- Unit Price -->
                                    <td class="px-4 py-3 text-right">
                                        <Input
                                            type="number"
                                            min="0"
                                            step="0.01"
                                            placeholder="0.00"
                                            v-model.number="row.unit_price"
                                            :class="[
                                                'bg-white text-right text-black',
                                                form.errors[`items.${index}.unit_price`] ? 'border-red-500 focus:border-red-500' : '',
                                            ]"
                                            style="background: white"
                                        />
                                        <p v-if="form.errors[`items.${index}.unit_price`]" class="mt-1 text-xs text-red-600">
                                            {{ form.errors[`items.${index}.unit_price`] }}
                                        </p>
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
                                            class="inline-flex items-center justify-center rounded-md p-2 text-red-600 transition hover:bg-red-50"
                                            title="Remove"
                                        >
                                            ✕
                                        </button>
                                    </td>
                                </tr>
                            </tbody>

                            <!-- Footer -->
                            <tfoot>
                                <tr class="border-t bg-slate-50">
                                    <td colspan="4" class="px-4 py-4 text-right font-semibold text-slate-700">Grand Total</td>
                                    <td colspan="2" class="px-4 py-4 text-left text-lg font-bold text-indigo-900">
                                        {{ form.currency }} {{ (isDualCurrencyCard ? Number(form.dual_currency_amount || 0) : grandTotal).toLocaleString() }}
                                        <div v-if="form.currency === 'USD'" class="text-sm text-gray-500">≈ BDT {{ grandTotalBDT.toFixed(2) }}</div>
                                    </td>
                                </tr>
                            </tfoot>
                        </table>
                    </div>
                    <p v-if="form.errors.items" class="text-xs text-red-600">{{ form.errors.items }}</p>

                    <!-- Add Row -->
                    <div class="mt-4 flex justify-end">
                        <button
                            type="button"
                            @click="addRow"
                            class="inline-flex items-center gap-2 rounded-lg bg-red-600 px-4 py-2 text-sm font-semibold text-white transition hover:bg-blue-900"
                        >
                            + Add Service
                        </button>
                    </div>

                    <!-- Journal Table -->
                    <div class="mt-6">
                        <h2 class="text-xl font-bold tracking-wide text-gray-800">🏦 Accounting Entry</h2>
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
                                        <div :class="form.errors[`jaccounts.${index}.account_id`] ? 'rounded-md ring-1 ring-red-500' : ''">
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
                                                :class="[
                                                    'journal-treeselect text-gray-900',
                                                    form.errors[`jaccounts.${index}.account_id`] ? 'border-red-500' : '',
                                                ]"
                                            />
                                        </div>
                                        <p v-if="form.errors[`jaccounts.${index}.account_id`]" class="mt-1 text-xs text-red-600">
                                            {{ form.errors[`jaccounts.${index}.account_id`] }}
                                        </p>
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
                    <p v-if="form.errors.jaccounts" class="text-xs text-red-600">{{ form.errors.jaccounts }}</p>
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
                        Save Voucher
                    </Button>
                </form>
            </div>
        </div>
        <!-- </AuthBase> -->
        <BaseModal :show="showModal" :title="'Add Vendor'" @close="showModal = false">
            <CreateVendorForm :vendor="selectedVendor" @success="handleSuccess" @close="showModal = false" />
        </BaseModal>
    </AppLayout>
</template>
