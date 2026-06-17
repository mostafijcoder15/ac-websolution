<script setup lang="ts">
import AppLayout from '@/layouts/AppLayout.vue';
import InputError from '@/components/InputError.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Form, Head, useForm } from '@inertiajs/vue3';
import { LoaderCircle } from 'lucide-vue-next';
import { type BreadcrumbItem } from '@/types';
import { change_password } from '@/routes';
// import {  ref, onMounted } from 'vue';
// import axios from 'axios';
import { toast } from 'vue3-toastify'


const breadcrumbs: BreadcrumbItem[] = [
    {
        title: 'Change Password',
        href: change_password().url,
    },
];



// Inertia form
const form = useForm({
  password: '',
  password_confirmation: '',
});

// Submit form with forceFormData
function submit() {
    form.post('update-password', {
        onSuccess: () => {
            form.reset('password','password_confirmation');
            toast.success("User created successfully", { position: "top-right" });
        },
        onError: () => {
            //toast.error("Somthing wrong", { position: "top-right" });
        }
    });
}


</script>

<template>
    <Head title="Change Password"/>
    <AppLayout :breadcrumbs="breadcrumbs">
        <div class="flex h-full flex-1 flex-col gap-4 overflow-x-auto rounded-xl px-2 md:px-6 py-4">
            <div class="overflow-x-auto rounded-xl border border-gray-200 bg-blue-30 shadow-sm p-6">
                <Form
                    :form="form"
                    @submit.prevent="submit"
                    class="space-y-6"
                    enctype="multipart/form-data"
                >
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4 md:gap-6">
                        <!-- Password -->
                        <div class="grid gap-2">
                            <Label for="password" class="text-indigo-900 font-medium">New Password</Label>
                            <Input
                                id="password"
                                class="bg-color border border-indigo-200 text-gray-900 placeholder-gray-400"
                                type="password"
                                v-model="form.password"
                                placeholder="********"
                                required
                                autocomplete="new-password"
                            />
                            <InputError :message="form.errors.password" />
                        </div>

                        <!-- Confirm Password -->
                        <div class="grid gap-2">
                            <Label for="password_confirmation" class="text-indigo-900 font-medium">Confirm Password</Label>
                            <Input
                                id="password_confirmation"
                                class="bg-color border border-indigo-200 text-gray-900 placeholder-gray-400"
                                type="password"
                                v-model="form.password_confirmation"
                                placeholder="********"
                                required
                                autocomplete="new-password"
                            />
                            <InputError :message="form.errors.password_confirmation" />
                        </div>
                    </div>

                    <!-- Submit Button -->
                    <Button
                        type="submit"
                        class="mt-4 w-full md:w-auto px-6 bg-blue-900 text-white text-base font-semibold hover:bg-blue-500"
                        :disabled="form.processing"
                    >
                        <LoaderCircle v-if="form.processing" class="h-4 w-4 animate-spin inline-block mr-2" />
                        Update Password
                    </Button>
                </Form>
            </div>
        </div>
    </AppLayout>
</template>
