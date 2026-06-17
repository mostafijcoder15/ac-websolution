<script setup lang="ts">
import { useForm } from '@inertiajs/vue3'
import { watch } from 'vue'

const emit = defineEmits(['success', 'close'])

const props = defineProps({
    service: {
        type: Object,
        default: null
    },
    isEdit: {
        type: Boolean,
        default: false
    },

    categories: {
        type: Array,
        default: () => []
    }
})

const form = useForm({
  category_id: '',
  name: '',
  item_type: 'Service',
  service_type: 'Local',
  billing_cycle: 'monthly',
})

watch(
    () => props.service,
    (service) => {
        if (service) {
            form.category_id = service.category_id
            form.name = service.name
            form.item_type = service.item_type
            form.service_type = service.service_type
            form.billing_cycle = service.billing_cycle

        } else {
            form.reset()
        }
    },
    { immediate: true }
)

function submit() {
    if (props.isEdit) {
        form.put(`/items/update/${props.service.id}`, {
            preserveScroll: true,
            onSuccess: () => {
                emit('success')   // parent reload করবে
                emit('close')     // modal hide করবে
                form.reset()
            }
        })
    } else {
        form.post('/items/store', {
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
      <label class="text-indigo-900 font-medium">Category <span class="text-red-500">*</span></label>
      <select
        v-model="form.category_id"
        required
        class="w-full rounded-lg border border-indigo-200 px-3 py-2 text-gray-900 placeholder-gray-400"
      >
        <option value="">-- Select --</option>
        <option
            v-for="category in categories"
            :key="category.id"
            :value="category.id"
        >
            {{ category.name }}
        </option>
      </select>
    </div>
    <div>
      <label class="text-indigo-900 font-medium">Items Name <span class="text-red-500">*</span></label>
      <input
        v-model="form.name"
        type="text"
        placeholder="Name"
        required
        class="w-full rounded-lg border border-indigo-200 px-3 py-2 text-gray-900 placeholder-gray-400"
      />
    </div>

    <div>
      <label class="text-indigo-900 font-medium">Item Type <span class="text-red-500">*</span></label>
        <select
            v-model="form.item_type"
            required
            class="w-full rounded-lg border border-indigo-200 px-3 py-2 text-gray-900 placeholder-gray-400"
        >
            <option value="Service">Service</option>
            <option value="Product">Product</option>
        </select>
    </div>

    <div>
      <label class="text-indigo-900 font-medium">Source Type <span class="text-red-500">*</span></label>
      <select
        v-model="form.service_type"
        required
        class="w-full rounded-lg border border-indigo-200 px-3 py-2 text-gray-900 placeholder-gray-400"
      >
            <option value="Local">Local</option>
            <option value="International">International</option>
            <option value="Provider">Provider</option>
        </select>
    </div>

    <div>
      <label class="text-indigo-900 font-medium">Billing Cycle <span class="text-red-500">*</span></label>
      <select
        v-model="form.billing_cycle"
        required
        class="w-full rounded-lg border border-indigo-200 px-3 py-2 text-gray-900 placeholder-gray-400"
      >
        <option value="monthly">Monthly</option>
        <option value="yearly">Yearly</option>
        <option value="one_time">One Time</option>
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
