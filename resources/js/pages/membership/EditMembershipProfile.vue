<script setup lang="ts">
import AppLayout from '@/layouts/AppLayout.vue';
import InputError from '@/components/InputError.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Form, Head, useForm, Link } from '@inertiajs/vue3';
import { LoaderCircle } from 'lucide-vue-next';
import { type BreadcrumbItem } from '@/types';
import { membership } from '@/routes';
import {  ref, onMounted } from 'vue';
import axios from 'axios';
import { toast } from 'vue3-toastify'


const breadcrumbs: BreadcrumbItem[] = [
    {
        title: 'Edit Membership',
        href: membership().url,
    },
];

const props = defineProps<{
    divisions:Array<any>;
    member?: Record<string, any> | null;
}>();

// Inertia form
const form = useForm({
  name: props.member?.name || '',
  email: props.member?.email || '',
  phone: props.member?.phone || '',
  membership_no: props.member?.membership_no || '',
  division_id: props.member?.division_id || '',
  district_id: props.member?.district_id || '',
  thana_id: props.member?.thana_id || '',
  address: props.member?.address || '',
  photo: null,
});

// Handle file upload
function handlePhoto(event: Event) {
  const target = event.target as HTMLInputElement;
  if (target.files && target.files[0]) {
    form.photo = target.files[0];
  }
}


// Submit form
function submit() {
    // Create FormData manually for better control
    const formData = new FormData();
    formData.append('name', form.name);
    formData.append('email', form.email);
    formData.append('phone', form.phone);
    formData.append('membership_no', form.membership_no);
    formData.append('division_id', form.division_id);
    formData.append('district_id', form.district_id);
    formData.append('thana_id', form.thana_id);
    formData.append('address', form.address);

    if (form.photo) {
        formData.append('photo', form.photo);
    }

    // Add _method for PUT request
    formData.append('_method', 'PUT');

    // Use Inertia's post method with FormData
    form.post(`/membership/update/${props.member?.id}`, {
        data: formData,
        forceFormData: true,
        onSuccess: () => {
            form.reset();
            toast.success("Member updated successfully", { position: "top-right" });
        },
        onError: (errors) => {
            console.log('Errors:', errors);
        }
    });
}


// Dropdown options
const districts = ref<any[]>([]);
const thanas = ref<any[]>([]);
const isLoadingDistricts = ref(false);
const isLoadingThanas = ref(false);

async function onDivisionChange() {
    form.district_id = '';
    form.thana_id = '';
    districts.value = [];
    thanas.value = [];

    if (!form.division_id) return;

    isLoadingDistricts.value = true;
    try {
        const response = await axios.get(`/home/districts/${form.division_id}`);
        districts.value = response.data;

        if (props.member?.district_id) {
            form.district_id = props.member.district_id;
        }
    } catch (error) {
        console.error('Error fetching districts:', error);
        alert('Failed to load districts. Please try again.');
    } finally {
        isLoadingDistricts.value = false;
    }
}


async function onDistrictChange() {
    form.thana_id = '';
    thanas.value = [];

    if (!form.district_id) return;

    isLoadingThanas.value = true;
    try {
        const response = await axios.get(`/home/thanas/${form.district_id}`);
        thanas.value = response.data;

        if (props.member?.thana_id) {
            form.thana_id = props.member.thana_id;
        }
    } catch (error) {
        console.error('Error fetching thanas:', error);
        alert('Failed to load thanas. Please try again.');
    } finally {
        isLoadingThanas.value = false;
    }
}

onMounted(() => {
    if (form.division_id) {
        onDivisionChange().then(() => {
            if (form.district_id) {
                onDistrictChange();
            }
        });
    }
});


</script>

<template>
    <Head title="Edit Membership"/>
    <AppLayout :breadcrumbs="breadcrumbs">
        <!-- <AuthBase title="Create an account" description="Enter your details below to create your account"> -->
        <div class="flex h-full flex-1 flex-col gap-4 overflow-x-auto rounded-xl p-4">
            <Link :href="membership()" class="text-end"><button class="px-5 py-2 bg-red-600 text-white rounded-lg shadow hover:bg-gray-700">Back</button></Link>
            <div class="overflow-x-auto rounded-xl border border-red-200 bg-red-10 shadow-sm p-6">
                 <Form
                    :form="form"
                    @submit.prevent="submit"
                    class="space-y-6"
                    enctype="multipart/form-data"
                >
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                        <!-- Name -->
                        <div class="grid gap-2">
                            <Label for="name">Name</Label>
                            <Input id="name" type="text" required autofocus autocomplete="name"
                                v-model="form.name" placeholder="Full name" />
                            <InputError :message="form.errors.name" />
                        </div>

                        <!-- Email -->
                        <div class="grid gap-2">
                            <Label for="email">Email</Label>
                            <Input id="email" type="email" autocomplete="email"
                                v-model="form.email" placeholder="email@example.com" />
                            <InputError :message="form.errors.email" />
                        </div>

                        <!-- Phone -->
                        <div class="grid gap-2">
                            <Label for="membership_no">Membership No</Label>
                            <Input id="membership_no" type="text" required autocomplete="membership_no"
                                v-model="form.membership_no" placeholder="Membership No" />
                            <InputError :message="form.errors.membership_no" />
                        </div>

                        <!-- Phone -->
                        <div class="grid gap-2">
                            <Label for="phone">Phone</Label>
                            <Input id="phone" type="text" required autocomplete="phone"
                                v-model="form.phone" placeholder="Phone No" />
                            <InputError :message="form.errors.phone" />
                        </div>

                        <!-- Division -->
                        <div class="grid gap-2">
                            <Label for="division">Division</Label>
                            <select id="division" v-model="form.division_id" @change="onDivisionChange" required
                                class="border-gray-300 focus:border-indigo-500 focus:ring-indigo-500 rounded-md shadow-sm py-2 px-3">
                                <option value="">-- Select Division --</option>
                                <option v-for="division in props.divisions" :key="division.id" :value="division.id">
                                    {{ division.name }}
                                </option>
                            </select>
                            <InputError :message="form.errors.division_id" />
                        </div>

                        <!-- District -->
                        <div class="grid gap-2">
                            <Label for="district">District</Label>
                            <select id="district" v-model="form.district_id" @change="onDistrictChange" required
                                class="border-gray-300 focus:border-indigo-500 focus:ring-indigo-500 rounded-md shadow-sm py-2 px-3">
                                <option value="">-- Select District --</option>
                                <option v-for="district in districts" :key="district.id" :value="district.id">
                                    {{ district.name }}
                                </option>
                            </select>
                            <InputError :message="form.errors.district_id" />
                        </div>

                        <!-- Thana -->
                        <div class="grid gap-2">
                            <Label for="thana">Thana</Label>
                            <select id="thana" v-model="form.thana_id" required
                                class="border-gray-300 focus:border-indigo-500 focus:ring-indigo-500 rounded-md shadow-sm py-2 px-3">
                                <option value="">-- Select Thana --</option>
                                <option v-for="thana in thanas" :key="thana.id" :value="thana.id">
                                    {{ thana.name }}
                                </option>
                            </select>
                            <InputError :message="form.errors.thana_id" />
                        </div>
                    </div>

                    <!-- Address (full width) -->
                    <div class="grid gap-2">
                        <Label for="address">Address</Label>
                        <textarea id="address" v-model="form.address" required
                            placeholder="Enter full address"
                            class="border-gray-300 focus:border-indigo-500 focus:ring-indigo-500 rounded-md shadow-sm py-2 px-3 h-24 resize-y">
                        </textarea>
                        <InputError :message="form.errors.address" />
                    </div>

                    <!-- Photo (full width) -->
                    <div class="grid gap-2">
                        <Label for="photo">Photo</Label>
                        <Input id="photo" type="file" @change="handlePhoto"/>
                        <InputError :message="form.errors.photo" />
                        <!-- Show current photo if exists -->
                        <div v-if="props.member?.photo">
                            <img :src="`/storage/${props.member.photo}`" alt="Current Photo"
                                class="h-24 w-24 rounded-full object-cover border" />
                        </div>
                    </div>

                    <!-- Submit Button -->
                    <Button type="submit" class="mt-4 w-full md:w-auto px-6 bg-green-700 hover:bg-red-500" :disabled="processing">
                        <LoaderCircle v-if="form.processing" class="h-4 w-4 animate-spin inline-block mr-2" />
                        Update Account
                    </Button>
                </Form>
            </div>

        </div>

    <!-- </AuthBase> -->
    </AppLayout>
</template>
