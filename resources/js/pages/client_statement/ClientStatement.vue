<script setup lang="ts">
import AppLayout from '@/layouts/AppLayout.vue';
import { clientOutstanding } from '@/routes';
import { ref, onMounted, computed } from 'vue'
import { type BreadcrumbItem } from '@/types';
import { toast } from 'vue3-toastify'
import { Head, Link, usePage, useForm} from '@inertiajs/vue3';
import { ArrowLeft, MapPin, Phone, Mail, Contact, Eye, FileDown } from 'lucide-vue-next'
import BaseModal from '@/components/ui/BaseModal.vue'
import ClientEditForm from '@/pages/client_statement/Partials/ClientEditModalForm.vue'
import type { Paginator } from '@/types/pagination';
import dayjs from "dayjs";
const page = usePage();
const auth_user = page.props.auth.user

const breadcrumbs: BreadcrumbItem[] = [
    {
        title: 'Client Statement',
        href: clientOutstanding().url,
    },
];

  

interface Invoice {
    id: number
    invoice_no: string
    invoice_date: string
    due_date: string
    total_amount: number | string
    paid_amount: number | string
    balance: number | string
    currency: string
    status: string
}

interface Payment {
    id: number
    payment_date: string
    amount: number | string
    payment_method: string
    invoice?: {
        invoice_no: string
        currency: string
    }
}

interface Client {
    id: number
    name: string
    email?: string
    phone?: string
    address?: string
    attention?: string
    note?: string
    invoices_count?: number
    payments_count?: number
    [key: string]: any
}

// ── Props ────────────────────────────────────────────────────────────────────

const props = defineProps<{
    client: Client
    invoices: Paginator<Invoice>        // ✅ was Array
    payments: Paginator<Payment>        // ✅ was Array
    activeTab?: string
    totalInvoiceAmount: number | string // ✅ Laravel returns decimal string e.g. "7875.00"
    totalPaidAmount: number | string    // ✅ same
    totalDueAmount: number | string
}>()

const totalInvoices = computed(() => props.client.invoices_count || 0)
const totalPayments = computed(() => props.client.payments_count || 0)

const note = ref(props.client.note || '')

const isEditingNote = ref(false)

const showModal = ref(false)
const selectedClient = ref(null)

const noteForm = useForm({
    note: props.client.note || ''
})

function openEditModal(client: any) {
    selectedClient.value = client
    showModal.value = true
}

function handleSuccess() {
    showModal.value = false

    toast.success('Client updated successfully')
}

const saveNote = () => {

    noteForm.put(
        route('client-statement.update-note', props.client.id),
        {
            preserveScroll: true,
            onSuccess: () => {
                note.value = noteForm.note
                isEditingNote.value = false

                toast.success('Note updated successfully')
            }
        }
    )
}

const editNote = () => {
    noteForm.note = note.value
    isEditingNote.value = true
}

const cancelEdit = () => {
    isEditingNote.value = false
}





const initials = computed(() => {
    if (!props.client?.name) return ''

    const words = props.client.name.trim().split(/\s+/)

    if (words.length === 1) {
        return words[0].substring(0, 2).toUpperCase()
    }

    return (
        words[0][0] +
        words[words.length - 1][0]
    ).toUpperCase()
})

const billingCurrency = (currency) => {
    switch (currency) {
        case 'BDT':
            return {
                text: 'BDT',
                class: 'bg-green-100 text-green-700'
            }

        case 'USD':
            return {
                text: 'USD',
                class: 'bg-blue-100 text-blue-700'
            }

        default:
            return {
                text: '-',
                class: 'bg-gray-100 text-gray-700'
            }
    }
}

const getStatusBadgeClass = (status) => {
    const classes = {
        draft: 'bg-gray-100 text-gray-700',
        sent: 'bg-blue-100 text-blue-700',
        partial: 'bg-yellow-100 text-yellow-700',
        paid: 'bg-green-100 text-green-700',
        overdue: 'bg-red-100 text-red-700',
        cancelled: 'bg-red-200 text-red-800'
    }

    return classes[status?.toLowerCase()] || 'bg-gray-100 text-gray-700'
}

const statusLabel = (status) => {
  if (!status) return '-'

  const val = status.toLowerCase()

    if (val === 'draft') return 'Draft'
    if (val === 'sent') return 'Sent'
    if (val === 'partial') return 'Partial'
    if (val === 'paid') return 'Paid'
    if (val === 'overdue' || val === 'due') return 'Due'
    if (val === 'cancelled') return 'Cancelled'

    return '-'
}


const activeTab = ref('invoice')

onMounted(() => {
    const url = new URL(window.location.href)
    activeTab.value = url.searchParams.get('tab') || 'invoice'
})

function isActivePage(link) {
    if (!link.url) return false

    const linkUrl = new URL(link.url)
    const currentUrl = new URL(window.location.href)

    const linkPage = linkUrl.searchParams.get('page') || '1'
    const currentPage = currentUrl.searchParams.get('page') || '1'

    // 🔥 ONLY PAGE compare (tab ignore)
    return linkPage === currentPage
}


function setTab(tab) {
    const url = new URL(window.location.href)

    url.searchParams.set('tab', tab)
    url.searchParams.delete('page') // 🔥 CRITICAL

    window.history.pushState({}, '', url)

    activeTab.value = tab
}

function paginatedUrl(url) {
    if (!url) return null

    const current = new URL(window.location.href)
    const tab = current.searchParams.get('tab') || 'invoice'

    const newUrl = new URL(url)
    newUrl.searchParams.set('tab', tab)

    return newUrl.toString()
}

function downloadInvoicePdf() {
    window.open(route('client-statement.invoices-pdf', props.client.id), '_blank')
}


</script>

<template>
    <Head title="Invoices List" />
    <AppLayout :breadcrumbs="breadcrumbs">
        <div class="flex h-full flex-1 flex-col gap-4 overflow-x-auto rounded-xl p-4">
            <div>
                <Link
                    :href="clientOutstanding().url"
                    class="inline-flex items-center gap-2 rounded-lg bg-red-700 px-4 py-2 text-sm font-medium text-white shadow-sm transition hover:bg-red-800"
                >
                    <ArrowLeft class="h-4 w-4" />
                    Back to Client Report
                </Link>
            </div>
            <div class="grid grid-cols-12 gap-6">
                <!-- Client Details -->
                <div class="col-span-12 lg:col-span-3">
                    <div class="bg-white rounded-2xl border border-gray-200 shadow-sm overflow-hidden">
                        <!-- Header -->
                        <div class="bg-gradient-to-r from-blue-900 to-blue-700 p-6 text-white">
                            <div class="flex items-center gap-4">
                                <div
                                    class="w-16 h-16 rounded-full bg-white/20 backdrop-blur flex items-center justify-center border border-white/30"
                                >
                                    <span class="text-xl font-bold">{{ initials }}</span>
                                </div>

                                <div>
                                    <h2 class="text-lg font-semibold">
                                        {{ client.name }}
                                    </h2>
                                    <span
                                        class="inline-flex items-center mt-2 px-2.5 py-1 rounded-full text-xs font-medium bg-green-100 text-green-700"
                                    >
                                        Active
                                    </span>
                                </div>

                            </div>

                        </div>

                        <!-- Body -->
                        <div class="p-6">

                            <div class="space-y-5">
                                <!-- Company -->
                                <div class="flex items-start gap-3" v-if="client.attention">
                                    <div class="p-2 rounded-lg bg-blue-50">
                                        <Contact class="w-5 h-5 text-blue-600" />
                                    </div>

                                    <div>
                                        <p class="text-xs uppercase tracking-wide text-gray-400">
                                            ATTN
                                        </p>
                                        <p class="text-sm font-medium text-gray-700">
                                            {{ client.attention }}
                                        </p>
                                    </div>
                                </div>

                                <!-- Email -->
                                <div class="flex items-start gap-3" v-if="client.email">
                                    <div class="p-2 rounded-lg bg-indigo-50">
                                        <Mail class="w-5 h-5 text-indigo-600" />
                                    </div>

                                    <div>
                                        <p class="text-xs uppercase tracking-wide text-gray-400">
                                            Email
                                        </p>
                                        <p class="text-sm font-medium text-gray-700">
                                            {{ client.email }}
                                        </p>
                                    </div>
                                </div>

                                <!-- Phone -->
                                <div class="flex items-start gap-3" v-if="client.phone">
                                    <div class="p-2 rounded-lg bg-green-50">
                                       <Phone class="w-5 h-5 text-green-600" />
                                    </div>

                                    <div>
                                        <p class="text-xs uppercase tracking-wide text-gray-400">
                                            Phone
                                        </p>
                                        <p class="text-sm font-medium text-gray-700">
                                            {{ client.phone }}
                                        </p>
                                    </div>
                                </div>

                                <!-- Address -->
                                <div class="flex items-start gap-3" v-if="client.address">
                                    <div class="p-2 rounded-lg bg-red-50">
                                        <MapPin class="w-5 h-5 text-red-500" />
                                    </div>

                                    <div>
                                        <p class="text-xs uppercase tracking-wide text-gray-400">
                                            Address
                                        </p>
                                        <p class="text-sm font-medium text-gray-700">
                                            {{ client.address }}
                                        </p>
                                    </div>
                                </div>

                            </div>

                            <!-- Stats -->
                            <div class="grid grid-cols-2 gap-3 mt-8">

                                <div class="bg-blue-50 rounded-xl p-4 text-center">
                                    <p class="text-xs text-gray-500">
                                        Invoices
                                    </p>
                                    <p class="text-xl font-bold text-blue-700">
                                       {{ totalInvoices }}
                                    </p>
                                </div>

                                <div class="bg-green-50 rounded-xl p-4 text-center">
                                    <p class="text-xs text-gray-500">
                                        Payments
                                    </p>
                                    <p class="text-xl font-bold text-green-700">
                                        {{ totalPayments }}
                                    </p>
                                </div>

                            </div>

                            <!-- Notes -->
                            <div class="mt-6 p-4 bg-gray-50 rounded-xl">

                                <div class="flex items-center justify-between mb-2">

                                    <p class="text-xs uppercase tracking-wide text-gray-400">
                                        Notes
                                    </p>

                                    <button
                                        v-if="!isEditingNote"
                                        @click="editNote"
                                        class="text-blue-600 hover:text-blue-800 text-sm font-medium"
                                    >
                                        Edit
                                    </button>

                                </div>

                                <!-- View Mode -->
                                <div v-if="!isEditingNote">
                                    <p class="text-sm text-gray-600">
                                        {{ noteForm.note }}
                                    </p>
                                </div>

                                <!-- Edit Mode -->
                                <div v-else>

                                    <textarea
                                        v-model="noteForm.note"
                                        rows="4"
                                        class="w-full text-gray-900 p-2 rounded-lg border border-gray-300 focus:border-blue-500 focus:ring-blue-500"
                                    ></textarea>

                                    <div class="flex justify-end gap-2 mt-3">

                                        <button
                                            @click="cancelEdit"
                                            class="px-4 py-2 border border-gray-300 rounded-lg text-gray-600"
                                        >
                                            Cancel
                                        </button>

                                        <button
                                            @click="saveNote"
                                            :disabled="noteForm.processing"
                                            class="px-4 py-2 bg-blue-900 text-white rounded-lg"
                                        >
                                            Save
                                        </button>

                                    </div>

                                </div>

                            </div>

                            <!-- Button -->
                            <button @click="openEditModal(client)"
                                class="w-full mt-6 bg-blue-900 hover:bg-blue-800 text-white font-medium py-3 rounded-xl transition"
                            >
                                Edit Client
                            </button>

                        </div>

                    </div>
                </div>
                <div class="col-span-12 lg:col-span-9">
                    <!-- Tabs -->
                    <div class="border-b">

                        <div class="flex">
                            <button
                                @click="setTab('invoice')"
                                :class="[
                                    'px-8 py-5 font-semibold border-b-2 transition',
                                    activeTab === 'invoice'
                                        ? 'border-blue-600 text-blue-900'
                                        : 'border-transparent text-gray-500'
                                ]"
                            >
                                Invoices
                            </button>

                            <button
                                @click="setTab('payment')"
                                :class="[
                                    'px-8 py-5 font-semibold border-b-2 transition',
                                    activeTab === 'payment'
                                        ? 'border-blue-600 text-blue-900'
                                        : 'border-transparent text-gray-500'
                                ]"
                            >
                                Payments
                            </button>
                        </div>
                    </div>

                    <!-- Financial Summary -->
                    <div class="mt-6">
                        <p class="text-xs uppercase tracking-wide text-gray-400 mb-3">
                            Financial Summary
                        </p>

                        <div class="grid grid-cols-3 gap-2">

                            <!-- Total Invoice -->
                            <div class="rounded-xl bg-blue-50 border border-blue-100 p-3 text-center">
                                <p class="text-[11px] text-gray-500 mb-1">
                                    Invoice
                                </p>

                                <p class="text-sm font-bold text-blue-700">
                                    {{ Number(totalInvoiceAmount).toFixed(2) }}
                                </p>
                            </div>

                            <!-- Total Paid -->
                            <div class="rounded-xl bg-green-50 border border-green-100 p-3 text-center">
                                <p class="text-[11px] text-gray-500 mb-1">
                                    Paid
                                </p>

                                <p class="text-sm font-bold text-green-700">
                                    {{ Number(totalPaidAmount).toFixed(2) }}
                                </p>
                            </div>

                            <!-- Total Due -->
                            <div class="rounded-xl bg-red-50 border border-red-100 p-3 text-center">
                                <p class="text-[11px] text-gray-500 mb-1">
                                    Due
                                </p>

                                <p class="text-sm font-bold text-red-700">
                                    {{ Number(totalDueAmount).toFixed(2) }}
                                </p>
                            </div>

                        </div>
                    </div>

                    <!-- Invoice Tab -->
                    <div v-if="activeTab === 'invoice'" class="p-6">

                        <div class="flex justify-between items-center mb-6">
                            <h2 class="text-2xl font-bold text-blue-900">Invoices</h2>
                            <div class="flex items-center gap-3">
                                <button
                                    @click="downloadInvoicePdf"
                                    class="flex items-center gap-2 border border-red-200 bg-red-50 text-red-700 px-5 py-3 rounded-lg hover:bg-red-100 font-medium"
                                >
                                    <FileDown class="w-5 h-5" />
                                    Download PDF
                                </button>
                                <Link :href="route('invoice.create')">
                                    <button
                                        class="bg-blue-900 text-white px-5 py-3 rounded-lg hover:bg-blue-700"
                                    >
                                        + New Invoice
                                    </button>
                                </Link>
                            </div>
                        </div>

                        <div class="overflow-x-auto rounded-xl border border-gray-200 bg-white shadow-sm">
                            <table class="min-w-full border-collapse text-left text-sm">
                                <thead class="sticky top-0 bg-blue-900 text-gray-100 text-bold">
                                    <tr>
                                        <th class="p-3 border text-left">Invoice #</th>
                                        <th class="p-3 border text-left">Date</th>
                                        <!-- <th class="p-3 border text-left">Due Date</th> -->
                                        <th class="p-3 border text-right">Total</th>
                                        <th class="p-3 border text-right">Paid</th>
                                        <th class="p-3 border text-right">Balance</th>
                                        <th class="p-3 border text-left">Status</th>
                                        <th class="p-3 border text-left">Action</th>
                                    </tr>
                                </thead>

                                <tbody>
                                    <tr v-if="!props.invoices.data || props.invoices.data.length === 0">
                                        <td colspan="7" class="text-center py-4 text-red-600 font-medium">
                                        ⚠️ No invoice data found
                                        </td>
                                    </tr>
                                    <tr
                                        v-for="invoice in props.invoices.data"
                                        :key="invoice.id"
                                        class="border-t"
                                    >
                                        <td class="p-3 border font-semibold text-gray-900">
                                            <Link :href="route('invoice.show', invoice.id)">
                                                {{ invoice.invoice_no }}
                                            </Link>
                                        </td>
                                        <td class="p-3 border text-gray-600">{{ dayjs(invoice.invoice_date).format('MMMM D, YYYY') }}</td>
                                        <!-- <td class="p-3 border text-gray-900">{{ dayjs(invoice.due_date).format('MMMM D, YYYY') }}</td> -->
                                        <td class="p-3 border text-gray-900 text-right">
                                            <span
                                                :class="[
                                                    'px-2 py-1 rounded-full text-xs font-semibold',
                                                    billingCurrency(invoice.currency).class
                                                ]"
                                            >
                                                {{ billingCurrency(invoice.currency).text }}
                                            </span>
                                            {{ invoice.total_amount }}
                                        </td>
                                        <td class="p-3 border text-gray-900 text-right">
                                            <span
                                                :class="[
                                                    'px-2 py-1 rounded-full text-xs font-semibold',
                                                    billingCurrency(invoice.currency).class
                                                ]"
                                            >
                                                {{ billingCurrency(invoice.currency).text }}
                                            </span>
                                            {{ parseFloat(invoice.paid_amount).toFixed(2)}}
                                        </td>
                                        <td class="p-3 border text-gray-900 text-right">
                                            <span
                                                :class="[
                                                    'px-2 py-1 rounded-full text-xs font-semibold',
                                                    billingCurrency(invoice.currency).class
                                                ]"
                                            >
                                                {{ billingCurrency(invoice.currency).text }}
                                            </span>
                                            {{ parseFloat(invoice.balance).toFixed(2) }}
                                        </td>

                                        <td class="p-3 border text-gray-900">
                                            <span
                                                class="px-3 py-1 text-xs rounded-full font-medium"
                                                :class="getStatusBadgeClass(invoice.status)"
                                            >
                                                {{ statusLabel(invoice.status) }}
                                            </span>
                                        </td>
                                        <td class="px-4 py-2 border">
                                            <div class="flex items-center gap-2">
                                                <Link :href="route('invoice.show', invoice.id)">
                                                    <button class="text-green-600 hover:text-green-800 rounded-md border border-green-200 px-3 py-1.5 text-xs font-medium hover:bg-blue-50">
                                                    <Eye class="w-5 h-5" />
                                                    </button>
                                                </Link>
                                            </div>
                                        </td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>

                        <!-- Pagination -->
                        <div v-if="invoices.total > invoices.per_page"
                            class="flex justify-center mt-4 gap-1">

                            <template v-for="(link, index) in invoices.links" :key="index">

                                <Link
                                    v-if="link.url"
                                    :href="paginatedUrl(link.url)"
                                    class="px-3 py-1 border rounded"
                                   :class="isActivePage(link)
                                    ? 'bg-blue-600 text-white border-blue-600'
                                    : 'bg-white text-gray-700 hover:bg-gray-100'"
                                >
                                    <span v-html="link.label"></span>
                                </Link>

                                <span v-else
                                    class="px-3 py-1 text-gray-400 border rounded"
                                    v-html="link.label" />
                            </template>
                        </div>

                    </div>

                    <!-- Payment Tab -->
                    <div v-if="activeTab === 'payment'" class="p-6">

                        <div class="flex justify-between items-center mb-6">
                            <h2 class="text-2xl font-bold text-blue-900">Payments</h2>

                            <!-- <button
                                class="border border-blue-600 text-blue-600 px-5 py-3 rounded-lg"
                            >
                                Download Report
                            </button> -->
                        </div>

                        <div class="overflow-x-auto rounded-xl border border-gray-200 bg-white shadow-sm">
                            <table class="min-w-full border-collapse text-left text-sm">
                                <thead class="sticky top-0 bg-blue-900 text-gray-100 text-bold">
                                    <tr>
                                        <!-- <th class="p-3 border text-left">Payment #</th> -->
                                        <th class="p-3 border text-left">Date</th>
                                        <th class="p-3 border text-left">Invoice #</th>
                                        <th class="p-3 border text-right">Amount</th>
                                        <th class="p-3 border text-left">Method</th>
                                        <!-- <th class="p-3 border text-left">Status</th> -->
                                    </tr>
                                </thead>

                                <tbody>
                                    <tr v-if="!props.payments.data || props.payments.data.length === 0">
                                        <td colspan="5" class="text-center py-4 text-red-600 font-medium">
                                        ⚠️ No payment data found
                                        </td>
                                    </tr>
                                    <tr
                                        v-for="payment in props.payments.data"
                                        :key="payment.id"
                                        class="border-t"
                                    >
                                        <!-- <td class="p-3 border text-gray-900">{{ payment.number }}</td> -->
                                        <td class="p-3 border text-gray-900">
                                            {{ dayjs(payment.payment_date).format('MMMM D, YYYY') }}
                                        </td>
                                        <td class="p-3 border text-gray-900">{{ payment?.invoice?.invoice_no }}</td>
                                        <td class="p-3 border text-gray-900 text-right">
                                            <span
                                                :class="[
                                                    'px-2 py-1 rounded-full text-xs font-semibold',
                                                    billingCurrency(payment?.invoice.currency).class
                                                ]"
                                            >
                                                {{ billingCurrency(payment?.invoice.currency).text }}
                                            </span>
                                            {{ payment.amount }}
                                        </td>
                                        <td class="p-3 border text-gray-900">{{ payment.payment_method }}</td>

                                        <!-- <td class="p-3 border text-gray-900">
                                            <span
                                                class="bg-green-100 text-green-700 px-3 py-1 rounded-md text-sm"
                                            >
                                                {{ payment.status }}
                                            </span>
                                        </td> -->
                                    </tr>
                                </tbody>
                            </table>
                        </div>

                        <!-- Pagination -->
                        <div v-if="payments.total > payments.per_page"
                            class="flex justify-center mt-4 gap-1">

                            <template v-for="(link, index) in payments.links" :key="index">

                                <Link
                                    v-if="link.url"
                                    :href="paginatedUrl(link.url)"
                                    class="px-3 py-1 border rounded"
                                    :class="isActivePage(link)
                                        ? 'bg-blue-600 text-white border-blue-600'
                                        : 'bg-white text-gray-700 hover:bg-gray-100'"
                                >
                                    <span v-html="link.label"></span>
                                </Link>

                                <span v-else
                                    class="px-3 py-1 text-gray-400 border rounded"
                                    v-html="link.label" />
                            </template>
                        </div>

                    </div>
                </div>

            </div>
        </div>
        <BaseModal
            :show="showModal"
            title="Edit Client"
            @close="showModal = false"
        >
            <ClientEditForm
                :client="selectedClient"
                @success="handleSuccess"
                @close="showModal = false"
            />
        </BaseModal>
    </AppLayout>
</template>

