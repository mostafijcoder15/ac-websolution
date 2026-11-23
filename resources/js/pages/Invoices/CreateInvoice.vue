<script setup lang="ts">
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import AppLayout from '@/layouts/AppLayout.vue';
import { invoice } from '@/routes';
import { type BreadcrumbItem } from '@/types';
import { Head, Link, useForm } from '@inertiajs/vue3';
import flatpickr from 'flatpickr';
import { LoaderCircle } from 'lucide-vue-next';
import { computed, onBeforeUnmount, onMounted, ref, watch } from 'vue';
import { toast } from 'vue3-toastify';

/* ---------------- Breadcrumb ---------------- */
const breadcrumbs: BreadcrumbItem[] = [{ title: 'Create Invoice', href: invoice().url }];

/* ---------------- Props ---------------- */
const props = defineProps<{
    invoice_no: string;
    services: Array<any>;
    serviceCat: Array<any>;
    clients: Array<any>;
}>();

/* ---------------- Date Picker ---------------- */

const invoiceDateInput = ref<HTMLInputElement | null>(null);
const dueDateInput = ref<HTMLInputElement | null>(null);
let invoiceFp: any = null;
let dueFp: any = null;

/* ---------------- FORM ---------------- */
const form = useForm({
    invoice_no: '',
    invoice_date: '',
    due_date: '',
    item_type: 'Service',
    currency: 'BDT',
    client_id: '',
    notes: '',
    sub_total: 0,
    discount: '',
    vat: '',
    total_amount: 0,

    items: [
        {
            category_id: '',
            service_id: '',
            quantity: 1,
            unit_price: '',
            remarks: '',
        },
    ],
});

const hasError = (field: string) => {
    return !!form.errors[field];
};
/* ---------------- Rows ---------------- */
const addRow = () => {
    form.items.push({
        category_id: '',
        service_id: '',
        quantity: 1,
        unit_price: '',
        remarks: '',
    });
};

const removeRow = (index: number) => {
    if (form.items.length > 1) {
        form.items.splice(index, 1);
    }
};

/* ---------------- Calculations ---------------- */
const subTotal = computed(() => form.items.reduce((sum, row) => sum + Number(row.quantity) * Number(row.unit_price), 0));

const vatAmount = computed(() => (subTotal.value * Number(form.vat || 0)) / 100);

const discountAmount = computed(() => Number(form.discount || 0));

const grandTotal = computed(() => subTotal.value + vatAmount.value - discountAmount.value);

/* ---------------- Helpers ---------------- */

const getAvailableServices = (rowIndex: number, categoryId: number | string) => {
    const selected = form.items.filter((_, i) => i !== rowIndex).map((item) => item.service_id);

    return props.services.filter((s) => s.category_id === categoryId && !selected.includes(s.id));
};

/* ---------------- Submit ---------------- */
let shownOnce = false;
const submit = () => {
    form.sub_total = Number(subTotal.value) || 0;
    form.vat = Number(vatAmount.value) || 0;
    form.discount = Number(discountAmount.value) || 0;
    form.total_amount = Number(grandTotal.value) || 0;

    form.post('/invoice/store', {
        preserveScroll: true,

        onError: () => {
            if (!shownOnce) {
                toast.error('Please fix the highlighted errors');
                shownOnce = true;
            }
        },

        onSuccess: () => {
            toast.success('Invoice created successfully');
            form.reset();
        },
    });
};

/* ---------------- Mounted ---------------- */
onMounted(() => {
    form.invoice_no = props.invoice_no;

    const today = new Date();
    const formattedToday = today.toLocaleDateString('en-GB').split('/').join('-');

    form.invoice_date = formattedToday;

    // Invoice Date Picker
    if (invoiceDateInput.value) {
        invoiceFp = flatpickr(invoiceDateInput.value, {
            dateFormat: 'd-m-Y',
            defaultDate: formattedToday,
            maxDate: 'today',
            onChange: (_, dateStr) => {
                form.invoice_date = dateStr;

                // 👇 Invoice change হলে Due Date reset
                form.due_date = '';
                if (dueFp) dueFp.clear();
            },
        });
    }

    watch(
        () => form.invoice_date,
        (newDate) => {
            if (dueFp && newDate) {
                dueFp.set('minDate', newDate);
            }
        },
    );

    // Due Date Picker
    if (dueDateInput.value) {
        dueFp = flatpickr(dueDateInput.value, {
            dateFormat: 'd-m-Y',
            minDate: formattedToday, // initially today
            onChange: (_, dateStr) => {
                form.due_date = dateStr;
            },
        });
    }
});

onBeforeUnmount(() => {
    if (invoiceFp) invoiceFp.destroy();
    if (dueFp) dueFp.destroy();
});

const billingCycleLabel = (cycle) => {
    if (cycle === 'one_time') return 'One Time';
    if (cycle === 'yearly') return 'Yearly';
    if (cycle === 'monthly') return 'Monthly';
    return '-';
};

</script>

<template>
    <Head class="font-medium text-indigo-900" title="Create Invoice" />
    <AppLayout :breadcrumbs="breadcrumbs">
        <!-- <AuthBase title="Create an account" description="Enter your details below to create your account"> -->
        <div class="flex h-full flex-1 flex-col gap-4 overflow-x-auto rounded-xl p-4">
            <div class="flex items-center justify-end gap-3">
                <Link :href="invoice()">
                    <button class="h-10 rounded-lg bg-red-600 px-5 py-2 font-semibold text-white shadow hover:bg-blue-900">Back</button>
                </Link>
            </div>

            <div class="bg-blue-30 overflow-x-auto rounded-xl border border-gray-200 p-6 shadow-sm">
                <form :form="form" @submit.prevent="submit" class="space-y-6">
                    <!-- Vendor Info -->
                    <div class="grid grid-cols-1 gap-6 md:grid-cols-3">
                        <div class="grid gap-2">
                            <Label class="font-medium text-indigo-900">Invoice No<span class="text-red-500">*</span></Label>
                            <Input
                                v-model="form.invoice_no"
                                placeholder="Invoice no"
                                readonly
                                class="w-full cursor-not-allowed rounded-md border border-indigo-200 bg-gray-100 px-3 py-2 text-sm text-gray-900"
                            />
                        </div>

                        <div class="grid gap-2">
                            <Label class="font-medium text-indigo-900">Invoice Date<span class="text-red-500">*</span></Label>
                            <input
                                ref="invoiceDateInput"
                                type="text"
                                placeholder="Select invoice date"
                                class="w-full rounded-md border border-indigo-200 bg-white px-3 py-2 text-sm text-gray-900 focus:border-indigo-500 focus:ring-1 focus:ring-indigo-500"
                            />
                        </div>

                        <div class="grid gap-2">
                            <Label class="font-medium text-indigo-900">Due Date<span class="text-red-500"></span></Label>
                            <input
                                ref="dueDateInput"
                                type="text"
                                placeholder="Select invoice date"
                                class="w-full rounded-md border border-indigo-200 bg-white px-3 py-2 text-sm text-gray-900 focus:border-indigo-500 focus:ring-1 focus:ring-indigo-500"
                            />
                        </div>
                    </div>

                    <div class="grid grid-cols-1 items-start gap-6 md:grid-cols-3">
                        <div class="grid gap-2">
                            <Label class="font-medium text-indigo-900">Sales Type<span class="text-red-500">*</span></Label>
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
                        </div>

                        <div class="grid gap-2">
                            <Label class="font-medium text-indigo-900">Client<span class="text-red-500">*</span></Label>
                            <select
                                v-model="form.client_id"
                                @change="form.clearErrors('client_id')"
                                :class="[
                                    'bg-color rounded-md border px-3 py-2 text-gray-900 placeholder-gray-400 shadow-sm',
                                    hasError('client_id')
                                        ? 'border-red-500 focus:border-red-500 focus:ring-red-500'
                                        : 'border-indigo-200 focus:border-indigo-500 focus:ring-indigo-500',
                                ]"
                            >
                                <option value="">-- Select client --</option>
                                <option v-for="client in clients" :key="client.id" :value="client.id">
                                    {{ client.name }}
                                </option>
                            </select>
                        </div>

                        <div class="grid gap-2">
                            <Label class="font-medium text-indigo-900">Currency<span class="text-red-500">*</span></Label>
                            <select
                                v-model="form.currency"
                                @change="form.clearErrors('currency')"
                                :class="[
                                    'bg-color rounded-md border px-3 py-2 text-gray-900 placeholder-gray-400 shadow-sm',
                                    hasError('currency')
                                        ? 'border-red-500 focus:border-red-500 focus:ring-red-500'
                                        : 'border-indigo-200 focus:border-indigo-500 focus:ring-indigo-500',
                                ]"
                            >
                                <option value="BDT">BDT</option>
                                <option value="USD">USD</option>
                            </select>
                        </div>
                    </div>

                    <div class="grid grid-cols-1 items-start gap-6 md:grid-cols-1">
                        <div class="grid gap-2">
                            <Label class="font-medium text-indigo-900">Notes</Label>
                            <textarea
                                id="narration"
                                v-model="form.notes"
                                rows="3"
                                placeholder="Write notes here..."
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
                                    <th class="w-[23%] px-4 py-3 text-left font-semibold text-slate-700">Category</th>
                                    <th class="w-[25%] px-4 py-3 text-left font-semibold text-slate-700">Items</th>
                                    <th class="w-[10%] px-4 py-3 text-center font-semibold text-slate-700">Qty</th>
                                    <th class="w-[13%] px-4 py-3 text-right font-semibold text-slate-700">Unit Price</th>
                                    <th class="w-[24%] px-4 py-3 text-left font-semibold text-slate-700">Remarks</th>
                                    <th class="w-[15%] px-4 py-3 text-right font-semibold text-slate-700">Amount</th>
                                    <th class="w-[10%] px-4 py-3 text-center font-semibold text-slate-700">Action</th>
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
                                    </td>

                                    <!-- Qty -->
                                    <td class="px-4 py-3 text-center">
                                        <Input
                                            type="number"
                                            min="1"
                                            v-model.number="row.quantity"
                                            class="bg-white text-center text-black"
                                            style="background: white"
                                        />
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
                                                form.errors[`items.${index}.unit_price`]
                                                    ? 'border-red-500 focus:border-red-500 focus:ring-red-500'
                                                    : '',
                                            ]"
                                            style="background: white"
                                        />
                                    </td>
                                    <!-- Remarks -->
                                    <td class="px-4 py-3">
                                        <Input
                                            type="text"
                                            v-model="row.remarks"
                                            placeholder="Remarks..."
                                            class="bg-white text-left text-black"
                                            style="background: white"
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
                                <!-- Sub Total -->
                                <tr class="border-t bg-slate-50">
                                    <td colspan="5" class="px-4 py-2 text-right font-semibold text-slate-700">Sub Total</td>
                                    <td colspan="3" class="px-4 py-2 text-left font-semibold text-slate-900">
                                        {{ form.currency }} {{ subTotal.toFixed(2) }}
                                    </td>
                                </tr>

                                <!-- VAT INPUT -->
                                <tr class="bg-slate-50">
                                    <td colspan="5" class="px-4 py-2 text-right font-semibold text-slate-700">VAT (%)</td>
                                    <td colspan="3" class="px-4 py-2 text-left">
                                        <div class="flex items-center gap-2">
                                            <input
                                                type="number"
                                                min="0"
                                                step="0.01"
                                                placeholder="0"
                                                v-model.number="form.vat"
                                                class="w-24 rounded-md border border-slate-300 px-2 py-1 text-right text-sm text-black"
                                            />
                                            <span class="text-slate-600"> = {{ Number(vatAmount) }} </span>
                                        </div>
                                    </td>
                                </tr>

                                <!-- Discount INPUT -->
                                <tr class="bg-slate-50">
                                    <td colspan="5" class="px-4 py-2 text-right font-semibold text-slate-700">Discount</td>
                                    <td colspan="3" class="px-4 py-2 text-left">
                                        <div class="flex items-center gap-2">
                                            <input
                                                type="number"
                                                min="0"
                                                step="0.01"
                                                placeholder="0"
                                                v-model.number="form.discount"
                                                class="w-24 rounded-md border border-slate-300 px-2 py-1 text-right text-sm text-black"
                                            />
                                        </div>
                                    </td>
                                </tr>

                                <!-- Grand Total -->
                                <tr class="border-t bg-slate-100">
                                    <td colspan="5" class="px-4 py-3 text-right text-lg font-bold text-slate-800">Grand Total</td>
                                    <td colspan="3" class="px-4 py-3 text-left text-lg font-bold text-indigo-900">
                                        {{ grandTotal.toFixed(2) }}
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
                            class="inline-flex items-center gap-2 rounded-lg bg-red-600 px-4 py-2 text-sm font-semibold text-white transition hover:bg-blue-900"
                        >
                            + Add Items
                        </button>
                    </div>

                    <!-- Submit -->
                    <Button
                        type="submit"
                        class="w-full bg-blue-900 px-6 font-semibold text-white hover:bg-blue-600 md:w-auto"
                        :disabled="form.processing"
                    >
                        <LoaderCircle v-if="form.processing" class="mr-2 inline h-4 w-4 animate-spin" />
                        Save Invoice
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
