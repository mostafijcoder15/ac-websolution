<script setup lang="ts">
import AppLayout from '@/layouts/AppLayout.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Head, Link, useForm } from '@inertiajs/vue3';
import { LoaderCircle } from 'lucide-vue-next';
import { computed, onBeforeUnmount, onMounted, ref, watch } from 'vue';
import BaseModal from '@/components/ui/BaseModal.vue';
import FreelancerForm from '@/pages/freelancer/Partials/FreelancerForm.vue';
import flatpickr from 'flatpickr';
import { toast } from 'vue3-toastify';
import { type BreadcrumbItem } from '@/types';
import Treeselect from '@zanmato/vue3-treeselect';

const props = defineProps<{
    freelancers: Array<{
        id: number;
        name: string;
        phone?: string | null;
        project_name?: string | null;
        status: number;
    }>;
    accounts: Array<any>;
    voucher_no: string;
    journal?: any;
    created_freelancer_id?: number | null;
}>();

const isEdit = computed(() => !!props.journal);

const breadcrumbs = computed<BreadcrumbItem[]>(() =>
    isEdit.value
        ? [
              { title: 'Freelancer Payment Report', href: route('freelancer.payment-report') },
              { title: 'Edit Freelancer Payment', href: route('freelancer.payment.edit', props.journal.id) },
          ]
        : [
              { title: 'Payment Freelancer', href: route('freelancer.payment') },
          ],
);

const showAddModal = ref(false);

function handleAddSuccess() {
    showAddModal.value = false;
    toast.success('Freelancer created successfully');
}

const dateInput = ref<HTMLInputElement | null>(null);
let fp: any = null;

const form = useForm({
    freelancer_id: (props.journal?.freelancer_id ?? '') as string | number,
    transaction_date: '',
    voucher_no: props.journal?.voucher_no ?? props.voucher_no,
    description: props.journal?.description ?? '',
    entries: props.journal
        ? props.journal.details.map((d: any) => ({
              account_id: d.account_id,
              debit: Number(d.debit) || ('' as any),
              credit: Number(d.credit) || ('' as any),
              remarks: d.remarks ?? '',
          }))
        : [{ account_id: null as number | null, debit: '' as any, credit: '' as any, remarks: '' }],
});

watch(
    () => props.created_freelancer_id,
    (id) => {
        if (id) {
            form.freelancer_id = id;
        }
    },
    { immediate: true },
);

const addRow = () => {
    form.entries.push({ account_id: null, debit: '', credit: '', remarks: '' });
};

const removeRow = (index: number) => {
    if (form.entries.length > 1) {
        form.entries.splice(index, 1);
    }
};

const totalDebit = computed(() =>
    form.entries.reduce((sum, row) => sum + Number(row.debit || 0), 0),
);

const totalCredit = computed(() =>
    form.entries.reduce((sum, row) => sum + Number(row.credit || 0), 0),
);

const isBalanced = computed(() => totalDebit.value === totalCredit.value && totalDebit.value > 0);

const entryError = (index: number, field: string) => {
    return (form.errors as Record<string, string>)[`entries.${index}.${field}`] ?? '';
};

const entryHasError = (index: number, field: string) => !!entryError(index, field);

const submit = () => {
    if (!form.freelancer_id) {
        toast.error('Please select a freelancer');
        return;
    }
    if (!form.transaction_date) {
        toast.error('Please select payment date');
        return;
    }
    if (!isBalanced.value) {
        toast.error('Debit & Credit must be equal');
        return;
    }

    form.entries = form.entries.map((r) => ({
        ...r,
        debit: Number(r.debit) || 0,
        credit: Number(r.credit) || 0,
    }));

    const options = {
        preserveScroll: true,
        onSuccess: () => {
            toast.success(isEdit.value ? 'Freelancer payment updated successfully' : 'Freelancer payment saved successfully');
            if (!isEdit.value) {
                form.freelancer_id = '';
                form.description = '';
                form.entries = [{ account_id: null, debit: '', credit: '', remarks: '' }];
                form.clearErrors();
            }
        },
        onError: () => {
            toast.error('Please fix the errors');
        },
    };

    if (isEdit.value) {
        form.put(route('freelancer.payment.update', props.journal.id), options);
    } else {
        form.post(route('freelancer.payment.store'), options);
    }
};

onMounted(() => {
    const today = new Date();
    const formattedToday = today.toLocaleDateString('en-GB').split('/').join('-');
    const initialDate = isEdit.value && props.journal?.transaction_date ? props.journal.transaction_date : formattedToday;
    form.transaction_date = initialDate;

    if (dateInput.value) {
        fp = flatpickr(dateInput.value, {
            dateFormat: 'd-m-Y',
            defaultDate: initialDate,
            maxDate: 'today',
            onChange: (_, dateStr) => (form.transaction_date = dateStr),
        });
    }
});

onBeforeUnmount(() => {
    if (fp) fp.destroy();
});

function buildTree(list: any[]) {
    const map: Record<number, any> = {};
    const roots: any[] = [];

    list.forEach((item) => {
        map[item.id] = {
            id: Number(item.id),
            label: item.account_name,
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

    function clean(nodes: any[]) {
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
</script>

<template>
    <Head :title="isEdit ? 'Edit Freelancer Payment' : 'Payment Freelancer'" />
    <AppLayout :breadcrumbs="breadcrumbs">
        <div class="flex h-full flex-1 flex-col gap-4 overflow-x-auto rounded-xl p-4">
            <div class="rounded-xl border border-gray-200 bg-white p-6 shadow-sm">
                <div v-if="isEdit" class="mb-4">
                    <Link
                        :href="route('freelancer.payment-report')"
                        class="inline-flex items-center gap-1 rounded-lg bg-blue-900 px-4 py-2 text-sm font-medium text-white hover:bg-blue-700"
                    >
                        ← Back
                    </Link>
                </div>
                <form @submit.prevent="submit" class="space-y-6">
                    <!-- Freelancer + Date -->
                    <div class="grid grid-cols-1 gap-6 md:grid-cols-3">
                        <div class="grid gap-2">
                            <Label class="font-medium text-indigo-900">
                                Freelancer <span class="text-red-500">*</span>
                            </Label>
                            <div class="flex items-center gap-2">
                                <select
                                    v-model="form.freelancer_id"
                                    :class="[
                                        'w-full rounded-md border bg-white px-3 py-2 text-sm text-gray-900 shadow-sm',
                                        form.errors.freelancer_id
                                            ? 'border-red-500'
                                            : 'border-indigo-200 focus:border-indigo-500 focus:ring-indigo-500',
                                    ]"
                                >
                                    <option value="">-- Select Freelancer --</option>
                                    <option
                                        v-for="freelancer in props.freelancers"
                                        :key="freelancer.id"
                                        :value="freelancer.id"
                                    >
                                        {{ freelancer.name }}
                                        <template v-if="freelancer.phone"> - {{ freelancer.phone }}</template>
                                        <template v-if="freelancer.project_name"> ({{ freelancer.project_name }})</template>
                                    </option>
                                </select>
                                <button
                                    type="button"
                                    @click="showAddModal = true"
                                    title="Add Freelancer"
                                    class="flex h-9 w-9 shrink-0 items-center justify-center rounded-md bg-blue-900 text-lg font-bold text-white hover:bg-blue-600"
                                >
                                    +
                                </button>
                            </div>
                            <p v-if="form.errors.freelancer_id" class="text-xs text-red-600">
                                {{ form.errors.freelancer_id }}
                            </p>
                        </div>

                        <div class="grid gap-2">
                            <Label class="font-medium text-indigo-900">
                                Payment Date <span class="text-red-500">*</span>
                            </Label>
                            <input
                                ref="dateInput"
                                type="text"
                                placeholder="Select payment date"
                                :class="[
                                    'w-full rounded-md border bg-white px-3 py-2 text-sm text-gray-900 focus:ring-1',
                                    form.errors.transaction_date
                                        ? 'border-red-500'
                                        : 'border-indigo-200 focus:border-indigo-500 focus:ring-indigo-500',
                                ]"
                            />
                            <p v-if="form.errors.transaction_date" class="text-xs text-red-600">
                                {{ form.errors.transaction_date }}
                            </p>
                        </div>

                        <div class="grid gap-2">
                            <Label class="font-medium text-indigo-900">Journal No</Label>
                            <input
                                v-model="form.voucher_no"
                                readonly
                                class="w-full cursor-not-allowed rounded-md border border-indigo-200 bg-gray-100 px-3 py-2 text-sm text-gray-900"
                            />
                        </div>
                    </div>

                    <!-- Description -->
                    <div class="grid gap-2">
                        <Label class="font-medium text-indigo-900">Description</Label>
                        <textarea
                            v-model="form.description"
                            rows="2"
                            placeholder="Write description here..."
                            class="w-full resize-none rounded-lg border border-indigo-200 bg-white px-3 py-2 text-sm text-gray-900 placeholder-gray-400 shadow-sm focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-500"
                        ></textarea>
                        <p v-if="form.errors.description" class="text-xs text-red-600">
                            {{ form.errors.description }}
                        </p>
                    </div>

                    <!-- Accounting Entry -->
                    <div>
                        <h2 class="text-xl font-bold tracking-wide text-gray-800">
                            🏦 Accounting Entry
                        </h2>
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
                                <tr
                                    v-for="(row, index) in form.entries"
                                    :key="index"
                                    :class="[
                                        'border-b transition',
                                        entryHasError(index, 'account_id') ||
                                        entryHasError(index, 'debit') ||
                                        entryHasError(index, 'credit')
                                            ? 'bg-red-50 hover:bg-red-50'
                                            : 'hover:bg-slate-50',
                                    ]"
                                >
                                    <td class="px-4 py-3 align-top">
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
                                            class="text-gray-900 journal-treeselect"
                                        />
                                        <p
                                            v-if="entryHasError(index, 'account_id')"
                                            class="mt-1 text-xs text-red-600"
                                        >
                                            {{ entryError(index, 'account_id') }}
                                        </p>
                                    </td>

                                    <td class="px-4 py-3 text-right align-top">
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

                                    <td class="px-4 py-3 text-right align-top">
                                        <Input
                                            type="number"
                                            step="0.01"
                                            min="0"
                                            placeholder="0.00"
                                            v-model.number="row.credit"
                                            class="bg-white text-right text-black"
                                            style="background: white"
                                        />
                                    </td>

                                    <td class="px-4 py-3 align-top">
                                        <Input
                                            v-model="row.remarks"
                                            class="bg-white text-left text-black"
                                            style="background: white"
                                        />
                                    </td>

                                    <td class="px-4 py-3 text-center align-top">
                                        <button
                                            type="button"
                                            @click="removeRow(index)"
                                            class="rounded-md p-2 text-red-600 hover:bg-red-50"
                                        >
                                            ✕
                                        </button>
                                    </td>
                                </tr>
                            </tbody>
                            <tfoot>
                                <tr v-if="form.errors.entries" class="border-t bg-red-50">
                                    <td colspan="5" class="px-4 py-3 text-center text-sm font-medium text-red-600">
                                        {{ form.errors.entries }}
                                    </td>
                                </tr>
                                <tr class="border-t bg-slate-50">
                                    <td class="px-4 py-4 text-right font-semibold">Total</td>
                                    <td class="px-4 py-4 text-right font-bold text-indigo-900">
                                        {{ totalDebit.toFixed(2) }}
                                    </td>
                                    <td class="px-4 py-4 text-right font-bold text-indigo-900">
                                        {{ totalCredit.toFixed(2) }}
                                    </td>
                                    <td colspan="2" class="px-4 py-4 text-center">
                                        <span v-if="isBalanced" class="font-semibold text-green-600">
                                            Balanced
                                        </span>
                                        <span v-else class="font-semibold text-red-600"> Not Balanced </span>
                                    </td>
                                </tr>
                            </tfoot>
                        </table>
                    </div>

                    <!-- Add Row -->
                    <div class="flex justify-end">
                        <button
                            type="button"
                            @click="addRow"
                            class="rounded-lg bg-red-600 px-4 py-2 text-white hover:bg-blue-900"
                        >
                            + Add Account
                        </button>
                    </div>

                    <!-- Submit -->
                    <Button
                        type="submit"
                        class="w-full bg-blue-900 px-6 font-semibold text-white hover:bg-blue-600 md:w-auto"
                        :disabled="form.processing"
                    >
                        <LoaderCircle
                            v-if="form.processing"
                            class="mr-2 inline h-4 w-4 animate-spin"
                        />
                        {{ isEdit ? 'Update Payment' : 'Save Payment' }}
                    </Button>
                </form>
            </div>
        </div>

        <BaseModal
            :show="showAddModal"
            title="Add Freelancer"
            @close="showAddModal = false"
        >
            <FreelancerForm
                :isEdit="false"
                redirect-to="payment"
                @success="handleAddSuccess"
                @close="showAddModal = false"
            />
        </BaseModal>
    </AppLayout>
</template>
