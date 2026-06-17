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
import { users } from '@/routes';
// import {  ref, onMounted } from 'vue';
// import axios from 'axios';
import { toast } from 'vue3-toastify'


const breadcrumbs: BreadcrumbItem[] = [
    {
        title: 'Add User',
        href: users().url,
    },
];

const props = defineProps<{
    //divisions:Array<any>;
    user?: Record<string, any> | null;
}>();

// Inertia form
const form = useForm({
  name: props.user?.name || '',
  email: props.user?.email || '',
  phone: props.user?.phone || '',
  user_type: props.user?.user_type || '',
  status: props.user?.status || '',
  address: props.user?.address || '',
  password: '',
  password_confirmation: '',
  photo: null,
});


// Handle file upload
function handlePhoto(event: Event) {
  const target = event.target as HTMLInputElement;
  if (target.files && target.files[0]) {
    form.photo = target.files[0];
  }
}

// Submit form with forceFormData
function submit() {
    form.post('/user/store', {
        forceFormData: true,
        onSuccess: () => {
            form.reset('photo');
            toast.success("User created successfully", { position: "top-right" });
        }
    });
}


</script>

<template>
    <Head title="Add User"/>
    <AppLayout :breadcrumbs="breadcrumbs">
        <!-- <AuthBase title="Create an account" description="Enter your details below to create your account"> -->
        <div class="flex h-full flex-1 flex-col gap-4 overflow-x-auto rounded-xl p-4">
            <Link :href="users()" class="text-end"><button class="px-5 py-2 bg-red-600 text-white rounded-lg shadow hover:bg-blue-900">Back</button></Link>
            <div class="overflow-x-auto rounded-xl border border-gray-200 bg-blue-30 shadow-sm p-6">
                 <Form
                    :form="form"
                    @submit.prevent="submit"
                    v-slot="{ errors, processing }"
                    class="space-y-6"
                    enctype="multipart/form-data"
                >
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                        <!-- Name -->
                        <div class="grid gap-2">
                            <Label for="name" class="text-indigo-900 font-medium">Name <span class="text-red-500">*</span></Label>
                            <Input id="name" type="text" required autofocus autocomplete="name"
                                v-model="form.name" class="bg-color border border-indigo-200 text-gray-900 placeholder-gray-400" placeholder="Full name" />
                            <InputError :message="errors.name" />
                        </div>

                        <!-- Email -->
                        <div class="grid gap-2">
                            <Label for="email" class="text-indigo-900 font-medium">Email <span class="text-red-500">*</span></Label>
                            <Input id="email" type="email" required autocomplete="email"
                                v-model="form.email" class="bg-color border border-indigo-200 text-gray-900 placeholder-gray-400" placeholder="email@example.com" />
                            <InputError :message="errors.email" />
                        </div>

                        <!-- Phone -->
                        <div class="grid gap-2">
                            <Label for="phone" class="text-indigo-900 font-medium">Phone <span class="text-red-500">*</span></Label>
                            <Input id="phone" type="text" required autocomplete="phone"
                                v-model="form.phone" class="bg-color border border-indigo-200 text-gray-900 placeholder-gray-400" placeholder="Phone No" />
                            <InputError :message="errors.phone" />
                        </div>

                        <!-- Division -->
                        <div class="grid gap-2">
                            <Label for="division" class="text-indigo-900 font-medium">User Type <span class="text-red-500">*</span></Label>
                            <select id="division" v-model="form.user_type"  required
                                class="bg-color border border-indigo-200 placeholder-gray-400 text-gray-900 focus:border-indigo-500 focus:ring-indigo-500 rounded-md shadow-sm py-2 px-3">
                                <option value="">-- Select Type --</option>
                                <option  :value="1">Super Admin</option>
                                <option  :value="2">Admin</option>
                            </select>
                            <InputError :message="errors.user_type" />
                        </div>

                        <!-- Password -->
                        <div class="grid gap-2">
                            <Label for="password" class="text-indigo-900 font-medium">Password <span class="text-red-500">*</span></Label>
                            <Input
                                id="password"
                                type="password"
                                v-model="form.password"
                                class="bg-color border border-indigo-200 text-gray-900 placeholder-gray-400"
                                placeholder="********"
                                required
                                autocomplete="new-password"
                            />
                            <InputError :message="errors.password" />
                        </div>

                        <!-- Confirm Password -->
                        <div class="grid gap-2">
                            <Label for="password_confirmation" class="text-indigo-900 font-medium">Confirm Password <span class="text-red-500">*</span></Label>
                            <Input
                                id="password_confirmation"
                                type="password"
                                v-model="form.password_confirmation"
                                class="bg-color border border-indigo-200 text-gray-900 placeholder-gray-400"
                                placeholder="********"
                                required
                                autocomplete="new-password"
                            />
                            <InputError :message="errors.password_confirmation" />
                        </div>

                    </div>

                        <!-- Address (full width) -->
                        <div class="grid gap-2">
                            <Label for="address" class="text-indigo-900 font-medium">Address <span class="text-red-500">*</span></Label>
                            <textarea id="address" v-model="form.address" required
                                placeholder="Enter full address"
                                class="border border-indigo-200 text-gray-900 placeholder-gray-400 focus:border-indigo-500 focus:ring-indigo-500 rounded-md shadow-sm py-2 px-3 h-24 resize-y">
                            </textarea>
                            <InputError :message="errors.address" />
                        </div>

                        <!-- Photo (full width) -->
                        <div class="grid gap-2">
                            <Label for="photo" class="text-indigo-900 font-medium">Photo</Label>
                            <Input id="photo" type="file" @change="handlePhoto" class="border border-indigo-200 text-gray-900 placeholder-indigo-900" />
                            <InputError :message="errors.photo" />
                            <!-- Show current photo if exists
                            <div v-if="props.member?.photo">
                                <img :src="`/storage/${props.member.photo}`" alt="Current Photo"
                                    class="h-24 w-24 rounded-full object-cover border" />
                            </div> -->
                        </div>

                    <!-- Submit Button -->
                    <Button type="submit" class="mt-4 w-full md:w-auto px-6 bg-blue-900 text-white text-base font-semibold hover:bg-blue-500" :disabled="processing">
                        <LoaderCircle v-if="processing" class="h-4 w-4 animate-spin inline-block mr-2" />
                        Save
                    </Button>
                </Form>
            </div>
        </div>
    <!-- </AuthBase> -->
    </AppLayout>
</template>


