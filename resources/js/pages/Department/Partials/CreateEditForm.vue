<script setup lang="ts">
import { useForm } from '@inertiajs/vue3'
import { watch } from 'vue'


const emit = defineEmits(['success', 'close'])


const props = defineProps({
    department: {
        type: Object,
        default: null
    },
    isEdit: {
        type: Boolean,
        default: false
    },
    parents: {
        type: Array,
        default: () => []
    }
})

const form = useForm({
    name:      '',
    code:      '',
    parent_id: null,
    is_active: 1,
})

watch(
    () => props.department,
    (department) => {
        if (department) {
            form.name      = department.name      ?? ''
            form.code      = department.code      ?? ''
            form.parent_id = department.parent_id ?? null
            form.is_active = department.is_active ? 1 : 0
        } else {
            form.reset()
        }
    },
    { immediate: true }
)

function submit() {
    if (props.isEdit) {

        form.put(route('hr.department.update', props.department.id), {
            onSuccess: () => {
                emit('success')
                form.reset()
            },
            onError: (errors) => {
                console.log(errors)
            }
        })
    } else {

        form.post(route('hr.department.store'), {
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
    <!-- <div class="grid grid-cols-1 md:grid-cols-2 gap-4"> -->
        <!-- Loan Type -->
        <div>
            <label class="font-medium text-indigo-900">Department Name <span class="text-red-500">*</span></label>
            <input
                v-model="form.name"
                type="text"
                placeholder="e.g. Human Resources"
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

        <div>
            <label class="font-medium text-indigo-900">Short Name<span class="text-red-500">*</span></label>
            <input
                v-model="form.code"
                type="text"
                placeholder="e.g. HR"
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
            <label class="font-medium text-indigo-900">Parent Department <span class="text-gray-400 font-normal">(optional)</span></label>
            <select v-model="form.parent_id" class="w-full rounded-lg border border-indigo-200 px-3 py-2 text-gray-900 focus:border-indigo-500 focus:ring-indigo-500" required>
                <option :value="null">— None (Top Level) —</option>
                    <option
                        v-for="parent in parents"
                        :key="parent.id"
                        :value="parent.id"
                    >
                        {{ parent.name }} ({{ parent.code }})
                    </option>
            </select>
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
