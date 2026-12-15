<script setup lang="ts">
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import AppLayout from '@/layouts/AppLayout.vue';
import { invoice as invoiceRoute } from '@/routes';
import { type BreadcrumbItem } from '@/types';
import { Head, Link, useForm } from '@inertiajs/vue3';
import { LoaderCircle, CircleCheckBig } from 'lucide-vue-next';
import { computed } from 'vue';
import { toast } from 'vue3-toastify';
import Treeselect from '@zanmato/vue3-treeselect';

const breadcrumbs: BreadcrumbItem[] = [
    {
        title: 'Approve Invoice',
        href: invoiceRoute().url,
    },
];

const props = defineProps<{
    invoice: any;
    accounts: Array<any>;
}>();

const form = useForm({
    jaccounts: props.invoice.currency === 'BDT'
        ? [
              { account_id: null, debit: '', credit: '', remarks: '' },
              { account_id: null, debit: '', credit: '', remarks: '' },
          ]
        : [],
});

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

function buildTree(list) {
    const map = {};
    const roots = [];

    list.forEach((item) => {
        map[item.id] = {
            id: Number(item.id),
            label: item.account_name,
            account_type: item.account_type,
            parent_id: item.parent_id ? Number(item.parent_id) : null,
            children: [],
        };
    });

    list.forEach((item) => {
        const id = Number(item.id);
        const parentId = item.parent_id ? Number(item.parent_id) : null;

        if (parentId && map[parentId]) {
            map[parentId].children.push(map[id]);
        } else {
            roots.push(map[id]);
        }
    });

    function clean(nodes) {
        nodes.forEach((node) => {
            if (node.children.length === 0) {
                delete node.children;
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

const currencySymbol = computed(() => (props.invoice.currency === 'USD' ? '$' : '৳'));

let shownOnce = false;
const submit = () => {
    // Empty debit/credit fields (shown as placeholders) are submitted as 0.
    // Transforming keeps the form's empty values intact if validation fails.
    form.transform((data) => ({
        ...data,
        jaccounts: data.jaccounts.map((row) => ({
            ...row,
            debit: Number(row.debit) || 0,
            credit: Number(row.credit) || 0,
        })),
    }));

    form.post(`/invoice/approve/${props.invoice.id}`, {
        preserveScroll: true,

        onError: () => {
            if (!shownOnce) {
                toast.error('Please fix the highlighted errors');
                shownOnce = true;
            }
        },

        onSuccess: () => {
            toast.success('Invoice approved successfully');
        },
    });
};
</script>

<template>
    <Head class="font-medium text-indigo-900" title="Approve Invoice" />
    <AppLayout :breadcrumbs="breadcrumbs">
        <div class="flex h-full flex-1 flex-col gap-4 overflow-x-auto rounded-xl p-4">
            <div class="flex items-center justify-end gap-3">
                <Link :href="invoiceRoute()">
                    <button class="h-10 rounded-lg bg-red-600 px-5 py-2 font-semibold text-white shadow hover:bg-blue-900">Back</button>
                </Link>
            </div>

            <div class="bg-blue-30 overflow-x-auto rounded-xl border border-gray-200 p-6 shadow-sm">
                <!-- Invoice Summary (read-only) -->
                <div class="mb-6">
                    <h2 class="text-xl font-bold tracking-wide text-gray-800">🧾 Invoice Summary</h2>
                </div>

                <div class="mb-4 grid grid-cols-1 gap-4 rounded-xl border border-gray-200 bg-slate-50 p-4 md:grid-cols-3">
                    <div>
                        <label class="text-xs font-semibold text-gray-500">Invoice No</label>
                        <div class="font-semibold text-gray-900">{{ invoice.invoice_no }}</div>
                    </div>
                    <div>
                        <label class="text-xs font-semibold text-gray-500">Client</label>
                        <div class="font-semibold text-gray-900">{{ invoice.client_name }}</div>
                    </div>
                    <div>
                        <label class="text-xs font-semibold text-gray-500">Invoice Date</label>
                        <div class="font-semibold text-gray-900">{{ invoice.invoice_date }}</div>
                    </div>
                    <div>
                        <label class="text-xs font-semibold text-gray-500">Due Date</label>
                        <div class="font-semibold text-gray-900">{{ invoice.due_date ?? '—' }}</div>
                    </div>
                    <div>
                        <label class="text-xs font-semibold text-gray-500">Sales Type</label>
                        <div class="font-semibold text-gray-900">{{ invoice.item_type }}</div>
                    </div>
                    <div>
                        <label class="text-xs font-semibold text-gray-500">Currency</label>
                        <div class="font-semibold text-gray-900">{{ invoice.currency }}</div>
                    </div>
                    <div v-if="invoice.notes" class="md:col-span-3">
                        <label class="text-xs font-semibold text-gray-500">Notes</label>
                        <div class="text-gray-900">{{ invoice.notes }}</div>
                    </div>
                </div>

                <!-- Items -->
                <div class="overflow-x-auto rounded-xl border border-gray-200 shadow-sm">
                    <table class="w-full border-collapse text-sm">
                        <thead class="border-b bg-slate-100">
                            <tr>
                                <th class="w-[40%] px-4 py-3 text-left font-semibold text-slate-700">Item / Service</th>
                                <th class="w-[15%] px-4 py-3 text-center font-semibold text-slate-700">Qty</th>
                                <th class="w-[20%] px-4 py-3 text-right font-semibold text-slate-700">Unit Price</th>
                                <th class="w-[25%] px-4 py-3 text-right font-semibold text-slate-700">Amount</th>
                            </tr>
                        </thead>

                        <tbody>
                            <tr v-for="(row, index) in invoice.item_details" :key="index" class="border-b last:border-0">
                                <td class="px-4 py-3 text-gray-900">{{ row.service_name }}</td>
                                <td class="px-4 py-3 text-center text-gray-900">{{ row.quantity }}</td>
                                <td class="px-4 py-3 text-right text-gray-900">{{ row.unit_price }}</td>
                                <td class="px-4 py-3 text-right font-semibold text-slate-800">{{ row.total_price }}</td>
                            </tr>
                        </tbody>

                        <tfoot>
                            <tr class="border-t bg-slate-50">
                                <td colspan="3" class="px-4 py-2 text-right font-semibold text-slate-700">Sub Total</td>
                                <td class="px-4 py-2 text-left font-semibold text-slate-900">
                                    {{ currencySymbol }} {{ invoice.sub_total }}
                                </td>
                            </tr>
                            <tr class="bg-slate-50">
                                <td colspan="3" class="px-4 py-2 text-right font-semibold text-slate-700">VAT ({{ invoice.vat }}%)</td>
                                <td class="px-4 py-2 text-left font-semibold text-slate-900">
                                    {{ currencySymbol }} {{ invoice.vat_amount }}
                                </td>
                            </tr>
                            <tr class="bg-slate-50">
                                <td colspan="3" class="px-4 py-2 text-right font-semibold text-slate-700">Discount</td>
                                <td class="px-4 py-2 text-left font-semibold text-slate-900">
                                    {{ currencySymbol }} {{ invoice.discount }}
                                </td>
                            </tr>
                            <tr class="border-t bg-slate-100">
                                <td colspan="3" class="px-4 py-3 text-right text-lg font-bold text-slate-800">Grand Total</td>
                                <td class="px-4 py-3 text-left text-lg font-bold text-indigo-900">
                                    {{ currencySymbol }} {{ invoice.grand_total }}
                                </td>
                            </tr>
                        </tfoot>
                    </table>
                </div>

                <!-- Accounting Entry (BDT only — manual COA selection) -->
                <form :form="form" @submit.prevent="submit" class="mt-6 space-y-6">
                    <div v-if="invoice.currency === 'BDT'">
                        <div class="mt-6">
                            <h2 class="text-xl font-bold tracking-wide text-gray-800">🏦 Accounting Entry</h2>
                            <p class="text-sm text-gray-500">
                                Select the Accounts (COA) manually for this invoice — Debit total must equal Credit total.
                            </p>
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
                                            <div
                                                v-if="form.errors[`jaccounts.${index}.account_id`]"
                                                class="mt-1 text-xs text-red-600"
                                            >
                                                {{ form.errors[`jaccounts.${index}.account_id`] }}
                                            </div>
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
                                                placeholder="0.00"
                                                v-model.number="row.credit"
                                                min="0"
                                                class="bg-white text-right text-black"
                                                style="background: white"
                                            />
                                        </td>

                                        <td class="px-4 py-3">
                                            <Input v-model="row.remarks" class="bg-white text-left text-black" style="background: white" />
                                        </td>

                                        <td class="px-4 py-3 text-center">
                                            <button
                                                type="button"
                                                @click="removeAccountRow(index)"
                                                class="rounded-md p-2 text-red-600 hover:bg-red-50"
                                            >
                                                ✕
                                            </button>
                                        </td>
                                    </tr>
                                </tbody>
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
                        <div
                            v-if="form.errors.jaccounts"
                            class="mt-2 rounded-md bg-red-50 px-3 py-2 text-sm text-red-700"
                        >
                            {{ form.errors.jaccounts }}
                        </div>
                        <!-- Add Row -->
                        <div class="mt-4 flex justify-end">
                            <button type="button" @click="addAccountRow" class="rounded-lg bg-red-600 px-4 py-2 text-white hover:bg-blue-900">
                                + Add Account
                            </button>
                        </div>
                    </div>

                    <div v-else class="rounded-xl border border-blue-200 bg-blue-50 p-4 text-sm text-blue-800">
                        This is a USD invoice. Accounts (COA) journal entry is not required — clicking
                        <strong>Approve</strong> will mark this invoice as approved.
                    </div>

                    <!-- Submit -->
                    <Button
                        type="submit"
                        class="w-full bg-green-700 px-6 font-semibold text-white hover:bg-green-600 md:w-auto"
                        :disabled="form.processing || (invoice.currency === 'BDT' && !isBalanced)"
                    >
                        <LoaderCircle v-if="form.processing" class="mr-2 inline h-4 w-4 animate-spin" />
                        <CircleCheckBig v-else class="mr-2 inline h-4 w-4" />
                        Approve Invoice
                    </Button>
                </form>
            </div>
        </div>
    </AppLayout>
</template>
