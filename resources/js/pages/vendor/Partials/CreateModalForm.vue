<script setup lang="ts">
import { useForm } from '@inertiajs/vue3'
import { watch } from 'vue'

const emit = defineEmits(['success', 'close'])

const props = defineProps({
    vendor: {
        type: Object,
        default: null
    },

    countries: {
        type: Array,
        default: () => []
    },
    isEdit: {
        type: Boolean,
        default: false
    }
})

const form = useForm({
  name: '',
  country_id: '',
  email: '',
  phone: '',
  status: '1',
  address: '',

})

watch(
    () => props.vendor,
    (vendor) => {
        if (vendor) {
            form.country_id = vendor.country_id
            form.name = vendor.name
            form.email = vendor.email
            form.phone = vendor.phone
            form.status = vendor.status
            form.address = vendor.address

        } else {
            form.reset()
        }
    },
    { immediate: true }
)

function submit() {
    if (props.isEdit) {
        form.put(`/vendor/update/${props.vendor.id}`, {
            onSuccess: () => {
                emit('success')
                form.reset()
            }
        })
    } else {
        form.post('/vendor/store', {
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
    <!-- Vendor Name -->
    <div>
      <label class="text-indigo-900 font-medium">Vendor Name <span class="text-red-500">*</span></label>
      <input
        v-model="form.name"
        type="text"
        placeholder="Vendor name"
        required
        class="w-full rounded-lg border border-indigo-200 px-3 py-2 text-gray-900 placeholder-gray-400 focus:border-indigo-500 focus:ring-indigo-500"
      />
    </div>

    <!-- Phone & Email -->
    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
      <div>
        <label class="text-indigo-900 font-medium">Phone</label>
        <input
          v-model="form.phone"
          type="tel"
          placeholder="01XXXXXXXXX"
          class="w-full rounded-lg border border-indigo-200 px-3 py-2 text-gray-900 placeholder-gray-400 focus:border-indigo-500 focus:ring-indigo-500"
        />
      </div>

      <div>
        <label class="text-indigo-900 font-medium">Email</label>
        <input
          v-model="form.email"
          type="email"
          placeholder="vendor@email.com"
          class="w-full rounded-lg border border-indigo-200 px-3 py-2 text-gray-900 placeholder-gray-400 focus:border-indigo-500 focus:ring-indigo-500"
        />
      </div>
    </div>

    <!-- Address -->
    <div>
      <label class="text-indigo-900 font-medium">Address</label>
      <textarea
        v-model="form.address"
        rows="3"
        placeholder="Vendor address"
        class="w-full rounded-lg border border-indigo-200 px-3 py-2 text-gray-900 placeholder-gray-400 focus:border-indigo-500 focus:ring-indigo-500"
      ></textarea>
    </div>

    <div>
      <label class="font-medium text-indigo-900">Country <span class="text-red-500">*</span></label>
      <select
        v-model="form.country_id"
        required
        class="w-full rounded-lg border border-indigo-200 px-3 py-2 text-gray-900 focus:border-indigo-500 focus:ring-indigo-500"
      >
        <option value="">Select a country</option>
        <option
          v-for="country in countries"
          :key="country.id"
          :value="country.id"
        >
          {{ country.name }}
        </option>
      </select>
    </div>

    <!-- Status -->
    <div>
      <label class="text-indigo-900 font-medium">Status <span class="text-red-500">*</span></label>
      <select
        v-model="form.status"
        class="w-full rounded-lg border border-indigo-200 px-3 py-2 text-gray-900 focus:border-indigo-500 focus:ring-indigo-500"
      >
        <option value="">Select Status</option>
        <option value="1">Active</option>
        <option value="0">Inactive</option>
      </select>
    </div>

    <!-- Actions -->
    <div class="flex justify-end gap-2">
      <button
        type="submit"
        class="rounded-lg bg-blue-900 px-4 py-2 text-white disabled:opacity-50"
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

