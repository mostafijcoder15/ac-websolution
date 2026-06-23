<script setup lang="ts">
import { useForm } from '@inertiajs/vue3'
import { watch } from 'vue'

const emit = defineEmits(['success', 'close'])

const props = defineProps({
    client: {
        type: Object,
        default: null
    },
    isEdit: {
        type: Boolean,
        default: false
    },
})

const form = useForm({
    name: '',
    attention: '',
    phone: '',
    client_type: '',
    email: '',
    address: '',
})

watch(
    () => props.client,
    (client) => {
        if (client) {
            form.name = client.name || ''
            form.attention = client.attention || ''
            form.phone = client.phone || ''
            form.client_type = client.client_type || ''
            form.email = client.email || ''
            form.address = client.address || ''
        } else {
            form.reset()
        }
    },
    { immediate: true }
)

function submit() {
    form.put(`/client-statement/update/${props.client.id}`, {
        preserveScroll: true,
        onSuccess: () => {
            emit('success')
            emit('close')
            form.reset()
        }
    })
}

function closeModal() {
  emit('close') // parent modal বন্ধ করবে
}
</script>

<template>
  <form @submit.prevent="submit" class="space-y-4">

    <div>
      <label class="text-indigo-900 font-medium"> Name <span class="text-red-500">*</span></label>
      <input
        v-model="form.name"
        type="text"
        placeholder="Full name"
        required
        class="w-full rounded-lg border border-indigo-200 px-3 py-2 text-gray-900 placeholder-gray-400"
      />
    </div>


    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">

        <div>
            <label class="text-indigo-900 font-medium">Attention</label>
            <input
                v-model="form.attention"
                type="text"
                placeholder="Attention"
                class="w-full rounded-lg border border-indigo-200 px-3 py-2 text-gray-900 placeholder-gray-400"
            />
        </div>
        <!-- Status -->
        <div>
            <label class="text-indigo-900 font-medium">Client Type <span class="text-red-500">*</span></label>
            <select
                v-model="form.client_type"
                class="w-full rounded-lg border border-indigo-200 px-3 py-2 text-gray-900 focus:border-indigo-500 focus:ring-indigo-500"
            >
                <option value="">-- Select Type --</option>
                <option value="Local" :selected="form.client_type == 'Local'">Local</option>
                <option value="International" :selected="form.client_type == 'International'">International</option>
            </select>
        </div>
    </div>
    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
        <div>
            <label class="text-indigo-900 font-medium">Phone</label>
            <input
                v-model="form.phone"
                type="text"
                placeholder="Enter phone no"
                class="w-full rounded-lg border border-indigo-200 px-3 py-2 text-gray-900 placeholder-gray-400"
            />
        </div>
        <div>
            <label class="text-indigo-900 font-medium">Email</label>
            <input
                v-model="form.email"
                type="email"
                placeholder="email@example.com"
                class="w-full rounded-lg border border-indigo-200 px-3 py-2 text-gray-900 placeholder-gray-400"
            />
        </div>
    </div>

     <div>
      <label class="font-medium text-indigo-900">Address</label>
      <textarea
        v-model="form.address"
        rows="3"
        placeholder="Client address"
        class="w-full rounded-lg border border-indigo-200 px-3 py-2 text-gray-900 placeholder-gray-400"
      ></textarea>
    </div>


    <div class="flex justify-end gap-2">
      <button
        type="submit"
        class="rounded-lg bg-blue-900 px-4 py-2 text-white"
        :disabled="form.processing"
      >
       Update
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
