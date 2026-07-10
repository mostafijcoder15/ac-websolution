<script setup lang="ts">
import AppLayout from '@/layouts/AppLayout.vue';
import InputError from '@/components/InputError.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
// import AuthBase from '@/layouts/AuthLayout.vue';
import { Form, Head, useForm, Link } from '@inertiajs/vue3';
import { LoaderCircle } from 'lucide-vue-next';
import { type BreadcrumbItem } from '@/types';
import { client } from '@/routes';
// import {  ref, onMounted } from 'vue';
// import axios from 'axios';
import { toast } from 'vue3-toastify'


const breadcrumbs: BreadcrumbItem[] = [
    {
        title: 'Edit Client',
        href: client().url,
    },
];

const props = defineProps<{
    //divisions:Array<any>;
    client?: Record<string, any> | null;
}>();

// Inertia form
const form = useForm({
  name: props.client?.name || '',
  attention: props.client?.attention || '',
  email: props.client?.email || '',
  phone: props.client?.phone || '',
  client_type: props.client?.client_type || '',
  address: props.client?.address || '',
});



// Submit form with forceFormData
function submit() {
  const formData = new FormData();
  formData.append('name', form.name);
  formData.append('attention', form.attention);
  formData.append('email', form.email);
  formData.append('phone', form.phone);
  formData.append('client_type', form.client_type);
  formData.append('address', form.address);

  formData.append('_method', 'PUT'); // Required for Laravel

  form.post(`/client/update/${props.client?.id}`, {
    data: formData,
    forceFormData: true,
    onSuccess: () => {

      toast.success("Client updated successfully", { position: "top-right" });
    },
    onError: (errors) => {
      console.log('Errors:', errors);
      toast.error("Something went wrong!", { position: "top-right" });
    },
  });
}

const fieldClass = (field: string) => [
  'w-full rounded-lg border px-3 py-2 bg-color text-gray-900 placeholder-gray-400 focus:border-indigo-500 focus:ring-indigo-500 shadow-sm',
  form.errors[field] ? 'border-red-500' : 'border-indigo-200',
];

</script>

<template>
    <Head title="Edit Client"/>
    <AppLayout :breadcrumbs="breadcrumbs">
        <!-- <AuthBase title="Create an account" description="Enter your details below to create your account"> -->
        <div class="flex h-full flex-1 flex-col gap-4 overflow-x-auto rounded-xl p-4">
            <Link :href="route('client')" class="text-end"><button class="px-5 py-2 bg-red-600 text-white rounded-lg shadow hover:bg-blue-900">Back</button></Link>
            <div class="overflow-x-auto rounded-xl border border-gray-200 bg-blue-30 shadow-sm p-6">
                 <form
                    @submit.prevent="submit"
                    class="space-y-6" 
                >
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                        <!-- Name -->
                        <div class="grid gap-2">
                            <Label for="name" class="text-indigo-900 font-medium">Name <span class="text-red-500">*</span></Label>
                            <Input id="name" type="text" autofocus autocomplete="name"
                                v-model="form.name" class="bg-color border border-indigo-200 text-gray-900 placeholder-gray-400"
                                :class="fieldClass('name')"
                                 placeholder="Full name" />
                            <p v-if="form.errors.name" class="mt-1 text-sm text-red-600">
                                {{ form.errors.name }}
                            </p>
                        </div>

                        <div class="grid gap-2">
                            <Label for="attention" class="text-indigo-900 font-medium">Attention <span class="text-red-500"></span></Label>
                            <Input id="attention" type="text" autofocus autocomplete="attention"
                                v-model="form.attention" class="bg-color border border-indigo-200 text-gray-900 placeholder-gray-400" placeholder="Attention"/>
                            <p v-if="form.errors.attention" class="mt-1 text-sm text-red-600">
                                {{ form.errors.attention }}
                            </p>
                        </div>
                    </div>
                    <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
                        <!-- Phone -->
                        <div class="grid gap-2">
                            <Label for="phone" class="text-indigo-900 font-medium">Phone <span class="text-red-500"></span></Label>
                            <Input id="phone" type="text" autocomplete="phone"
                                v-model="form.phone" class="bg-color border border-indigo-200 text-gray-900 placeholder-gray-400"  placeholder="Phone No" />

                        </div>

                        <!-- client type -->
                        <div class="grid gap-2">
                            <Label for="client_type" class="text-indigo-900 font-medium">Client Type <span class="text-red-500">*</span></Label>
                            <select id="client_type" v-model="form.client_type"
                                class="bg-color border border-indigo-200 placeholder-gray-400 text-gray-900 focus:border-indigo-500 focus:ring-indigo-500 rounded-md shadow-sm py-2 px-3"
                                :class="fieldClass('client_type')">
                                <option value="">-- Select Type --</option>
                                <option value="Local" :selected="form.client_type == 'Local'">Local</option>
                                <option value="International" :selected="form.client_type == 'International'">International</option>
                            </select>
                            <p v-if="form.errors.client_type" class="mt-1 text-sm text-red-600">
                                {{ form.errors.client_type }}
                            </p>
                        </div>
                        <!-- Email -->
                        <div class="grid gap-2">
                            <Label for="email" class="text-indigo-900 font-medium">Email <span class="text-red-500"></span></Label>
                            <Input id="email" type="email" autocomplete="email"
                                v-model="form.email" class="bg-color border border-indigo-200 text-gray-900 placeholder-gray-400"  placeholder="email@example.com" />

                        </div>

                    </div>
                        <!-- Address (full width) -->
                    <div class="grid gap-2">
                        <Label for="address" class="text-indigo-900 font-medium">Address <span class="text-red-500">*</span></Label>
                        <textarea id="address" v-model="form.address"
                            placeholder="Enter full address"
                            :class="fieldClass('address')"
                            class="border border-indigo-200 text-gray-900 placeholder-gray-400 focus:border-indigo-500 focus:ring-indigo-500 rounded-md shadow-sm py-2 px-3 h-24 resize-y">
                        </textarea>
                        <p v-if="form.errors.address" class="mt-1 text-sm text-red-600">
                            {{ form.errors.address }}
                        </p>
                    </div>
                    <!-- Submit Button -->
                    <Button type="submit" class="mt-4 w-full md:w-auto px-6 bg-blue-900 text-white text-base font-semibold hover:bg-blue-500" :disabled="form.processing">
                        <LoaderCircle v-if="form.processing" class="h-4 w-4 animate-spin inline-block mr-2" />
                        Update
                    </Button>
                </form>
            </div>
        </div>
    <!-- </AuthBase> -->
    </AppLayout>
</template>
