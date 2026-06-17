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
    }
})

const form = useForm({
  name: '',
  //service_type: 'Local'
})

watch(
    () => props.service,
    (service) => {
        if (service) {
            form.name = service.name
            //form.service_type = service.service_type
        } else {
            form.reset()
        }
    },
    { immediate: true }
)

function submit() {
    if (props.isEdit) {
        form.put(`/category/update/${props.service.id}`, {
            onSuccess: () => {
                emit('success')
                form.reset()
            }
        })
    } else {
        form.post('/category/store', {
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
    <div>
      <label class="text-indigo-900 font-medium">Category Name <span class="text-red-500">*</span></label>
      <input
        v-model="form.name"
        type="text"
        placeholder="Name"
        required
        class="w-full rounded-lg border border-indigo-200 px-3 py-2 text-gray-900 placeholder-gray-400"
      />
    </div>

    <!-- <div>
      <label class="text-indigo-900 font-medium">Service Type</label>
      <select
        v-model="form.service_type"
        class="w-full rounded-lg border border-indigo-200 px-3 py-2 text-gray-900 placeholder-gray-400"
      >
        <option value="Local">Local</option>
        <option value="International">International</option>
      </select>
    </div> -->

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
