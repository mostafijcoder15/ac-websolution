<script setup lang="ts">
import { useForm } from '@inertiajs/vue3'
import { watch } from 'vue'

const emit = defineEmits(['success', 'close'])

const props = defineProps({
    branch: {
        type: Object,
        default: null
    },
    banks: {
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
    name: '',
    bank_account_no: '',
    account_type: 'CA',
    account_holder_type: 'CO',
    branch_code: '',
    phone: '',
    email: '',
    address: '',
    status: 1,
})


watch(
    () => props.branch,
    (branch) => {
        if (branch) {
            form.bank_id     = branch.bank_id
            form.name        = branch.name
            form.bank_account_no = branch.bank_account_no
            form.account_type = branch.account_type
            form.account_holder_type = branch.account_holder_type
            form.branch_code = branch.branch_code
            form.phone       = branch.phone
            form.email       = branch.email
            form.address     = branch.address
            form.status      = branch.status
        } else {
            form.reset()
        }
    },
    { immediate: true }
)

function submit() {
    if (props.isEdit) {
        form.put(`/bank-branch/update/${props.branch.id}`, {
            onSuccess: () => {
                emit('success')
                form.reset()
            }
        })
    } else {
        form.post('/bank-branch/store', {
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
            <label class="font-medium text-indigo-900">Bank <span class="text-red-500">*</span></label>
            <select
                v-model="form.bank_id"
                required
                class="w-full rounded-lg border border-indigo-200 px-3 py-2 text-gray-900 focus:border-indigo-500 focus:ring-indigo-500"
            >
                <option value="">Select Bank</option>
                <option
                v-for="bank in banks"
                :key="bank.id"
                :value="bank.id"
                >
                {{ bank.bank_name }}
                </option>
            </select>
        </div>
        <div>
            <label class="text-indigo-900 font-medium">Branch Name <span class="text-red-500">*</span></label>
            <input
                v-model="form.name"
                type="text"
                placeholder="Enter branch name"
                required
                class="w-full rounded-lg border border-indigo-200 px-3 py-2 text-gray-900 placeholder-gray-400"
            />
        </div>
    </div>
    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
        <div>
            <label class="font-medium text-indigo-900">Bank Account No <span class="text-red-500">*</span></label>
            <input
                v-model="form.bank_account_no"
                type="text"
                placeholder="A/C No"
                class="w-full rounded-lg border border-indigo-200 px-3 py-2 text-gray-900 placeholder-gray-400"
            />
        </div>
         <div>
            <label class="font-medium text-indigo-900">Account Type <span class="text-red-500">*</span></label>
            <select
                v-model="form.account_type"
                class="w-full rounded-lg border border-indigo-200 px-3 py-2 text-gray-900 placeholder-gray-400"
            >
                <option value="CA">Current Account</option>
                <option value="SA">Saving Account</option>
            </select>
        </div>
    </div>
    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">

        <div>
            <label class="font-medium text-indigo-900">
                Account Holder Type <span class="text-red-500">*</span>
            </label>
            <select
                v-model="form.account_holder_type"
                class="w-full rounded-lg border border-indigo-200 px-3 py-2 text-gray-900"
            >
                <option value="CO">Company Account</option>
                <option value="PA">Personal Account</option>
            </select>
        </div>

        <!-- Branch Code -->
        <div>
            <label class="font-medium text-indigo-900">Routing Number</label>
            <input
                v-model="form.branch_code"
                type="text"
                placeholder="Enter routing number"
                class="w-full rounded-lg border border-indigo-200 px-3 py-2 text-gray-900 placeholder-gray-400"
            />
        </div>

    </div>
    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">

        <!-- Phone -->
        <div>
            <label class="font-medium text-indigo-900">Phone</label>
            <input
                v-model="form.phone"
                type="text"
                placeholder="01XXXXXXXXX"
                class="w-full rounded-lg border border-indigo-200 px-3 py-2 text-gray-900 placeholder-gray-400"
            />
        </div>
        <!-- Email -->
        <div>
            <label class="font-medium text-indigo-900">Email</label>
            <input
                v-model="form.email"
                type="email"
                placeholder="branch@email.com"
                class="w-full rounded-lg border border-indigo-200 px-3 py-2 text-gray-900 placeholder-gray-400"
            />
        </div>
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
    <!-- Address -->
    <div>
      <label class="font-medium text-indigo-900">Address</label>
      <textarea
        v-model="form.address"
        rows="3"
        placeholder="Branch address"
        class="w-full rounded-lg border border-indigo-200 px-3 py-2 text-gray-900 placeholder-gray-400"
      ></textarea>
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
