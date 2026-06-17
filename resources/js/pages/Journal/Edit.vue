<script setup lang="ts">
import AppLayout from '@/layouts/AppLayout.vue'
import { Button } from '@/components/ui/button'
import { Input } from '@/components/ui/input'
import { Label } from '@/components/ui/label'
import { Head, useForm, Link } from '@inertiajs/vue3'
import { LoaderCircle } from 'lucide-vue-next'
import { computed, ref, onMounted, onBeforeUnmount } from 'vue'
import flatpickr from 'flatpickr'
import { journal_entries } from '@/routes'
import { toast } from 'vue3-toastify'
import { type BreadcrumbItem } from '@/types';
import Treeselect from '@zanmato/vue3-treeselect' 

const breadcrumbs: BreadcrumbItem[] = [
    {
        title: 'Update Journal',
        href: journal_entries().url,
    },
];



const props = defineProps<{
    accounts: Array<any>
    voucher_no: string
    journal: any
}>()

const form = useForm({
    voucher_no: props.journal.voucher_no,
    transaction_date: props.journal.transaction_date,
    transaction_type: props.journal.transaction_type,
    description: props.journal.description,
    entries: props.journal.details
})

const hasError = (field: string) => {
  return !!form.errors[field]
}

const addRow = () => {
    form.entries.push({ account_id: null, debit: 0, credit: 0, remarks: '' })
}

const removeRow = (index: number) => {
    if (form.entries.length > 1) {
        form.entries.splice(index, 1)
    }
}

const totalDebit = computed(() => {
    return form.entries.reduce((sum, row) => sum + Number(row.debit), 0)
})

const totalCredit = computed(() => {
    return form.entries.reduce((sum, row) => sum + Number(row.credit), 0)
})

const isBalanced = computed(() => {
    return totalDebit.value === totalCredit.value && totalDebit.value > 0
})


const submit = () => {
    if (!isBalanced.value) {
        toast.error("Debit & Credit must be equal")
        return
    }

    form.put(`/journal-entries/update/${props.journal.id}`, {
        onSuccess: () => {
            toast.success('Journal updated successfully')
        },
        onError: () => {
            toast.error('Please fix errors')
        }
    })
}


const voucherDateInput = ref<HTMLInputElement | null>(null)
let fp: flatpickr.Instance | null = null

onMounted(() => {
  if (voucherDateInput.value) {
    fp = flatpickr(voucherDateInput.value, {
      dateFormat: 'd-m-Y',
      defaultDate: form.transaction_date || new Date(),
      allowInput: true,
      disableMobile: true,
      maxDate: 'today',
      onChange: (_dates, dateStr: string) => {
        form.transaction_date = dateStr
      }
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
    <Head class="text-indigo-900 font-medium" title="Create Journal"/>
    <AppLayout :breadcrumbs="breadcrumbs">
        <div class="flex h-full flex-1 flex-col gap-4 overflow-x-auto rounded-xl p-4">
            <div class="flex items-center gap-3 justify-end">
                <Link :href="journal_entries()">
                    <button
                        class="px-5 py-2 bg-red-600 text-white rounded-lg shadow font-semibold hover:bg-blue-900 h-10"
                    >
                        Back
                    </button>
                </Link>
            </div>
            <div class="overflow-x-auto rounded-xl border border-gray-200 bg-blue-30 shadow-sm p-6">

                <form @submit.prevent="submit" class="space-y-6">
                <!-- Header Section -->
                    <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
                        <div class="grid gap-2">
                            <Label class="text-indigo-900 font-medium">Journal No</Label>
                            <input v-model="form.voucher_no"
                                placeholder="Journal no"
                                readonly
                                class="w-full rounded-md border border-indigo-200 bg-gray-100 px-3 py-2
                                    text-sm text-gray-900 cursor-not-allowed" />

                        </div>

                        <div class="grid gap-2">
                            <Label class="text-indigo-900 font-medium">Transaction Type<span class="text-red-500">*</span></Label>
                            <select v-model="form.transaction_type"
                                @change="form.clearErrors('transaction_type')"
                                :class="[
                                    'bg-color border placeholder-gray-400 text-gray-900 rounded-md shadow-sm py-2 px-3',
                                    hasError('vendor_id')
                                        ? 'border-red-500 focus:border-red-500 focus:ring-red-500'
                                        : 'border-indigo-200 focus:border-indigo-500 focus:ring-indigo-500'
                                ]">
                                <option value="">-- Select --</option>
                                <option value="sale">Sale</option>
                                <option value="purchase">Purchase</option>
                                <option value="payment">Payment</option>
                                <option value="receipt">Receipt</option>
                            </select>
                        </div>

                        <div class="grid gap-2">
                            <Label class="text-indigo-900 font-medium">Transaction Date</Label>
                            <input ref="voucherDateInput" type="text"
                            v-model="form.transaction_date"
                                placeholder="Select transaction date"
                                class="w-full rounded-md border border-indigo-200 bg-white px-3 py-2
                                    text-sm text-gray-900 focus:border-indigo-500 focus:ring-1 focus:ring-indigo-500"/>
                        </div>
                    </div>
                    <!-- Description -->
                    <div class="grid gap-2">
                        <Label class="text-indigo-900 font-medium">Description</Label>
                        <textarea v-model="form.description"
                            rows="3"
                            placeholder="Write description here..."
                            class="w-full rounded-lg border border-indigo-200 bg-white px-3 py-2 text-sm text-gray-900
                                placeholder-gray-400 shadow-sm
                                focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500 focus:outline-none
                                transition duration-150 ease-in-out resize-none"
                        ></textarea>
                    </div>

                    <!-- Journal Table -->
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
                                <tr v-for="(row,index) in form.entries"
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
                                            @click="removeRow(index)"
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
                            @click="addRow"
                            class="px-4 py-2 bg-red-600 text-white rounded-lg hover:bg-blue-900">
                            + Add Account
                        </button>
                    </div>
                    <!-- Submit -->
                    <Button type="submit"
                        class="w-full md:w-auto px-6 bg-blue-900 text-white font-semibold hover:bg-blue-600">
                        <LoaderCircle v-if="form.processing"
                            class="h-4 w-4 animate-spin mr-2 inline" />
                        Update Journal
                    </Button>
                </form>
            </div>
        </div>
    <!-- </AuthBase> -->
    </AppLayout>
</template>





