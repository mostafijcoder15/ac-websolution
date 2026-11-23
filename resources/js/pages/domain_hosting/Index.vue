<script setup lang="ts">
import AppLayout from '@/layouts/AppLayout.vue'
import { type BreadcrumbItem } from '@/types'
import { Head, Link, router, useForm } from '@inertiajs/vue3'
import { Check, CheckCircle2, Copy, Edit, Eye, EyeOff, FileDown, Globe, History, Info, KeyRound, ListFilter, Loader2, Mail, MapPin, Phone, Plus, Server, ShieldCheck, Trash2, User, X, XCircle } from 'lucide-vue-next'
import flatpickr from 'flatpickr'
import { computed, onBeforeUnmount, onMounted, ref } from 'vue'
import Swal from 'sweetalert2'

const breadcrumbs: BreadcrumbItem[] = [{ title: 'Domain & Hosting Management', href: '/domain-hosting' }]
const props = defineProps<{ records: any; filters: { phone?: string; expire_date?: string; status?: string } }>()
const filters = useForm({ phone: props.filters.phone || '', expire_date: props.filters.expire_date || '', status: props.filters.status || '' })
const expireDateRef = ref<HTMLInputElement | null>(null)
let expirePicker: flatpickr.Instance | null = null
const detailRecord = ref<any>(null)
const revealed = ref<Record<string, boolean>>({})
const copiedKey = ref<string | null>(null)
const openDetail = (record: any) => { detailRecord.value = record; revealed.value = {}; copiedKey.value = null }
const copyValue = async (value: string | null, key: string) => {
    if (!value) return
    try {
        if (navigator.clipboard && window.isSecureContext) {
            await navigator.clipboard.writeText(value)
        } else {
            const textarea = document.createElement('textarea')
            textarea.value = value
            textarea.style.position = 'fixed'
            textarea.style.opacity = '0'
            document.body.appendChild(textarea)
            textarea.focus()
            textarea.select()
            document.execCommand('copy')
            document.body.removeChild(textarea)
        }
        copiedKey.value = key
        setTimeout(() => { if (copiedKey.value === key) copiedKey.value = null }, 1500)
    } catch { /* clipboard unavailable */ }
}
const serviceFields = computed(() => {
    const r = detailRecord.value
    return r ? [
        { label: 'Provider', value: r.provider_name },
        { label: 'Service Type', value: serviceTypeLabel(r.service_type) },
        ...(r.service_type === 'other' ? [{ label: 'Service Type Remarks', value: r.service_type_remarks }] : []),
        { label: 'Hosting Plan', value: r.hosting_plan },
        { label: 'Server IP', value: r.server_ip },
        { label: 'Registration', value: r.registration_date },
        { label: 'Expire Date', value: r.expire_date },
    ] : []
})
const credentialGroups = computed(() => {
    const r = detailRecord.value
    return r ? [
        { title: 'cPanel', icon: Server, items: [
            { label: 'Username', value: r.cpanel_username, key: 'cp_u', secret: false },
            { label: 'Password', value: r.cpanel_password, key: 'cp_p', secret: true },
        ] },
        { title: 'Admin', icon: ShieldCheck, items: [
            { label: 'Username', value: r.admin_username, key: 'ad_u', secret: false },
            { label: 'Password', value: r.admin_password, key: 'ad_p', secret: true },
        ] },
        { title: 'Domain', icon: Globe, items: [
            { label: 'Panel', value: r.domain_panel, key: 'dm_pn', secret: false },
            { label: 'Email', value: r.domain_email, key: 'dm_e', secret: false },
            { label: 'Username', value: r.domain_username, key: 'dm_u', secret: false },
            { label: 'Password', value: r.domain_password, key: 'dm_p', secret: true },
        ] },
    ] : []
})
const serviceTypeLabel = (type: string | null) => ({ domain: 'Domain', hosting: 'Hosting', both: 'Both', other: 'Other' }[type as string] || '')
const expiryChip = (date: string | null) => {
    if (!date) return { text: 'No expiry date', cls: 'bg-white/15 text-blue-50 ring-white/20' }
    const t = new Date(`${date}T00:00:00`).getTime()
    const today = new Date().setHours(0, 0, 0, 0)
    const d = Math.ceil((t - today) / 86_400_000)
    if (d < 0) return { text: `Expired ${Math.abs(d)}d ago`, cls: 'bg-rose-500 text-white ring-rose-300/40' }
    if (d <= 30) return { text: d === 0 ? 'Expires today' : `${d} days left`, cls: 'bg-amber-400 text-amber-950 ring-amber-200/50' }
    return { text: `${d} days left`, cls: 'bg-emerald-400 text-emerald-950 ring-emerald-200/50' }
}

const logsRecord = ref<any>(null)
const logs = ref<any[]>([])
const logsMonthCount = ref(0)
const logsLoading = ref(false)
const logsError = ref('')
const openLogs = async (record: any) => {
    logsRecord.value = record
    logs.value = []
    logsMonthCount.value = record.emails_this_month || 0
    logsError.value = ''
    logsLoading.value = true
    try {
        const res = await fetch(`/domain-hosting/${record.id}/email-logs`, { headers: { Accept: 'application/json' }, credentials: 'same-origin' })
        if (!res.ok) throw new Error('request failed')
        const data = await res.json()
        logs.value = data.logs || []
        logsMonthCount.value = data.emails_this_month ?? logsMonthCount.value
    } catch {
        logsError.value = 'Could not load email logs. Please try again.'
    } finally {
        logsLoading.value = false
    }
}
const fmtDateTime = (v: string | null) => v ? new Date(v).toLocaleString('en-GB', { day: '2-digit', month: 'short', year: 'numeric', hour: '2-digit', minute: '2-digit' }) : '—'

onMounted(() => {
    expirePicker = flatpickr(expireDateRef.value!, { altInput: true, altInputClass: 'filter-date-field', altFormat: 'd-m-Y', dateFormat: 'Y-m-d', defaultDate: filters.expire_date || null, onChange: (_, dateString) => { filters.expire_date = dateString } })
})
onBeforeUnmount(() => expirePicker?.destroy())

const applyFilters = () => filters.get('/domain-hosting', { preserveState: true, replace: true })
const resetFilters = () => { filters.reset(); expirePicker?.clear(); router.get('/domain-hosting') }
const pdfColumns = [
    { key: 'website_url', label: 'Website URL' },
    { key: 'cpanel', label: 'Cpanel Usr | PW' },
    { key: 'admin', label: 'Admin Usr | PW' },
    { key: 'domain_panel', label: 'Domain Panel (Usr | PW & Email)' },
    { key: 'contact', label: 'Contact Person / Provider' },
    { key: 'registration', label: 'Registration', locked: true },
    { key: 'expire', label: 'Expire', locked: true },
]
const columnPickerOpen = ref(false)
const selectedColumns = ref<string[]>(['registration', 'expire'])
const optionalColumnCount = () => selectedColumns.value.filter(k => !['registration', 'expire'].includes(k)).length
const downloadPdf = () => {
    const params = new URLSearchParams()
    Object.entries(filters.data()).forEach(([key, value]) => { if (value) params.set(key, String(value)) })
    optionalColumnCount() && selectedColumns.value.filter(k => !['registration', 'expire'].includes(k)).forEach(k => params.append('columns[]', k))
    columnPickerOpen.value = false
    window.open(`/domain-hosting/pdf?${params.toString()}`, '_blank')
}
const confirmDelete = (record: any) => Swal.fire({ title: 'Delete this record?', text: `${record.website_url} will be permanently deleted.`, icon: 'warning', showCancelButton: true, confirmButtonColor: '#b91c1c', confirmButtonText: 'Yes, delete it!' }).then(({ isConfirmed }) => { if (isConfirmed) router.delete(`/domain-hosting/${record.id}`) })
const sendEmail = (record: any) => {
    const email = record.contact_email || record.domain_email
    if (!email) {
        Swal.fire({ icon: 'warning', title: 'No email address', text: 'This record has no contact or domain email set.' })
        return
    }
    Swal.fire({
        title: 'Send reminder email?',
        html: `A domain &amp; hosting reminder for <b>${record.website_url}</b> will be sent to:<br><b>${email}</b>`,
        icon: 'question',
        showCancelButton: true,
        confirmButtonColor: '#16a34a',
        confirmButtonText: 'Yes, send it',
    }).then(({ isConfirmed }) => {
        if (!isConfirmed) return
        router.post(`/domain-hosting/${record.id}/email`, {}, {
            preserveScroll: true,
            onSuccess: () => Swal.fire({ icon: 'success', title: 'Email sent', text: `Reminder sent to ${email}`, timer: 2200, showConfirmButton: false }),
            onError: (errors: any) => Swal.fire({ icon: 'error', title: 'Failed to send', text: errors.email || 'Could not send the email.' }),
        })
    })
}
const remainingDays = (date: string | null) => {
    if (!date) return '-'
    const days = Math.ceil((new Date(`${date}T00:00:00`).getTime() - new Date().setHours(0, 0, 0, 0)) / 86_400_000)
    return days < 0 ? `Expired (${Math.abs(days)}d)` : days === 0 ? 'Expires today' : `${days} days`
}
const expiryClass = (date: string | null) => !date ? 'text-gray-500' : new Date(`${date}T00:00:00`).getTime() < new Date().setHours(0, 0, 0, 0) ? 'text-red-700 font-semibold' : (new Date(`${date}T00:00:00`).getTime() - new Date().setHours(0, 0, 0, 0)) / 86_400_000 <= 30 ? 'text-amber-800 font-semibold' : 'text-gray-900'
const rowClass = (date: string | null) => {
    if (!date) return 'hover:bg-gray-50'
    const t = new Date(`${date}T00:00:00`).getTime()
    const today = new Date().setHours(0, 0, 0, 0)
    if (t < today) return 'bg-red-100 hover:bg-red-200'
    return (t - today) / 86_400_000 <= 30 ? 'bg-amber-100 hover:bg-amber-200' : 'hover:bg-gray-50'
}
const rowBg = (date: string | null) => {
    if (!date) return 'bg-white'
    const t = new Date(`${date}T00:00:00`).getTime()
    const today = new Date().setHours(0, 0, 0, 0)
    if (t < today) return 'bg-red-100'
    return (t - today) / 86_400_000 <= 30 ? 'bg-amber-100' : 'bg-white'
}
</script>

<template>
    <Head title="Domain & Hosting" />
    <AppLayout :breadcrumbs="breadcrumbs">
        <div class="flex h-full flex-1 flex-col gap-4 overflow-x-auto rounded-xl p-4">
            <div class="rounded-lg bg-gray-200 p-4 shadow">
                <form class="grid grid-cols-1 items-end gap-3 md:grid-cols-4" @submit.prevent="applyFilters">
                    <div><label class="mb-1 block text-xs font-semibold text-gray-700">Contact Phone</label><input v-model="filters.phone" placeholder="Search contact number" class="w-full rounded-md border border-indigo-200 bg-white px-3 py-2 text-sm text-gray-900" /></div>
                    <div><label class="mb-1 block text-xs font-semibold text-gray-700">Expire Date</label><input ref="expireDateRef" type="text" placeholder="Select expire date" class="filter-date-field" /></div>
                    <div><label class="mb-1 block text-xs font-semibold text-gray-700">Status</label><select v-model="filters.status" class="w-full rounded-md border border-indigo-200 bg-white px-3 py-2 text-sm text-gray-900"><option value="">All Statuses</option><option value="active">Active</option><option value="expired">Expired</option><option value="suspended">Suspended</option></select></div>
                    <div class="flex gap-2"><button class="rounded-lg bg-blue-900 px-4 py-2 text-sm font-medium text-white hover:bg-blue-700">Filter</button><button type="button" class="rounded-lg bg-red-700 px-4 py-2 text-sm font-medium text-white hover:bg-red-800" @click="resetFilters">Reset</button></div>
                </form>
            </div>
            <div class="flex justify-end gap-2">
                <div class="relative">
                    <button type="button" @click="columnPickerOpen = !columnPickerOpen" class="inline-flex items-center gap-1.5 rounded-lg bg-gray-600 px-4 py-2 text-sm font-semibold text-white shadow transition hover:bg-gray-700"><ListFilter class="h-4 w-4" />Columns<span v-if="optionalColumnCount()" class="rounded-full bg-white/25 px-1.5 text-xs">{{ optionalColumnCount() }}</span></button>
                    <div v-if="columnPickerOpen" class="fixed inset-0 z-10" @click="columnPickerOpen = false"></div>
                    <div v-if="columnPickerOpen" class="absolute right-0 z-20 mt-1 w-72 rounded-lg border border-gray-200 bg-white p-2 shadow-xl">
                        <p class="px-2 pb-1.5 pt-1 text-xs font-semibold text-gray-500">Select PDF columns</p>
                        <label v-for="col in pdfColumns" :key="col.key" class="flex cursor-pointer items-center gap-2 rounded px-2 py-1.5 text-sm hover:bg-gray-50">
                            <input type="checkbox" class="accent-green-600" v-model="selectedColumns" :value="col.key" :disabled="col.locked" />
                            <span :class="col.locked ? 'text-gray-400' : 'text-gray-800'">{{ col.label }}</span>
                            <span v-if="col.locked" class="ml-auto text-[10px] font-medium text-gray-400">always</span>
                        </label>
                        <p class="border-t border-gray-100 px-2 pb-1 pt-2 text-[11px] text-gray-400">Nothing selected = all columns will be downloaded.</p>
                    </div>
                </div>
                <button type="button" @click="downloadPdf" class="inline-flex items-center gap-1.5 rounded-lg bg-green-600 px-4 py-2 text-sm font-semibold text-white shadow hover:bg-green-700 transition"><FileDown class="h-4 w-4" />Download PDF</button>
                <Link href="/domain-hosting/create" class="inline-flex items-center gap-2 rounded-md bg-red-700 px-4 py-2 font-semibold text-white hover:bg-red-800"><Plus class="h-4 w-4" /> Add Domain & Hosting</Link></div>
            <div class="max-h-[calc(100vh-300px)] overflow-auto rounded-xl border border-gray-200 bg-white shadow-sm">
                <table class="domain-table min-w-[1600px] border-collapse text-left text-sm">
                    <thead class="bg-blue-900 text-gray-100 text-bold"><tr><th class="sticky left-0 top-0 z-30 w-12 border bg-blue-900 px-3 py-2">SL</th><th class="sticky left-12 top-0 z-30 w-56 max-w-[224px] border bg-blue-900 px-3 py-2">Website URL</th><th class="sticky top-0 z-10 border bg-blue-900 px-3 py-2">Cpanel Usr | PW</th><th class="sticky top-0 z-10 border bg-blue-900 px-3 py-2">Admin Usr | PW</th><th class="sticky top-0 z-10 border bg-blue-900 px-3 py-2">Domain Panel (Usr | PW & Email)</th><th class="sticky top-0 z-10 border bg-blue-900 px-3 py-2">Expire Date | Remain Day</th><th class="sticky top-0 z-10 border bg-blue-900 px-3 py-2">Contact Person</th><th class="sticky top-0 z-10 border bg-blue-900 px-3 py-2 text-center">Actions</th></tr></thead>
                    <tbody>
                        <tr v-if="!records.data.length"><td colspan="8" class="py-8 text-center font-medium text-red-600">No domain or hosting records found.</td></tr>
                        <tr v-for="(record, index) in records.data" :key="record.id" :class="rowClass(record.expire_date)">
                            <td class="sticky left-0 z-10 w-12 border bg-white px-3 py-3 text-gray-900" :class="rowBg(record.expire_date)">{{ (records.current_page - 1) * records.per_page + index + 1 }}</td>
                            <td class="sticky left-12 z-10 w-56 max-w-[224px] border bg-white px-3 py-3 font-medium text-gray-900" :class="rowBg(record.expire_date)" :title="record.website_url"><div class="truncate">{{ record.website_url }}</div><div v-if="record.service_type" class="group/st relative mt-1 inline-block"><span class="inline-block cursor-help rounded-full bg-indigo-100 px-2 py-0.5 text-[10px] font-semibold text-indigo-700">{{ serviceTypeLabel(record.service_type) }}</span><div class="pointer-events-none absolute left-full top-1/2 z-50 ml-2 -translate-y-1/2 whitespace-nowrap rounded-md bg-gray-900 px-2.5 py-1 text-[10px] font-medium text-white opacity-0 shadow-lg ring-1 ring-black/10 transition-opacity duration-150 group-hover/st:opacity-100">Client's Service Type: {{ serviceTypeLabel(record.service_type) }}</div></div><div v-if="record.service_type === 'other' && record.service_type_remarks" class="mt-1 max-w-[200px] truncate text-[11px] italic text-gray-600" :title="record.service_type_remarks">{{ record.service_type_remarks }}</div></td>
                            <td class="border px-3 py-3 text-gray-900"><template v-if="record.cpanel_username || record.cpanel_password"><button v-if="record.cpanel_username" type="button" class="cursor-pointer hover:text-blue-700 hover:underline" :class="copiedKey === `${record.id}_cp_u` ? 'font-semibold text-emerald-600' : ''" title="Copy username" @click="copyValue(record.cpanel_username, `${record.id}_cp_u`)">{{ record.cpanel_username }}</button><template v-if="record.cpanel_username && record.cpanel_password"> | </template><button v-if="record.cpanel_password" type="button" class="cursor-pointer hover:text-blue-700 hover:underline" :class="copiedKey === `${record.id}_cp_p` ? 'font-semibold text-emerald-600' : ''" title="Copy password" @click="copyValue(record.cpanel_password, `${record.id}_cp_p`)">{{ record.cpanel_password }}</button></template></td>
                            <td class="border px-3 py-3 text-gray-900"><template v-if="record.admin_username || record.admin_password"><button v-if="record.admin_username" type="button" class="cursor-pointer hover:text-blue-700 hover:underline" :class="copiedKey === `${record.id}_ad_u` ? 'font-semibold text-emerald-600' : ''" title="Copy username" @click="copyValue(record.admin_username, `${record.id}_ad_u`)">{{ record.admin_username }}</button><template v-if="record.admin_username && record.admin_password"> | </template><button v-if="record.admin_password" type="button" class="cursor-pointer hover:text-blue-700 hover:underline" :class="copiedKey === `${record.id}_ad_p` ? 'font-semibold text-emerald-600' : ''" title="Copy password" @click="copyValue(record.admin_password, `${record.id}_ad_p`)">{{ record.admin_password }}</button></template></td>
                            <td class="border px-3 py-3 text-gray-900"><template v-if="record.domain_panel || record.domain_username || record.domain_password || record.domain_email"><div v-if="record.domain_panel" class="flex items-center gap-1.5 font-medium"><Globe class="h-3.5 w-3.5 shrink-0 text-blue-700" />{{ record.domain_panel }}</div><div v-if="record.domain_username || record.domain_password" class="mt-0.5 flex items-center gap-1.5 text-xs"><KeyRound class="h-3.5 w-3.5 shrink-0 text-gray-400" /><button v-if="record.domain_username" type="button" class="cursor-pointer hover:text-blue-700 hover:underline" :class="copiedKey === `${record.id}_dm_u` ? 'font-semibold text-emerald-600' : ''" title="Copy username" @click="copyValue(record.domain_username, `${record.id}_dm_u`)">{{ record.domain_username }}</button><template v-if="record.domain_username && record.domain_password"> | </template><button v-if="record.domain_password" type="button" class="cursor-pointer hover:text-blue-700 hover:underline" :class="copiedKey === `${record.id}_dm_p` ? 'font-semibold text-emerald-600' : ''" title="Copy password" @click="copyValue(record.domain_password, `${record.id}_dm_p`)">{{ record.domain_password }}</button></div><div v-if="record.domain_email" class="mt-0.5 flex items-center gap-1.5 text-xs"><Mail class="h-3.5 w-3.5 shrink-0 text-gray-400" />{{ record.domain_email }}</div></template></td>
                            <td class="border px-3 py-3" :class="expiryClass(record.expire_date)"><div>{{ record.expire_date || '-' }}</div><div class="text-xs">{{ remainingDays(record.expire_date) }}</div></td>
                            <td class="border px-3 py-3 text-gray-900"><div v-if="record.client_name" class="font-medium">{{ record.client_name }}</div><div class="text-xs">{{ record.contact_no || '-' }}</div></td>
                            <td class="border px-3 py-3">
                                <div class="flex justify-center gap-2">
                                    <button class="rounded-md border border-gray-200 px-3 py-1.5 text-gray-600 hover:bg-gray-50" title="View details" @click="openDetail(record)"><Eye class="h-4 w-4" /></button>
                                    <!-- <button v-if="record.email_logs_count > 0" class="relative rounded-md border border-sky-200 px-3 py-1.5 text-sky-600 hover:bg-sky-50" :title="`Email logs — ${record.emails_this_month} sent this month`" @click="openLogs(record)"><Info class="h-4 w-4" /><span v-if="record.emails_this_month > 0" class="absolute -right-1.5 -top-1.5 flex h-4 min-w-[16px] items-center justify-center rounded-full bg-sky-600 px-1 text-[10px] font-bold leading-none text-white">{{ record.emails_this_month }}</span></button> -->
                                    <!-- <button class="rounded-md border border-green-200 px-3 py-1.5 text-green-600 hover:bg-green-50" title="Send reminder email" @click="sendEmail(record)"><Mail class="h-4 w-4" /></button> -->
                                    <Link :href="`/domain-hosting/${record.id}/edit`" class="rounded-md border border-blue-200 px-3 py-1.5 text-blue-600 hover:bg-blue-50"><Edit class="h-4 w-4" /></Link>
                                    <button class="rounded-md border border-red-200 px-3 py-1.5 text-red-600 hover:bg-red-50" @click="confirmDelete(record)"><Trash2 class="h-4 w-4" /></button>
                                </div>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
            <div v-if="records.total > records.per_page" class="flex justify-center gap-1"><template v-for="link in records.links" :key="link.label"><Link v-if="link.url" :href="link.url" class="rounded border px-3 py-1" :class="link.active ? 'bg-green-600 text-white' : 'text-gray-700 hover:bg-gray-100'"><span v-html="link.label" /></Link><span v-else class="px-3 py-1 text-gray-400" v-html="link.label" /></template></div>
        </div>

        <!-- Details Modal -->
        <Transition name="modal">
        <div v-if="detailRecord" class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/60 p-4 backdrop-blur-sm" @click.self="detailRecord = null">
            <div class="modal-card flex max-h-[90vh] w-full max-w-3xl flex-col overflow-hidden rounded-2xl bg-white shadow-2xl ring-1 ring-black/5">

                <!-- Header -->
                <div class="relative bg-gradient-to-br from-blue-900 via-blue-800 to-indigo-700 px-6 py-6 text-white">
                    <button class="absolute right-4 top-4 rounded-full p-1.5 text-blue-100 transition hover:bg-white/15 hover:text-white" @click="detailRecord = null"><X class="h-5 w-5" /></button>
                    <div class="flex items-start gap-4">
                        <div class="flex h-12 w-12 shrink-0 items-center justify-center rounded-xl bg-white/15 ring-1 ring-white/25"><Globe class="h-6 w-6" /></div>
                        <div class="min-w-0 pr-8">
                            <p class="text-[11px] font-medium uppercase tracking-widest text-blue-200">Domain &amp; Hosting</p>
                            <h2 class="truncate text-xl font-semibold">{{ detailRecord.website_url }}</h2>
                            <div v-if="detailRecord.client_name" class="mt-1 flex items-center gap-1.5 text-sm text-blue-100"><User class="h-4 w-4 shrink-0" />{{ detailRecord.client_name }}</div>
                            <div class="mt-3 flex flex-wrap items-center gap-2">
                                <span v-if="serviceTypeLabel(detailRecord.service_type)" class="inline-flex items-center gap-1.5 rounded-full bg-indigo-500 px-3 py-1 text-xs font-semibold text-white ring-1 ring-white/20"><Globe class="h-3 w-3" />{{ serviceTypeLabel(detailRecord.service_type) }}</span>
                                <span class="inline-flex items-center gap-1.5 rounded-full bg-white/15 px-3 py-1 text-xs font-medium capitalize ring-1 ring-white/20"><span class="h-1.5 w-1.5 rounded-full bg-emerald-300" />{{ detailRecord.status || 'unknown' }}</span>
                                <span class="inline-flex items-center rounded-full px-3 py-1 text-xs font-semibold ring-1" :class="expiryChip(detailRecord.expire_date).cls">{{ expiryChip(detailRecord.expire_date).text }}</span>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Body -->
                <div class="flex-1 space-y-6 overflow-y-auto bg-slate-50 px-6 py-6">

                    <!-- Service overview -->
                    <section>
                        <h3 class="mb-3 text-[11px] font-bold uppercase tracking-widest text-slate-400">Service Overview</h3>
                        <div class="grid grid-cols-2 gap-3 sm:grid-cols-3">
                            <div v-for="f in serviceFields" :key="f.label" class="rounded-xl border border-slate-200 bg-white p-3 shadow-sm">
                                <p class="text-[11px] font-medium uppercase tracking-wide text-slate-400">{{ f.label }}</p>
                                <p class="mt-0.5 truncate text-sm font-semibold text-slate-800" :title="f.value || ''">{{ f.value || '—' }}</p>
                            </div>
                        </div>
                    </section>

                    <!-- Credentials -->
                    <section class="space-y-4">
                        <h3 class="flex items-center gap-1.5 text-[11px] font-bold uppercase tracking-widest text-slate-400"><KeyRound class="h-3.5 w-3.5" /> Credentials</h3>
                        <div v-for="group in credentialGroups" :key="group.title" class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm">
                            <div class="flex items-center gap-2 border-b border-slate-100 bg-slate-50/70 px-4 py-2.5">
                                <component :is="group.icon" class="h-4 w-4 text-blue-700" />
                                <span class="text-sm font-semibold text-slate-700">{{ group.title }}</span>
                            </div>
                            <div class="divide-y divide-slate-100">
                                <div v-for="item in group.items" :key="item.key" class="flex items-center gap-3 px-4 py-2.5">
                                    <span class="w-24 shrink-0 text-xs font-medium text-slate-500">{{ item.label }}</span>
                                    <span class="flex-1 truncate text-sm text-slate-800" :class="item.secret ? 'font-mono' : ''">
                                        <template v-if="item.value">{{ item.secret && !revealed[item.key] ? '••••••••' : item.value }}</template>
                                        <span v-else class="text-slate-400">—</span>
                                    </span>
                                    <button v-if="item.secret && item.value" class="rounded-md p-1.5 text-slate-400 transition hover:bg-slate-100 hover:text-slate-600" :title="revealed[item.key] ? 'Hide' : 'Show'" @click="revealed[item.key] = !revealed[item.key]">
                                        <EyeOff v-if="revealed[item.key]" class="h-4 w-4" /><Eye v-else class="h-4 w-4" />
                                    </button>
                                    <button v-if="item.value" class="rounded-md p-1.5 transition hover:bg-slate-100" :class="copiedKey === item.key ? 'text-emerald-600' : 'text-slate-400 hover:text-slate-600'" title="Copy" @click="copyValue(item.value, item.key)">
                                        <Check v-if="copiedKey === item.key" class="h-4 w-4" /><Copy v-else class="h-4 w-4" />
                                    </button>
                                </div>
                            </div>
                        </div>
                    </section>

                    <!-- Contact -->
                    <section>
                        <h3 class="mb-3 text-[11px] font-bold uppercase tracking-widest text-slate-400">Contact</h3>
                        <div class="space-y-2.5 rounded-xl border border-slate-200 bg-white p-4 shadow-sm">
                            <div v-if="detailRecord.client_name" class="flex items-center gap-3 text-sm"><User class="h-4 w-4 shrink-0 text-slate-400" /><span class="font-medium text-slate-800">{{ detailRecord.client_name }}</span></div>
                            <div class="flex items-center gap-3 text-sm"><Phone class="h-4 w-4 shrink-0 text-slate-400" /><span class="text-slate-800">{{ detailRecord.contact_no || '—' }}</span></div>
                            <div class="flex items-center gap-3 text-sm"><Mail class="h-4 w-4 shrink-0 text-slate-400" /><span class="text-slate-800">{{ detailRecord.contact_email || '—' }}</span></div>
                            <div class="flex items-start gap-3 text-sm"><MapPin class="h-4 w-4 shrink-0 text-slate-400" /><span class="text-slate-800">{{ detailRecord.address || '—' }}</span></div>
                        </div>
                    </section>

                    <!-- Notes -->
                    <section v-if="detailRecord.notes">
                        <h3 class="mb-3 text-[11px] font-bold uppercase tracking-widest text-slate-400">Notes</h3>
                        <div class="rounded-xl border border-slate-200 bg-white p-4 text-sm leading-relaxed whitespace-pre-line text-slate-700 shadow-sm">{{ detailRecord.notes }}</div>
                    </section>
                </div>

                <!-- Footer -->
                <div class="flex justify-end gap-2 border-t border-slate-200 bg-white px-6 py-4">
                    <button class="rounded-lg px-4 py-2 text-sm font-medium text-slate-600 transition hover:bg-slate-100" @click="detailRecord = null">Close</button>
                    <Link :href="`/domain-hosting/${detailRecord.id}/edit`" class="inline-flex items-center gap-1.5 rounded-lg bg-blue-900 px-4 py-2 text-sm font-semibold text-white shadow-sm transition hover:bg-blue-800"><Edit class="h-4 w-4" /> Edit</Link>
                </div>
            </div>
        </div>
        </Transition>

        <!-- Email Logs Modal -->
        <Transition name="modal">
        <div v-if="logsRecord" class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/60 p-4 backdrop-blur-sm" @click.self="logsRecord = null">
            <div class="modal-card flex max-h-[85vh] w-full max-w-lg flex-col overflow-hidden rounded-2xl bg-white shadow-2xl ring-1 ring-black/5">
                <!-- Header -->
                <div class="relative flex items-center gap-3 bg-gradient-to-br from-sky-700 to-blue-800 px-6 py-5 text-white">
                    <div class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-white/15 ring-1 ring-white/25"><History class="h-5 w-5" /></div>
                    <div class="min-w-0 pr-8">
                        <p class="text-[11px] font-medium uppercase tracking-widest text-sky-200">Email History</p>
                        <h2 class="truncate text-lg font-semibold">{{ logsRecord.website_url }}</h2>
                        <span class="mt-1.5 inline-flex items-center gap-1 rounded-full bg-white/15 px-2.5 py-0.5 text-xs font-medium ring-1 ring-white/20">{{ logsMonthCount }} sent this month</span>
                    </div>
                    <button class="absolute right-4 top-4 rounded-full p-1.5 text-sky-100 transition hover:bg-white/15 hover:text-white" @click="logsRecord = null"><X class="h-5 w-5" /></button>
                </div>

                <!-- Body -->
                <div class="flex-1 overflow-y-auto bg-slate-50 px-5 py-5">
                    <div v-if="logsLoading" class="flex items-center justify-center gap-2 py-12 text-slate-400"><Loader2 class="h-5 w-5 animate-spin" /> Loading…</div>
                    <div v-else-if="logsError" class="rounded-xl border border-rose-200 bg-rose-50 px-4 py-6 text-center text-sm text-rose-600">{{ logsError }}</div>
                    <div v-else-if="!logs.length" class="px-4 py-12 text-center text-sm text-slate-400">No emails have been sent for this record yet.</div>
                    <ol v-else class="relative space-y-3 border-l border-slate-200 pl-5">
                        <li v-for="log in logs" :key="log.id" class="relative">
                            <span class="absolute -left-[26px] top-1 flex h-4 w-4 items-center justify-center rounded-full ring-4 ring-slate-50" :class="log.status === 'sent' ? 'bg-emerald-500' : 'bg-rose-500'"></span>
                            <div class="rounded-xl border border-slate-200 bg-white p-3 shadow-sm">
                                <div class="flex items-center justify-between gap-2">
                                    <span class="inline-flex items-center gap-1.5 text-xs font-semibold" :class="log.status === 'sent' ? 'text-emerald-600' : 'text-rose-600'">
                                        <CheckCircle2 v-if="log.status === 'sent'" class="h-4 w-4" /><XCircle v-else class="h-4 w-4" />
                                        {{ log.status === 'sent' ? 'Sent' : 'Failed' }}
                                    </span>
                                    <span class="text-xs font-medium text-slate-500">{{ fmtDateTime(log.sent_at) }}</span>
                                </div>
                                <p class="mt-1.5 truncate text-sm text-slate-800" :title="log.recipient">{{ log.recipient }}</p>
                                <p v-if="log.subject" class="truncate text-xs text-slate-400" :title="log.subject">{{ log.subject }}</p>
                                <p v-if="log.error" class="mt-1 text-xs text-rose-500">{{ log.error }}</p>
                            </div>
                        </li>
                    </ol>
                </div>

                <!-- Footer -->
                <div class="flex items-center justify-between border-t border-slate-200 bg-white px-6 py-3">
                    <span class="text-xs text-slate-400">{{ logs.length }} {{ logs.length === 1 ? 'entry' : 'entries' }}</span>
                    <button class="rounded-lg px-4 py-2 text-sm font-medium text-slate-600 transition hover:bg-slate-100" @click="logsRecord = null">Close</button>
                </div>
            </div>
        </div>
        </Transition>
    </AppLayout>
</template>

<style>.domain-table thead th { box-shadow: inset 0 0 0 0.5px #e5e7eb; }
.filter-date-field { width: 100%; border: 1px solid #c7d2fe; border-radius: .375rem; background: #fff; padding: .5rem .75rem; color: #111827; font-size: .875rem; }.filter-date-field:focus { border-color: #6366f1; outline: 2px solid transparent; box-shadow: 0 0 0 1px #6366f1; }
.modal-enter-active, .modal-leave-active { transition: opacity .2s ease; }
.modal-enter-from, .modal-leave-to { opacity: 0; }
.modal-card { animation: modalIn .22s cubic-bezier(.16,.84,.44,1); }
@keyframes modalIn { from { opacity: 0; transform: translateY(12px) scale(.97); } to { opacity: 1; transform: none; } }
@media (prefers-reduced-motion: reduce) { .modal-card { animation: none; } }</style>
