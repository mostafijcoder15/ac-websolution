<script setup lang="ts">
import { useForm } from '@inertiajs/vue3'
import { watch, onMounted, ref, nextTick } from 'vue'
import flatpickr from 'flatpickr'

const emit = defineEmits(['success', 'close'])


const props = defineProps({
    loan: {
        type: Object,
        default: null
    },
    banks: {
        type: Array,
        default: () => []
    },
    microfinance: {
        type: Array,
        default: () => []
    },
    investors: {
        type: Array,
        default: () => []
    },
    working_capital_investors: {
        type: Array,
        default: () => []
    },
    isEdit: {
        type: Boolean,
        default: false
    }
})

const form = useForm({
    loan_category: 'institutional',
    loan_sub_type: '',
    bank_id: '',
    nbfi_id: '',
    investor_id: '',
    loan_amount: '',
    interest_rate: 0,
    start_date: '',
    end_date: '',
    status: 1,
})

// While hydrating the form from an existing loan, the category/sub-type
// watchers below must not clear the values they are about to set.
const isHydrating = ref(false)

watch(
    () => props.loan,
    (loan) => {
        if (loan) {
            isHydrating.value = true
            form.loan_category = loan.loan_category ?? 'institutional'
            form.loan_sub_type = loan.loan_sub_type ?? ''
            form.bank_id       = loan.bank_id ?? ''
            form.nbfi_id       = loan.nbfi_id ?? ''
            form.investor_id   = loan.investor_id ?? ''
            form.loan_amount   = loan.loan_amount
            form.interest_rate = loan.interest_rate
            form.start_date    = loan.start_date
            form.end_date      = loan.end_date
            form.status        = loan.status
            nextTick(() => { isHydrating.value = false })
        } else {
            form.reset()
        }
    },
    { immediate: true }
)

/* Watch Category */
watch(() => form.loan_category, () => {
  if (isHydrating.value) return
  form.loan_sub_type = '';
  form.bank_id = '';
  form.nbfi_id = '';
  //form.investor_id = '';
  form.interest_rate = '';
});

/* Watch Sub Type */
watch(() => form.loan_sub_type, () => {
  if (isHydrating.value) return
  form.bank_id = '';
  form.nbfi_id = '';
  //form.investor_id = '';
  form.interest_rate = '';
});



function submit() {
    if (form.loan_category === 'interest_free') {
        form.interest_rate = 0
    }
    if (props.isEdit) {
        form.put(`/loan/update/${props.loan.id}`, {
            onSuccess: () => {
                emit('success')
                form.reset()
            }
        })
    } else {
        form.post('/loan/store', {
            onSuccess: () => {
                emit('success')
                form.reset()
            }
        })
    }
}

const startDateRef = ref(null)
const endDateRef = ref(null)

onMounted(() => {
    // Start Date
    flatpickr(startDateRef.value, {
        dateFormat: 'Y-m-d',
        onChange: function (selectedDates) {
            if (selectedDates.length) {
                // End date cannot be before start date
                endPicker.set('minDate', selectedDates[0])
            }
        }
    })

    // End Date
    const endPicker = flatpickr(endDateRef.value, {
        dateFormat: 'Y-m-d',
    })
})

function closeModal() {
    emit('close')
}


</script>

<template>
<form @submit.prevent="submit" class="space-y-4">
    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
        <!-- Loan Type -->
        <div>
            <label class="font-medium text-indigo-900">Category <span class="text-red-500">*</span></label>
            <select v-model="form.loan_category" class="w-full rounded-lg border border-indigo-200 px-3 py-2 text-gray-900 focus:border-indigo-500 focus:ring-indigo-500" required>
                <option value="institutional">Institutional Loan</option>
                <option value="personal">Personal Loan </option>
                <option value="working_capital">Working Capital</option>
                <option value="interest_free">Non Profit Loan</option>
            </select>
        </div>
        <!-- Bank -->
        <div v-if="form.loan_category === 'institutional'">
            <label class="font-medium text-indigo-900">Loan Sub Type <span class="text-red-500">*</span></label>
            <select v-model="form.loan_sub_type" class="w-full rounded-lg border border-indigo-200 px-3 py-2 text-gray-900 focus:border-indigo-500 focus:ring-indigo-500" required>
                <option value="" selected disabled>Select One</option>
                <option value="bank">Bank Loan</option>
                <option value="nbfi">Microfinance Loan </option>
            </select>
        </div>

         <!-- Investor -->
        <div v-if="['personal','interest_free'].includes(form.loan_category)">
            <label class="font-medium text-indigo-900">Investor <span class="text-red-500">*</span></label>
            <select v-model="form.investor_id" class="w-full rounded-lg border border-indigo-200 px-3 py-2 text-gray-900 focus:border-indigo-500 focus:ring-indigo-500" required>
                <option value="" selected disabled>Select Investor</option>
                <option v-for="inv in investors" :key="inv.id" :value="inv.id">
                    {{ inv.name }}
                </option>
            </select>
        </div>
        <div v-if="form.loan_category === 'working_capital'">
            <label class="font-medium text-indigo-900">Investor (Working Capital) <span class="text-red-500">*</span></label>
            <select v-model="form.investor_id" class="w-full rounded-lg border border-indigo-200 px-3 py-2 text-gray-900 focus:border-indigo-500 focus:ring-indigo-500" required>
                <option value="" selected disabled>Select Investor</option>
                <option v-for="inv in working_capital_investors" :key="inv.id" :value="inv.id">
                    {{ inv.name }}
                </option>
            </select>
        </div>
    </div>

    <div v-if="form.loan_category === 'institutional' && form.loan_sub_type === 'bank'">
        <label class="font-medium text-indigo-900">Bank <span class="text-red-500">*</span></label>
        <select v-model="form.bank_id" class="w-full rounded-lg border border-indigo-200 px-3 py-2 text-gray-900 focus:border-indigo-500 focus:ring-indigo-500" required>
            <option value="" selected disabled>Select Institution</option>
            <option v-for="bank in banks" :key="bank.id" :value="bank.id">
                {{ bank.bank_name }}
            </option>
        </select>
    </div>

    <div v-if="form.loan_category === 'institutional' && form.loan_sub_type === 'nbfi'">
        <label class="font-medium text-indigo-900">Microfinance Institute<span class="text-red-500">*</span></label>
        <select v-model="form.nbfi_id" class="w-full rounded-lg border border-indigo-200 px-3 py-2 text-gray-900 focus:border-indigo-500 focus:ring-indigo-500" required>
            <option value="" selected disabled>Select Institution</option>
            <option v-for="mf in microfinance" :key="mf.id" :value="mf.id">
                {{ mf.name }}
            </option>
        </select>
    </div>
    <!-- Amount -->
    <div>
        <label class="font-medium text-indigo-900">Amount <span class="text-red-500">*</span></label>
        <input v-model="form.loan_amount" type="number" min="0" class="w-full rounded-lg border border-indigo-200 px-3 py-2 text-gray-900 placeholder-gray-400" required/>
    </div>

    <!-- Interest -->
    <div v-if="['bank','nbfi'].includes(form.loan_sub_type)">
        <label class="font-medium text-indigo-900">Interest Rate (%)</label>
        <input v-model="form.interest_rate" type="number" min="0" class="w-full rounded-lg border border-indigo-200 px-3 py-2 text-gray-900 placeholder-gray-400"/>
    </div>

    <div v-if="form.loan_category === 'working_capital'">
        <label class="font-medium text-indigo-900">Share Percentage (%)</label>
        <input v-model="form.interest_rate" type="number" min="0" class="w-full rounded-lg border border-indigo-200 px-3 py-2 text-gray-900 placeholder-gray-400"/>
    </div>

    <!-- Dates -->
    <div class="grid grid-cols-2 gap-4">
        <div>
            <label class="font-medium text-indigo-900">Start Date <span class="text-red-500">*</span></label>
            <input
                ref="startDateRef"
                v-model="form.start_date"
                type="text"
                placeholder="Select start date"
                required
                class="w-full rounded-lg border border-indigo-200 px-3 py-2 text-gray-900 placeholder-gray-400"
            />
        </div>
        <div>
            <label class="font-medium text-indigo-900">End Date</label>
            <input
                ref="endDateRef"
                v-model="form.end_date"
                type="text"
                placeholder="Select end date"
                required
                class="w-full rounded-lg border border-indigo-200 px-3 py-2 text-gray-900 placeholder-gray-400"
            />
        </div>
    </div>

    <!-- Status -->
    <div>
        <label class="font-medium text-indigo-900">Status</label>
        <select v-model="form.status" class="w-full rounded-lg border border-indigo-200 px-3 py-2 text-gray-900 placeholder-gray-400">
            <option :value="1">Active</option>
            <option :value="0">Inactive</option>
        </select>
    </div>

    <!-- Buttons -->
    <div class="flex justify-end gap-2">
        <button
        type="submit"
        class="rounded-lg bg-blue-900 px-4 py-2 text-white"
        :disabled="form.processing"
      >
       {{ isEdit ? 'Update' : 'Save' }}
      </button>
      <button
        type="button"
        @click="closeModal"
        class="rounded-lg border border-gray-300 px-4 py-2 text-gray-700 hover:bg-gray-100"
      >
        Cancel
      </button>
    </div>

</form>
</template>
