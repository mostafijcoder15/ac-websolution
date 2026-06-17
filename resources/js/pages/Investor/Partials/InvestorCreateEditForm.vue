<script setup lang="ts">
import { useForm } from '@inertiajs/vue3'
import { watch } from 'vue'


const emit = defineEmits(['success', 'close'])


const props = defineProps({
    investor: {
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
    phone: '',
    type: 'investor',
    status:1
})

watch(
    () => props.investor,
    (investor) => {
        if (investor) {
            form.name  = investor.name
            form.phone = investor.phone
            form.type  = investor.type
            form.status  = investor.status
        } else {
            form.reset()
        }
    },
    { immediate: true }
)

function submit() {
    if (props.isEdit) {
        form.put(`/investor/update/${props.investor.id}`, {
            onSuccess: () => {
                emit('success')
                form.reset()
            }
        })
    } else {
        form.post('/investor/store', {
            onSuccess: () => {
                emit('success')
                form.reset()
            }
        })
    }
}

function closeModal() {
    emit('close')
}
</script>

<template>
    <form @submit.prevent="submit" class="space-y-4">
        <!-- Name -->
        <div>
            <label class="font-medium text-indigo-900">Name <span class="text-red-500">*</span></label>
            <input v-model="form.name" type="text"
                class="w-full rounded-lg border border-indigo-200 px-3 py-2 text-gray-900 placeholder-gray-400" required/>
        </div>

        <!-- Phone -->
        <div>
            <label class="font-medium text-indigo-900">Phone <span class="text-red-500">*</span></label>
            <input v-model="form.phone" type="text"
                class="w-full rounded-lg border border-indigo-200 px-3 py-2 text-gray-900 placeholder-gray-400" required/>
        </div>

        <!-- Type -->
        <div>
            <label class="font-medium text-indigo-900">Type <span class="text-red-500">*</span></label>
            <select v-model="form.type"
                class="w-full rounded-lg border border-indigo-200 px-3 py-2 text-gray-900 placeholder-gray-400" required>
                <option value="investor">Investor</option>
                <option value="working_capital">Working Capital</option>
            </select>
        </div>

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
