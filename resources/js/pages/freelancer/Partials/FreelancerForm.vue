<script setup lang="ts">
import { useForm } from '@inertiajs/vue3';
import { watch } from 'vue';

const emit = defineEmits(['success', 'close']);

const props = defineProps({
    freelancer: {
        type: Object,
        default: null,
    },
    isEdit: {
        type: Boolean,
        default: false,
    },
    redirectTo: {
        type: String,
        default: '',
    },
});

const form = useForm({
    name: '',
    phone: '',
    email: '',
    status: 1,
    project_name: '',
    project_type: 'web',
    redirect_to: props.redirectTo,
});

watch(
    () => props.freelancer,
    (freelancer) => {
        if (freelancer) {
            form.name = freelancer.name ?? '';
            form.phone = freelancer.phone ?? '';
            form.email = freelancer.email ?? '';
            form.status = freelancer.status ? 1 : 0;
            form.project_name = freelancer.project_name ?? '';
            form.project_type = freelancer.project_type ?? 'web';
        } else {
            form.reset();
            form.redirect_to = props.redirectTo;
        }
    },
    { immediate: true },
);

function submit() {
    if (props.isEdit) {
        form.put(route('freelancer.update', props.freelancer.id), {
            onSuccess: () => {
                emit('success');
                form.reset();
            },
            onError: (errors) => {
                console.log(errors);
            },
        });
    } else {
        form.post(route('freelancer.store'), {
            onSuccess: () => {
                emit('success');
                form.reset();
            },
            onError: (errors) => {
                console.log(errors);
            },
        });
    }
}
</script>

<template>
    <form @submit.prevent="submit" class="space-y-4">
        <div class="grid grid-cols-1 gap-4 md:grid-cols-2">
            <div>
                <label class="font-medium text-indigo-900">
                    Name <span class="text-red-500">*</span>
                </label>
                <input
                    v-model="form.name"
                    type="text"
                    required
                    class="w-full rounded-lg border px-3 py-2 text-gray-900 placeholder-gray-400"
                    :class="form.errors.name ? 'border-red-500' : 'border-indigo-200'"
                />
                <p v-if="form.errors.name" class="mt-1 text-sm text-red-600">
                    {{ form.errors.name }}
                </p>
            </div>

            <div>
                <label class="font-medium text-indigo-900">Phone</label>
                <input
                    v-model="form.phone"
                    type="text"
                    class="w-full rounded-lg border px-3 py-2 text-gray-900 placeholder-gray-400"
                    :class="form.errors.phone ? 'border-red-500' : 'border-indigo-200'"
                />
                <p v-if="form.errors.phone" class="mt-1 text-sm text-red-600">
                    {{ form.errors.phone }}
                </p>
            </div>

            <div>
                <label class="font-medium text-indigo-900">Email</label>
                <input
                    v-model="form.email"
                    type="email"
                    class="w-full rounded-lg border px-3 py-2 text-gray-900 placeholder-gray-400"
                    :class="form.errors.email ? 'border-red-500' : 'border-indigo-200'"
                />
                <p v-if="form.errors.email" class="mt-1 text-sm text-red-600">
                    {{ form.errors.email }}
                </p>
            </div>

            <div>
                <label class="font-medium text-indigo-900">Status</label>
                <select
                    v-model="form.status"
                    class="w-full rounded-lg border border-indigo-200 px-3 py-2 text-gray-900"
                >
                    <option :value="1">Active</option>
                    <option :value="0">Inactive</option>
                </select>
            </div>

            <div>
                <label class="font-medium text-indigo-900">Project Name</label>
                <input
                    v-model="form.project_name"
                    type="text"
                    class="w-full rounded-lg border px-3 py-2 text-gray-900 placeholder-gray-400"
                    :class="form.errors.project_name ? 'border-red-500' : 'border-indigo-200'"
                />
                <p v-if="form.errors.project_name" class="mt-1 text-sm text-red-600">
                    {{ form.errors.project_name }}
                </p>
            </div>

            <div>
                <label class="font-medium text-indigo-900">
                    Project Type <span class="text-red-500">*</span>
                </label>
                <select
                    v-model="form.project_type"
                    required
                    class="w-full rounded-lg border px-3 py-2 text-gray-900"
                    :class="form.errors.project_type ? 'border-red-500' : 'border-indigo-200'"
                >
                    <option value="mobile">Mobile</option>
                    <option value="web">Web</option>
                    <option value="others">Others</option>
                </select>
                <p v-if="form.errors.project_type" class="mt-1 text-sm text-red-600">
                    {{ form.errors.project_type }}
                </p>
            </div>
        </div>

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
                @click="emit('close')"
                class="rounded-lg border border-gray-300 px-4 py-2 text-gray-700 hover:bg-gray-100"
            >
                Cancel
            </button>
        </div>
    </form>
</template>
