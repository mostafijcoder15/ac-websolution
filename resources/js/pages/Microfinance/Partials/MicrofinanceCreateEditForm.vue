<script setup lang="ts">
import { useForm } from '@inertiajs/vue3'
import { watch} from 'vue'

const emit = defineEmits(['success', 'error','close'])


const props = defineProps({
    microfinance: {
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
    code: '',
    contact_person: '',
    phone: '',
    email: '',
    address: '',
    status: 1
})

watch(
    () => props.microfinance,
    (microfinance) => {
        if (microfinance) {
            form.name = microfinance.name ?? ''
            form.code = microfinance.code ?? ''
            form.contact_person = microfinance.contact_person ?? ''
            form.phone = microfinance.phone ?? ''
            form.email = microfinance.email ?? ''
            form.address = microfinance.address ?? ''
            form.status = microfinance.status ?? 1
        } else {
            form.reset()
        }
    },
    { immediate: true }
)

function submit() {
    if (props.isEdit) {
        form.put(`/microfinance-institute/update/${props.microfinance.id}`, {
            onSuccess: () => {
                emit('success')
                form.reset()
            },
            onError: (errors) => {
                emit('error', errors)
            }
        })
    } else {
        form.post('/microfinance-institute/store', {
            onSuccess: () => {
                emit('success')
                form.reset()
            },
            onError: (errors) => {
                emit('error', errors)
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
        <!-- Investor -->
         <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
            <div>
                <label class="font-medium text-indigo-900">Institute Name <span class="text-red-500">*</span></label>
                <input v-model="form.name" type="text"
                    class="w-full rounded-lg border border-indigo-200 px-3 py-2 text-gray-900" required/>
                <p v-if="form.errors.name" class="text-red-500 text-sm">
                    {{ form.errors.name }}
                </p>
            </div>

        <!-- Amount -->
            <div>
                <label class="font-medium text-indigo-900">Code <span class="text-red-500"></span></label>
                <input v-model="form.code" type="text"
                    class="w-full rounded-lg border border-indigo-200 px-3 py-2 text-gray-900"/>
            </div>
         </div>
        <!-- Share Percentage -->
         <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
            <div>
                <label class="font-medium text-indigo-900">Contact Person </label>
                <input v-model="form.contact_person" type="text"
                    class="w-full rounded-lg border border-indigo-200 px-3 py-2 text-gray-900"/>
            </div>

            <div>
                <label class="font-medium text-indigo-900">Phone <span class="text-red-500">*</span></label>
                <input v-model="form.phone" type="text"
                    class="w-full rounded-lg border border-indigo-200 px-3 py-2 text-gray-900" required/>
                <p v-if="form.errors.phone" class="text-red-500 text-sm">
                    {{ form.errors.phone }}
                </p>
            </div>
         </div>

        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
            <div>
                <label class="font-medium text-indigo-900">Email</label>
                <input v-model="form.email" type="email"
                    class="w-full rounded-lg border border-indigo-200 px-3 py-2 text-gray-900"/>
            </div>
            <!-- Status -->
            <div>
                <label class="font-medium text-indigo-900">Status <span class="text-red-500">*</span></label>
                <select v-model="form.status"
                    class="w-full rounded-lg border border-indigo-200 px-3 py-2 text-gray-900">

                    <option :value="1">Active</option>
                    <option :value="0">Inactive</option>

                </select>
            </div>
        </div>

        <div>
            <label class="font-medium text-indigo-900">Address</label>
            <textarea
                v-model="form.address"
                rows="3"
                placeholder="form address"
                class="w-full rounded-lg border border-indigo-200 px-3 py-2 text-gray-900 placeholder-gray-400 focus:border-indigo-500 focus:ring-indigo-500"
            ></textarea>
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
