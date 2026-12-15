<script setup lang="ts">
import { useForm } from '@inertiajs/vue3'
import { LoaderCircle } from 'lucide-vue-next'
import flatpickr from 'flatpickr'
import { onBeforeUnmount, onMounted, ref } from 'vue'

const props = defineProps<{ record?: Record<string, any> | null; isEdit?: boolean }>()
const date = (value: unknown) => value ? String(value).slice(0, 10) : ''
const form = useForm({
    website_url: props.record?.website_url || '',
    client_name: props.record?.client_name || '',
    cpanel_username: props.record?.cpanel_username || '',
    cpanel_password: '',
    admin_username: props.record?.admin_username || '',
    admin_password: '',
    domain_panel: props.record?.domain_panel || '',
    domain_username: props.record?.domain_username || '',
    domain_password: '',
    domain_email: props.record?.domain_email || '',
    service_type: props.record?.service_type || '',
    service_type_remarks: props.record?.service_type_remarks || '',
    domain_registration_date: date(props.record?.domain_registration_date),
    domain_expire_date: date(props.record?.domain_expire_date),
    hosting_registration_date: date(props.record?.hosting_registration_date),
    hosting_expire_date: date(props.record?.hosting_expire_date),
    provider_name: props.record?.provider_name || '',
    contact_no: props.record?.contact_no || '',
    contact_email: props.record?.contact_email || '',
    hosting_plan: props.record?.hosting_plan || '',
    server_ip: props.record?.server_ip || '',
    address: props.record?.address || '',
    status: props.record?.status || 'active',
    notes: props.record?.notes || '',
})
const emit = defineEmits<{ success: [] }>()

const domainRegRef = ref<HTMLInputElement | null>(null)
const domainExpRef = ref<HTMLInputElement | null>(null)
const hostingRegRef = ref<HTMLInputElement | null>(null)
const hostingExpRef = ref<HTMLInputElement | null>(null)
let domainRegPicker: flatpickr.Instance | null = null
let domainExpPicker: flatpickr.Instance | null = null
let hostingRegPicker: flatpickr.Instance | null = null
let hostingExpPicker: flatpickr.Instance | null = null

const pickerBase = { altInput: true, altInputClass: 'domain-date-field', altFormat: 'd-m-Y', dateFormat: 'Y-m-d' }

onMounted(() => {
    domainRegPicker = flatpickr(domainRegRef.value!, {
        ...pickerBase,
        defaultDate: form.domain_registration_date || null,
        onChange: (_, dateString) => { form.domain_registration_date = dateString; domainExpPicker?.set('minDate', dateString || null) },
    })
    domainExpPicker = flatpickr(domainExpRef.value!, {
        ...pickerBase,
        defaultDate: form.domain_expire_date || null,
        minDate: form.domain_registration_date || null,
        onChange: (_, dateString) => { form.domain_expire_date = dateString },
    })
    hostingRegPicker = flatpickr(hostingRegRef.value!, {
        ...pickerBase,
        defaultDate: form.hosting_registration_date || null,
        onChange: (_, dateString) => { form.hosting_registration_date = dateString; hostingExpPicker?.set('minDate', dateString || null) },
    })
    hostingExpPicker = flatpickr(hostingExpRef.value!, {
        ...pickerBase,
        defaultDate: form.hosting_expire_date || null,
        minDate: form.hosting_registration_date || null,
        onChange: (_, dateString) => { form.hosting_expire_date = dateString },
    })
})
onBeforeUnmount(() => {
    domainRegPicker?.destroy(); domainExpPicker?.destroy()
    hostingRegPicker?.destroy(); hostingExpPicker?.destroy()
})

const syncHostingExpiry = () => {
    if (!form.domain_expire_date) return
    form.hosting_expire_date = form.domain_expire_date
    hostingExpPicker?.setDate(form.domain_expire_date, false)
    form.clearErrors('hosting_expire_date')
}

function submit() {
    form.clearErrors()
    if (!form.website_url.trim()) form.setError('website_url', 'Website URL is required.')
    if (form.domain_registration_date && form.domain_expire_date && form.domain_expire_date < form.domain_registration_date) {
        form.setError('domain_expire_date', 'Domain expire date must be on or after its registration date.')
    }
    if (form.hosting_registration_date && form.hosting_expire_date && form.hosting_expire_date < form.hosting_registration_date) {
        form.setError('hosting_expire_date', 'Hosting expire date must be on or after its registration date.')
    }
    if (Object.keys(form.errors).length) return
    if (props.isEdit) form.put(`/domain-hosting/${props.record?.id}`, { onSuccess: () => emit('success') })
    else form.post('/domain-hosting', { onSuccess: () => emit('success') })
}
</script>

<template>
    <form class="space-y-6" @submit.prevent="submit">
        <div class="grid grid-cols-1 gap-5 md:grid-cols-3">
            <div class="grid gap-2 md:col-span-2"><label>Website URL <span class="text-red-500">*</span></label><input v-model="form.website_url" class="field" /><p v-if="form.errors.website_url" class="text-sm text-red-600">{{ form.errors.website_url }}</p></div>
            <div class="grid gap-2"><label>Status</label><select v-model="form.status" class="field"><option value="active">Active</option><option value="expired">Expired</option><option value="suspended">Suspended</option></select></div>

            <div class="grid gap-4 rounded-xl border border-indigo-100 bg-indigo-50/50 p-4 md:col-span-3 md:grid-cols-2">
                <div class="grid content-start gap-3">
                    <p class="text-xs font-semibold uppercase tracking-wide text-indigo-900">Domain dates</p>
                    <div class="grid gap-2"><label>Domain Registration Date</label><input ref="domainRegRef" type="text" placeholder="Select registration date" class="field" /></div>
                    <div class="grid gap-2"><label>Domain Expire Date</label><input ref="domainExpRef" type="text" placeholder="Select expire date" class="field" /><p v-if="form.errors.domain_expire_date" class="text-sm text-red-600">{{ form.errors.domain_expire_date }}</p></div>
                </div>
                <div class="grid content-start gap-3">
                    <div class="flex items-center justify-between gap-2">
                        <p class="text-xs font-semibold uppercase tracking-wide text-indigo-900">Hosting dates</p>
                        <button type="button" :disabled="!form.domain_expire_date" title="Copy the domain expire date onto the hosting expire date" class="rounded-md border border-indigo-300 bg-white px-2 py-1 text-[11px] font-medium text-indigo-800 hover:bg-indigo-100 disabled:cursor-not-allowed disabled:opacity-40" @click="syncHostingExpiry">Match domain date</button>
                    </div>
                    <div class="grid gap-2"><label>Hosting Registration Date</label><input ref="hostingRegRef" type="text" placeholder="Select registration date" class="field" /></div>
                    <div class="grid gap-2"><label>Hosting Expire Date</label><input ref="hostingExpRef" type="text" placeholder="Select expire date" class="field" /><p v-if="form.errors.hosting_expire_date" class="text-sm text-red-600">{{ form.errors.hosting_expire_date }}</p></div>
                </div>
                <p class="text-[11px] leading-relaxed text-indigo-900/70 md:col-span-2">A client can buy the domain first and add hosting months later — fill only the dates that apply. Leave a side empty when that service is not taken.</p>
            </div>

            <div class="grid gap-2"><label>Hosting Plan</label><input v-model="form.hosting_plan" class="field" /></div>
            <div class="grid gap-2"><label>Provider Name</label><input v-model="form.provider_name" class="field" /></div><div class="grid gap-2"><label>Contact Person</label><input v-model="form.client_name" placeholder="Enter contact person name" class="field" /><p v-if="form.errors.client_name" class="text-sm text-red-600">{{ form.errors.client_name }}</p></div><div class="grid gap-2"><label>Contact Phone</label><input v-model="form.contact_no" class="field" /></div><div class="grid gap-2"><label>Contact Email</label><input v-model="form.contact_email" type="email" class="field" /></div>
            <div class="grid gap-2"><label>Server IP</label><input v-model="form.server_ip" class="field" /></div><div class="grid gap-2"><label>Domain Panel</label><input v-model="form.domain_panel" class="field" /></div><div class="grid gap-2"><label>Domain Email</label><input v-model="form.domain_email" type="email" class="field" /></div><div class="grid gap-2"><label>Client's Service Type <span class="text-red-500">*</span></label><select v-model="form.service_type" class="field"><option value="" disabled>Select service type</option><option value="domain">Domain</option><option value="hosting">Hosting</option><option value="both">Both</option><option value="other">Other</option></select><p v-if="form.errors.service_type" class="text-sm text-red-600">{{ form.errors.service_type }}</p></div><div v-if="form.service_type === 'other'" class="grid gap-2"><label>Service Type Remarks (Other) <span class="text-red-500">*</span></label><input v-model="form.service_type_remarks" placeholder="Enter remarks for Other service type" class="field" /><p v-if="form.errors.service_type_remarks" class="text-sm text-red-600">{{ form.errors.service_type_remarks }}</p></div>
        </div>
        <div><h3 class="mb-4 border-b pb-2 font-semibold text-indigo-900">Credentials <span class="text-sm font-normal text-gray-500">(leave password blank to keep it unchanged)</span></h3><div class="grid grid-cols-1 gap-5 md:grid-cols-3"><div class="grid gap-2"><label>cPanel Username</label><input v-model="form.cpanel_username" class="field" /></div><div class="grid gap-2"><label>cPanel Password</label><input v-model="form.cpanel_password" type="password" class="field" /></div><div></div><div class="grid gap-2"><label>Admin Username</label><input v-model="form.admin_username" class="field" /></div><div class="grid gap-2"><label>Admin Password</label><input v-model="form.admin_password" type="password" class="field" /></div><div></div><div class="grid gap-2"><label>Domain Username</label><input v-model="form.domain_username" class="field" /></div><div class="grid gap-2"><label>Domain Password</label><input v-model="form.domain_password" type="password" class="field" /></div></div></div>
        <div class="grid gap-2"><label>Address</label><textarea v-model="form.address" rows="2" class="field"></textarea></div><div class="grid gap-2"><label>Notes</label><textarea v-model="form.notes" rows="3" class="field"></textarea></div>
        <button type="submit" :disabled="form.processing" class="inline-flex items-center rounded-lg bg-blue-900 px-6 py-2 font-semibold text-white hover:bg-blue-700"><LoaderCircle v-if="form.processing" class="mr-2 h-4 w-4 animate-spin" />{{ isEdit ? 'Update' : 'Save' }}</button>
    </form>
</template>

<style>.field, .domain-date-field { width: 100%; border: 1px solid #c7d2fe; border-radius: .375rem; padding: .5rem .75rem; color: #111827; background: #fff; }.field:focus, .domain-date-field:focus { border-color: #6366f1; outline: 2px solid transparent; box-shadow: 0 0 0 1px #6366f1; } label { color: #312e81; font-weight: 500; }</style>
