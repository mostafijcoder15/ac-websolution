<script setup lang="ts">
import { useForm } from '@inertiajs/vue3'
import { watch } from 'vue'

const emit = defineEmits(['success', 'close'])

const props = defineProps({
    branch: {
        type: Object,
        default: null
    },

    mobileBanking: {
        type: Array,
        default: () => []
    },
    isEdit: {
        type: Boolean,
        default: false
    }
})

const form = useForm({
    bank_id: '',
    bank_account_no: '',
    account_type: 'PA',
    status: 1,
})


watch(
    () => props.branch,
    (branch) => {
        if (branch) {
            form.bank_id     = branch.bank_id
            form.bank_account_no = branch.bank_account_no
            form.account_type = branch.account_type
            form.status      = branch.status
        } else {
            form.reset()
        }
    },
    { immediate: true }
)

function submit() {
    if (props.isEdit) {
        form.put(`/mobile-account/update/${props.branch.id}`, {
            onSuccess: () => {
                emit('success')
                form.reset()
            }
        })
    } else {
        form.post('/mobile-account/store', {
            onSuccess: () => {
                emit('success')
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
    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
        <div>
            <label class="font-medium text-indigo-900">Mobile Banking Name <span class="text-red-500">*</span></label>
            <select
                v-model="form.bank_id"
                required
                class="w-full rounded-lg border border-indigo-200 px-3 py-2 text-gray-900 focus:border-indigo-500 focus:ring-indigo-500"
            >
                <option value="">Select Mobile Banking</option>
                <option
                v-for="bank in mobileBanking"
                :key="bank.id"
                :value="bank.id"
                >
                {{ bank.bank_name }}
                </option>
            </select>
        </div>
        <div>
            <label class="font-medium text-indigo-900">Mobile Banking Account No <span class="text-red-500">*</span></label>
            <input
                v-model="form.bank_account_no"
                type="text"
                placeholder="Mobile No"
                class="w-full rounded-lg border border-indigo-200 px-3 py-2 text-gray-900 placeholder-gray-400"
            />
        </div>
    </div>
    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">

         <div>
            <label class="font-medium text-indigo-900">Account Type <span class="text-red-500">*</span></label>
            <select
                v-model="form.account_type"
                class="w-full rounded-lg border border-indigo-200 px-3 py-2 text-gray-900 placeholder-gray-400"
            >
                <option value="PA">Personal</option>
                <option value="MA">Merchant</option>
            </select>
        </div>

        <!-- Status -->
        <div>
            <label class="font-medium text-indigo-900">Status <span class="text-red-500">*</span></label>
            <select
                v-model="form.status"
                class="w-full rounded-lg border border-indigo-200 px-3 py-2 text-gray-900 placeholder-gray-400"
            >
                <option :value="1">Active</option>
                <option :value="0">Inactive</option>
            </select>
        </div>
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
