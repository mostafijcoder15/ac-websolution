<script setup lang="ts">
import { useForm } from '@inertiajs/vue3'
import { watch } from 'vue'

const emit = defineEmits(['success', 'close'])

const props = defineProps({
    salaryGrade: {
        type: Object,
        default: null
    },
    isEdit: {
        type: Boolean,
        default: false
    },
})

const form = useForm({
    name:                '',
    code:                '',
    min_basic:           '',
    max_basic:           '',
    hra_percent:         '50.00',
    medical_allowance:   '',
    transport_allowance: '',
    mobile_allowance:    '',
    is_active:           1,
})

watch(
    () => props.salaryGrade,
    (salaryGrade) => {
        if (salaryGrade) {
            form.name                = salaryGrade.name                ?? ''
            form.code                = salaryGrade.code                ?? ''
            form.min_basic           = salaryGrade.min_basic           ?? ''
            form.max_basic           = salaryGrade.max_basic           ?? ''
            form.hra_percent         = salaryGrade.hra_percent         ?? '50.00'
            form.medical_allowance   = salaryGrade.medical_allowance   ?? ''
            form.transport_allowance = salaryGrade.transport_allowance ?? ''
            form.mobile_allowance    = salaryGrade.mobile_allowance    ?? ''
            form.is_active           = salaryGrade.is_active ? 1 : 0
        } else {
            form.reset()
        }
    },
    { immediate: true }
)

function submit() {
    if (props.isEdit) {
        form.put(route('hr.salary-grade.update', props.salaryGrade.id), {
            onSuccess: () => {
                emit('success')
                form.reset()
            },
            onError: (errors) => {
                console.log(errors)
            }
        })
    } else {
        form.post(route('hr.salary-grade.store'), {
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

    <!-- Grade Name -->
    <div>
        <label class="font-medium text-indigo-900">Grade Name <span class="text-red-500">*</span></label>
        <input
            v-model="form.name"
            type="text"
            placeholder="e.g. Grade A"
            required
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

    <!-- Grade Code -->
    <div>
        <label class="font-medium text-indigo-900">Grade Code <span class="text-red-500">*</span></label>
        <input
            v-model="form.code"
            type="text"
            placeholder="e.g. GRD-A"
            required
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

    <!-- Min Basic & Max Basic -->
    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
        <div>
            <label class="font-medium text-indigo-900">Min Basic <span class="text-red-500">*</span></label>
            <input
                v-model="form.min_basic"
                type="number"
                step="0.01"
                min="0"
                placeholder="e.g. 10000.00"
                required
                class="w-full rounded-lg border border-indigo-200 px-3 py-2 text-gray-900 placeholder-gray-400"
                :class="[
                    'w-full rounded-lg border px-3 py-2',
                    form.errors.min_basic ? 'border-red-500' : 'border-indigo-200'
                ]"
            />
            <p v-if="form.errors.min_basic" class="mt-1 text-sm text-red-600">
                {{ form.errors.min_basic }}
            </p>
        </div>

        <div>
            <label class="font-medium text-indigo-900">Max Basic <span class="text-red-500">*</span></label>
            <input
                v-model="form.max_basic"
                type="number"
                step="0.01"
                min="0"
                placeholder="e.g. 30000.00"
                required
                class="w-full rounded-lg border border-indigo-200 px-3 py-2 text-gray-900 placeholder-gray-400"
                :class="[
                    'w-full rounded-lg border px-3 py-2',
                    form.errors.max_basic ? 'border-red-500' : 'border-indigo-200'
                ]"
            />
            <p v-if="form.errors.max_basic" class="mt-1 text-sm text-red-600">
                {{ form.errors.max_basic }}
            </p>
        </div>
    </div>

    <!-- HRA Percent -->
    <div>
        <label class="font-medium text-indigo-900">HRA (%) <span class="text-red-500">*</span></label>
        <input
            v-model="form.hra_percent"
            type="number"
            step="0.01"
            min="0"
            max="100"
            placeholder="e.g. 50.00"
            required
            class="w-full rounded-lg border border-indigo-200 px-3 py-2 text-gray-900 placeholder-gray-400"
            :class="[
                'w-full rounded-lg border px-3 py-2',
                form.errors.hra_percent ? 'border-red-500' : 'border-indigo-200'
            ]"
        />
        <p v-if="form.errors.hra_percent" class="mt-1 text-sm text-red-600">
            {{ form.errors.hra_percent }}
        </p>
    </div>

    <!-- Allowances -->
    <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
        <div>
            <label class="font-medium text-indigo-900">Medical Allowance</label>
            <input
                v-model="form.medical_allowance"
                type="number"
                step="0.01"
                min="0"
                placeholder="e.g. 500.00"
                class="w-full rounded-lg border border-indigo-200 px-3 py-2 text-gray-900 placeholder-gray-400"
                :class="[
                    'w-full rounded-lg border px-3 py-2',
                    form.errors.medical_allowance ? 'border-red-500' : 'border-indigo-200'
                ]"
            />
            <p v-if="form.errors.medical_allowance" class="mt-1 text-sm text-red-600">
                {{ form.errors.medical_allowance }}
            </p>
        </div>

        <div>
            <label class="font-medium text-indigo-900">Transport Allowance</label>
            <input
                v-model="form.transport_allowance"
                type="number"
                step="0.01"
                min="0"
                placeholder="e.g. 300.00"
                class="w-full rounded-lg border border-indigo-200 px-3 py-2 text-gray-900 placeholder-gray-400"
                :class="[
                    'w-full rounded-lg border px-3 py-2',
                    form.errors.transport_allowance ? 'border-red-500' : 'border-indigo-200'
                ]"
            />
            <p v-if="form.errors.transport_allowance" class="mt-1 text-sm text-red-600">
                {{ form.errors.transport_allowance }}
            </p>
        </div>

        <div>
            <label class="font-medium text-indigo-900">Mobile Allowance</label>
            <input
                v-model="form.mobile_allowance"
                type="number"
                step="0.01"
                min="0"
                placeholder="e.g. 200.00"
                class="w-full rounded-lg border border-indigo-200 px-3 py-2 text-gray-900 placeholder-gray-400"
                :class="[
                    'w-full rounded-lg border px-3 py-2',
                    form.errors.mobile_allowance ? 'border-red-500' : 'border-indigo-200'
                ]"
            />
            <p v-if="form.errors.mobile_allowance" class="mt-1 text-sm text-red-600">
                {{ form.errors.mobile_allowance }}
            </p>
        </div>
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
