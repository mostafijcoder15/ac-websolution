<script setup lang="ts">
import { useForm } from '@inertiajs/vue3'
import { watch } from 'vue'


const emit = defineEmits(['success', 'close'])


const props = defineProps({
    designation: {
        type: Object,
        default: null
    },
    isEdit: {
        type: Boolean,
        default: false
    },
    departments: {
        type: Array,
        default: () => []
    }
})

const form = useForm({
    name:      '',
    code:      '',
    department_id: null,
    is_active: 1,
})

watch(
    () => props.designation,
    (designation) => {
        if (designation) {
            form.name = designation.name ?? ''
            form.code = designation.code ?? ''
            form.department_id = designation.department_id ?? null
            form.is_active = designation.is_active ? 1 : 0
        } else {
            form.reset()
        }
    },
    { immediate: true }
)

function submit() {
    if (props.isEdit) {

        form.put(route('hr.designation.update', props.designation.id), {
            onSuccess: () => {
                emit('success')
                form.reset()
            }
        })
    } else {

        form.post(route('hr.designation.store'), {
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
    <!-- <div class="grid grid-cols-1 md:grid-cols-2 gap-4"> -->
        <!-- Loan Type -->
        <div>
            <label class="font-medium text-indigo-900">Designation Name <span class="text-red-500">*</span></label>
            <input
                v-model="form.name"
                type="text"
                placeholder="e.g. Chief Executive Officer "
                class="w-full rounded-lg border border-indigo-200 px-3 py-2 text-gray-900 placeholder-gray-400"
                :class="[
                    'w-full rounded-lg border px-3 py-2',
                    form.errors.name ? 'border-red-500' : 'border-indigo-200'
                ]"
            />

            <p v-if="form.errors.name" class="mt-1 text-sm text-red-600">
                {{ form.errors.name }}
            </p>
        </div>

        <div>
            <label class="font-medium text-indigo-900">Short Name<span class="text-red-500">*</span></label>
            <input
                v-model="form.code"
                type="text"
                placeholder="e.g. CEO"
                class="w-full rounded-lg border border-indigo-200 px-3 py-2 text-gray-900 placeholder-gray-400"
                :class="[
                    'w-full rounded-lg border px-3 py-2',
                    form.errors.code ? 'border-red-500' : 'border-indigo-200'
                ]"
            />
            <p v-if="form.errors.code" class="mt-1 text-sm text-red-600">
                {{ form.errors.code }}
            </p>
        </div>

        <div>
            <label class="font-medium text-indigo-900"> Department <span class="text-red-500">*</span></label>
            <select v-model="form.department_id"
            required
            :class="[
                'w-full rounded-lg px-3 py-2 text-gray-900 focus:ring-indigo-500',
                form.errors.department_id
                    ? 'border border-red-500 focus:border-red-500'
                    : 'border border-indigo-200 focus:border-indigo-500'
            ]" >
                <option :value="null">— Select one —</option>
                    <option
                        v-for="dept in departments"
                        :key="dept.id"
                        :value="dept.id"
                    >
                        {{ dept.name }} ({{ dept.code }})
                    </option>
            </select>
            <p v-if="form.errors.department_id" class="mt-1 text-sm text-red-600">
                {{ form.errors.department_id }}
            </p>
        </div>

        <!-- Status -->
        <div>
            <label class="font-medium text-indigo-900">Status</label>
            <select v-model="form.is_active" class="w-full rounded-lg border border-indigo-200 px-3 py-2 text-gray-900 placeholder-gray-400">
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
