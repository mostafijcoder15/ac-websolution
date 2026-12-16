<script setup lang="ts">
import { useForm } from '@inertiajs/vue3'
import { watch } from 'vue'

const emit = defineEmits(['success', 'close'])

const props = defineProps({
    bank: {
        type: Object,
        default: null
    },
    isEdit: {
        type: Boolean,
        default: false
    },
})

const form = useForm({
    bank_name: '',
    short_name: '',
    bank_code: '',
    currency_type: 'BDT',
    status: 1,
})

watch(
    () => props.bank,
    (bank) => {
        if (bank) {
            form.bank_name = bank.bank_name
            form.short_name = bank.short_name
            form.bank_code = bank.bank_code
            form.currency_type = bank.currency_type || 'BDT'
            form.status = bank.status
        } else {
            form.reset()
        }
    },
    { immediate: true }
)

function submit() {
    if (props.isEdit) {
        form.put(`/bank/update/${props.bank.id}`, {
            preserveScroll: true,
            onSuccess: () => {
                emit('success')   // parent reload করবে
                emit('close')     // modal hide করবে
                form.reset()
            }
        })
    } else {
        form.post('/bank/store', {
            preserveScroll: true,
            onSuccess: () => {
                emit('success')   // parent reload করবে
                emit('close')     // modal hide করবে
                form.reset()
            }
        })
    }
}

function closeModal() {
  emit('close') // parent modal বন্ধ করবে
}
</script>

<template>
  <form @submit.prevent="submit" class="space-y-4">

    <div>
      <label class="text-indigo-900 font-medium">Bank Name <span class="text-red-500">*</span></label>
      <input
        v-model="form.bank_name"
        type="text"
        placeholder="Enter bank name"
        required
        class="w-full rounded-lg border border-indigo-200 px-3 py-2 text-gray-900 placeholder-gray-400"
      />
    </div>

    <div>
      <label class="text-indigo-900 font-medium">Bank Short Name</label>
      <input
        v-model="form.short_name"
        type="text"
        placeholder="e.g. DBBL"
        class="w-full rounded-lg border border-indigo-200 px-3 py-2 text-gray-900 placeholder-gray-400"
      />
    </div>

    <div>
      <label class="text-indigo-900 font-medium">Bank Code</label>
      <input
        v-model="form.bank_code"
        type="text"
        placeholder="Enter bank code"
        class="w-full rounded-lg border border-indigo-200 px-3 py-2 text-gray-900 placeholder-gray-400"
      />
    </div>

    <div>
      <label class="text-indigo-900 font-medium">Currency Type</label>
      <select
        v-model="form.currency_type"
        class="w-full rounded-lg border border-indigo-200 px-3 py-2 text-gray-900 focus:border-indigo-500 focus:ring-indigo-500"
      >
        <option value="BDT">BDT</option>
        <option value="USD">USD</option>
        <option value="Dual Currency (BDT & USD)">Dual Currency (BDT & USD)</option>
      </select>
    </div>

    <!-- Status -->
    <div>
      <label class="text-indigo-900 font-medium">Status</label>
      <select
        v-model="form.status"
        class="w-full rounded-lg border border-indigo-200 px-3 py-2 text-gray-900 focus:border-indigo-500 focus:ring-indigo-500"
      >
        <option value="">Select Status</option>
        <option value="1">Active</option>
        <option value="0">Inactive</option>
      </select>
    </div>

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
