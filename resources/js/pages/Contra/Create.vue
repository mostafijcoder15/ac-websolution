<script setup lang="ts">
import AppLayout from '@/layouts/AppLayout.vue'
import { Button } from '@/components/ui/button'
import { Input } from '@/components/ui/input'
import { Label } from '@/components/ui/label'
import { Head, useForm, Link } from '@inertiajs/vue3'
import { LoaderCircle } from 'lucide-vue-next'
import { ref, computed, onMounted, onBeforeUnmount } from 'vue'
import flatpickr from 'flatpickr'
import { toast } from 'vue3-toastify'
import { type BreadcrumbItem } from '@/types'
import Treeselect from '@zanmato/vue3-treeselect'

const breadcrumbs: BreadcrumbItem[] = [
    { title: 'Create Contra Voucher', href: '/contra' },
]

const props = defineProps<{
    accounts: Array<{ id: number; account_code: string; account_name: string; parent_id?: number | null }>
    voucher_no: string
}>()

const voucherDateInput = ref<HTMLInputElement | null>(null)
let fp: flatpickr.Instance | null = null

const form = useForm({
    voucher_no: props.voucher_no,
    voucher_date: '',
    from_account_id: null as number | null,
    to_account_id: null as number | null,
    amount: 0,
    description: '',
})

const hasError = (field: string) => !!form.errors[field]
const getError = (field: string) => form.errors[field] ?? ''

function buildTree(list: typeof props.accounts) {
    const map: Record<number, { id: number; label: string; parent_id: number | null; children: any[] }> = {}
    const roots: any[] = []

    list.forEach(item => {
        map[item.id] = {
            id: Number(item.id),
            label: `${item.account_code} — ${item.account_name}`,
            parent_id: item.parent_id ? Number(item.parent_id) : null,
            children: [],
        }
    })

    list.forEach(item => {
        const id = Number(item.id)
        const parentId = item.parent_id ? Number(item.parent_id) : null

        if (parentId && map[parentId]) {
            map[parentId].children.push(map[id])
        } else {
            roots.push(map[id])
        }
    })

    function clean(nodes: any[]) {
        nodes.forEach(node => {
            if (node.children.length === 0) {
                delete node.children
            } else {
                clean(node.children)
            }
        })
    }

    clean(roots)
    return roots
}

const treeOptions = computed(() => buildTree(props.accounts ?? []))

const previewReady = computed(() =>
    !!form.from_account_id &&
    !!form.to_account_id &&
    Number(form.amount) > 0
)

const previewAmount = computed(() => Number(form.amount).toFixed(2))

function accountLabel(id: number | null) {
    if (!id) return ''
    const acc = props.accounts.find(a => a.id === id)
    return acc ? `${acc.account_code} — ${acc.account_name}` : ''
}

const submit = () => {
    if (!form.from_account_id || !form.to_account_id) {
        toast.error('Please select both accounts')
        return
    }
    if (form.from_account_id === form.to_account_id) {
        toast.error('From and To accounts must be different')
        return
    }
    if (!form.amount || Number(form.amount) <= 0) {
        toast.error('Amount must be greater than zero')
        return
    }

    form.post('/contra/store', {
        onSuccess: () => toast.success('Contra voucher created successfully'),
        onError: () => toast.error('Please fix the errors'),
    })
}

onMounted(() => {
    form.voucher_no = props.voucher_no
    const today = new Date()
    const formattedToday = today.toLocaleDateString('en-GB').split('/').join('-')
    form.voucher_date = formattedToday

    if (voucherDateInput.value) {
        fp = flatpickr(voucherDateInput.value, {
            dateFormat: 'd-m-Y',
            defaultDate: formattedToday,
            maxDate: 'today',
            onChange: (_, dateStr) => (form.voucher_date = dateStr),
        })
    }
})

onBeforeUnmount(() => {
    if (fp) fp.destroy()
})
</script>

<template>
    <Head title="Create Contra Voucher" />
    <AppLayout :breadcrumbs="breadcrumbs">
        <div class="flex h-full flex-1 flex-col gap-4 overflow-x-auto rounded-xl p-4">
            <div class="flex items-center gap-3 justify-end">
                <Link href="/contra">
                    <button class="px-5 py-2 bg-red-600 text-white rounded-lg shadow font-semibold hover:bg-blue-900 h-10">
                        Back
                    </button>
                </Link>
            </div>

            <div class="overflow-x-auto rounded-xl border border-gray-200 bg-blue-30 shadow-sm p-6">
                <form @submit.prevent="submit" class="space-y-6">
                    <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
                        <div class="grid gap-2">
                            <Label class="text-indigo-900 font-medium">Voucher No</Label>
                            <input
                                v-model="form.voucher_no"
                                readonly
                                class="w-full rounded-md border border-indigo-200 bg-gray-100 px-3 py-2 text-sm text-gray-900 cursor-not-allowed"
                            />
                        </div>

                        <div class="grid gap-2">
                            <Label class="text-indigo-900 font-medium">Voucher Date<span class="text-red-500">*</span></Label>
                            <input
                                ref="voucherDateInput"
                                type="text"
                                placeholder="Select date"
                                :class="[
                                    'w-full rounded-md border bg-white px-3 py-2 text-sm text-gray-900 focus:ring-1',
                                    hasError('voucher_date') ? 'border-red-500' : 'border-indigo-200',
                                ]"
                            />
                            <p v-if="hasError('voucher_date')" class="text-xs text-red-600">{{ getError('voucher_date') }}</p>
                        </div>

                        <div class="grid gap-2">
                            <Label class="text-indigo-900 font-medium">Amount (BDT)<span class="text-red-500">*</span></Label>
                            <Input
                                type="number"
                                step="0.01"
                                min="0.01"
                                v-model.number="form.amount"
                                :class="hasError('amount') ? 'border-red-500' : ''"
                                @input="form.clearErrors('amount')"
                            />
                            <p v-if="hasError('amount')" class="text-xs text-red-600">{{ getError('amount') }}</p>
                        </div>
                    </div>

                    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                        <div class="grid gap-2">
                            <Label class="text-indigo-900 font-medium">From Account (Credit)<span class="text-red-500">*</span></Label>
                            <Treeselect
                                v-model="form.from_account_id"
                                :options="treeOptions"
                                :multiple="false"
                                :disable-branch-nodes="true"
                                :searchable="true"
                                :clearable="true"
                                :append-to-body="true"
                                :max-height="300"
                                :z-index="9999"
                                placeholder="Select source account"
                                class="text-gray-900 journal-treeselect"
                                @update:model-value="form.clearErrors('from_account_id')"
                            />
                            <p v-if="hasError('from_account_id')" class="text-xs text-red-600">{{ getError('from_account_id') }}</p>
                        </div>

                        <div class="grid gap-2">
                            <Label class="text-indigo-900 font-medium">To Account (Debit)<span class="text-red-500">*</span></Label>
                            <Treeselect
                                v-model="form.to_account_id"
                                :options="treeOptions"
                                :multiple="false"
                                :disable-branch-nodes="true"
                                :searchable="true"
                                :clearable="true"
                                :append-to-body="true"
                                :max-height="300"
                                :z-index="9999"
                                placeholder="Select destination account"
                                class="text-gray-900 journal-treeselect"
                                @update:model-value="form.clearErrors('to_account_id')"
                            />
                            <p v-if="hasError('to_account_id')" class="text-xs text-red-600">{{ getError('to_account_id') }}</p>
                        </div>
                    </div>

                    <div class="grid gap-2">
                        <Label class="text-indigo-900 font-medium">Description</Label>
                        <textarea
                            v-model="form.description"
                            rows="3"
                            placeholder="Transfer purpose or notes..."
                            class="w-full rounded-lg border border-indigo-200 bg-white px-3 py-2 text-sm text-gray-900 resize-none"
                        ></textarea>
                    </div>

                    <div class="rounded-xl border border-indigo-200 bg-white shadow-sm overflow-hidden">
                        <div class="bg-indigo-50 px-4 py-3 border-b border-indigo-200">
                            <p class="font-semibold text-indigo-900">Contra Debit / Credit Preview</p>
                            <p class="text-xs text-slate-600 mt-1">
                                Save করলে system automatically contra debit ও credit update করবে।
                            </p>
                        </div>

                        <div v-if="!previewReady" class="px-4 py-8 text-center text-slate-500 text-sm">
                            Preview দেখতে From Account, To Account এবং Amount পূরণ করুন।
                        </div>

                        <table v-else class="w-full text-sm">
                            <thead class="bg-blue-900 text-white">
                                <tr>
                                    <th class="px-4 py-3 text-left">Account</th>
                                    <th class="px-4 py-3 text-right w-32">Debit (Dr)</th>
                                    <th class="px-4 py-3 text-right w-32">Credit (Cr)</th>
                                    <th class="px-4 py-3 text-left">Remarks</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y">
                                <tr class="hover:bg-slate-50">
                                    <td class="px-4 py-3 text-gray-900">{{ accountLabel(form.to_account_id) }}</td>
                                    <td class="px-4 py-3 text-right font-semibold text-green-700">{{ previewAmount }}</td>
                                    <td class="px-4 py-3 text-right text-gray-400">—</td>
                                    <td class="px-4 py-3 text-gray-600">Transfer received</td>
                                </tr>
                                <tr class="hover:bg-slate-50">
                                    <td class="px-4 py-3 text-gray-900">{{ accountLabel(form.from_account_id) }}</td>
                                    <td class="px-4 py-3 text-right text-gray-400">—</td>
                                    <td class="px-4 py-3 text-right font-semibold text-red-700">{{ previewAmount }}</td>
                                    <td class="px-4 py-3 text-gray-600">Transfer paid</td>
                                </tr>
                            </tbody>
                            <tfoot class="bg-slate-100 font-semibold">
                                <tr>
                                    <td class="px-4 py-3 text-right text-gray-900">Total</td>
                                    <td class="px-4 py-3 text-right text-gray-900">{{ previewAmount }}</td>
                                    <td class="px-4 py-3 text-right text-gray-900">{{ previewAmount }}</td>
                                    <td class="px-4 py-3 text-green-700 text-sm">Balanced ✓</td>
                                </tr>
                            </tfoot>
                        </table>
                    </div>

                    <Button type="submit" class="w-full md:w-auto px-6 bg-blue-900 text-white font-semibold hover:bg-blue-600">
                        <LoaderCircle v-if="form.processing" class="h-4 w-4 animate-spin mr-2 inline" />
                        Save Contra Voucher
                    </Button>
                </form>
            </div>
        </div>
    </AppLayout>
</template>
