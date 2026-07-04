<script setup lang="ts">
import { useForm } from '@inertiajs/vue3'
import { watch } from 'vue'

const emit = defineEmits(['success', 'close'])

const props = defineProps({
    pfPolicy: {
        type: Object,
        default: null
    },
    isEdit: {
        type: Boolean,
        default: false
    },
})

const form = useForm({
    label: '',
    min_salary: '',
    max_salary: '',
    employee_contribution: '',
    employer_contribution: '',
    is_active: 1,
})

watch(
    () => props.pfPolicy,
    (policy) => {
        if (policy) {
            form.label = policy.label ?? ''
            form.min_salary = policy.min_salary ?? ''
            form.max_salary = policy.max_salary ?? ''
            form.employee_contribution = policy.employee_contribution ?? ''
            form.employer_contribution = policy.employer_contribution ?? ''
            form.is_active = policy.is_active ? 1 : 0
        } else {
            form.reset()
        }
    },
    { immediate: true }
)

function submit() {
    if (props.isEdit) {
        form.put(route('pf-policies.update', props.pfPolicy.id), {
            onSuccess: () => {
                emit('success')
                form.reset()
            },
            onError: (errors) => {
                console.log(errors)
            }
        })
    } else {
        form.post(route('pf-policies.store'), {
            onSuccess: () => {
                emit('success')
                form.reset()
            },
            onError: (errors) => {
                console.log(errors)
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

        <!-- Level -->
        <div>
            <label class="font-medium text-indigo-900">Label <span class="text-red-500">*</span></label>
            <input
                v-model="form.label"
                type="text"
                placeholder="e.g. General Staff"
                required
                class="w-full rounded-lg border border-indigo-200 px-3 py-2 text-gray-900 placeholder-gray-400"
                :class="[
                    'w-full rounded-lg border px-3 py-2',
                    form.errors.label ? 'border-red-500' : 'border-indigo-200'
                ]"
            />
            <p v-if="form.errors.label" class="mt-1 text-sm text-red-600">
                {{ form.errors.label }}
            </p>
        </div>

    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
            <div>
            <label class="font-medium text-indigo-900">Min Salary (৳) <span class="text-red-500">*</span></label>
            <input
                v-model="form.min_salary"
                type="text"
                placeholder="0"
                required
                class="w-full rounded-lg border border-indigo-200 px-3 py-2 text-gray-900 placeholder-gray-400"
                :class="[
                    'w-full rounded-lg border px-3 py-2',
                    form.errors.min_salary ? 'border-red-500' : 'border-indigo-200'
                ]"
            />
            <p v-if="form.errors.min_salary" class="mt-1 text-sm text-red-600">
                {{ form.errors.min_salary }}
            </p>
        </div>

        <div>
            <label class="font-medium text-indigo-900">Max Salary (৳) <span class="text-gray-400 text-xs">(blank = unlimited)</span> <span class="text-red-500"></span></label>
            <input
                v-model="form.max_salary"
                type="number"
                step="0.01"
                min="0"
                placeholder="e.g. 10000.00"
                required
                class="w-full rounded-lg border border-indigo-200 px-3 py-2 text-gray-900 placeholder-gray-400"
                :class="[
                    'w-full rounded-lg border px-3 py-2',
                    form.errors.max_salary ? 'border-red-500' : 'border-indigo-200'
                ]"
            />
            <p v-if="form.errors.max_salary" class="mt-1 text-sm text-red-600">
                {{ form.errors.max_salary }}
            </p>
        </div>
    </div>

        <div>
            <label class="font-medium text-indigo-900">Employee Cut (৳) <span class="text-red-500">*</span></label>
            <input
                v-model="form.employee_contribution"
                type="number"
                placeholder="500"
                required
                class="w-full rounded-lg border border-indigo-200 px-3 py-2 text-gray-900 placeholder-gray-400"
                :class="[
                    'w-full rounded-lg border px-3 py-2',
                    form.errors.employee_contribution ? 'border-red-500' : 'border-indigo-200'
                ]"
            />
            <p v-if="form.errors.employee_contribution" class="mt-1 text-sm text-red-600">
                {{ form.errors.employee_contribution }}
            </p>
        </div>

        <div>
            <label class="font-medium text-indigo-900">Employer Match (৳) <span class="text-red-500">*</span></label>
            <input
                v-model="form.employer_contribution"
                type="number"
                placeholder="500"
                required
                class="w-full rounded-lg border border-indigo-200 px-3 py-2 text-gray-900 placeholder-gray-400"
                :class="[
                    'w-full rounded-lg border px-3 py-2',
                    form.errors.employer_contribution ? 'border-red-500' : 'border-indigo-200'
                ]"
            />
            <p v-if="form.errors.employer_contribution" class="mt-1 text-sm text-red-600">
                {{ form.errors.employer_contribution }}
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
