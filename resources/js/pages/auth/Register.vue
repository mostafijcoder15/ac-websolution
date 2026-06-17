<script setup lang="ts">
import InputError from '@/components/InputError.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
// import AuthBase from '@/layouts/AuthLayout.vue';
import { Form, Head, useForm, Link} from '@inertiajs/vue3';
import { LoaderCircle } from 'lucide-vue-next';

import { ref, onMounted } from 'vue';
import axios from 'axios';
import AppLayout from '@/frontend/layouts/AppLayout.vue';
import { toast } from 'vue3-toastify'

const props = defineProps<{
    divisions:Array<any>;
    member?: Record<string, any> | null;
    // captchaUrl: string;
}>();

const captchaQuestion = ref('')
//const captchaAnswer = ref('')

// Inertia form
const form = useForm({
  name: props.member?.name || '',
  email: props.member?.email || '',
  phone: props.member?.phone || '',
  division_id: props.member?.division_id || '',
  district_id: props.member?.district_id || '',
  thana_id: props.member?.thana_id || '',
  address: props.member?.address || '',
  photo: null,
  captcha_answer: '',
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
    //form.captcha_answer = captchaAnswer.value; // sync before submit
    form.post('/members/store', {
        forceFormData: true,
        onSuccess: () => {
            form.reset('photo', 'captcha_answer')
            loadCaptcha();
            toast.success("Successfully saved. Please wait for approval.", { position: "top-right" });
        },
        onError: () => {
            form.reset('captcha_answer')
            loadCaptcha();
        }
    });
}

// Dropdown options
const districts = ref<any[]>([]);
const thanas = ref<any[]>([]);
const isLoadingDistricts = ref(false);
const isLoadingThanas = ref(false);
// const captchaSrc = ref<string>('');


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
    } catch (error) {
        console.error('Error fetching thanas:', error);
        alert('Failed to load thanas. Please try again.');
    } finally {
        isLoadingThanas.value = false;
    }
}



// Fetch captcha
// Load captcha from backend
const loadCaptcha = async () => {
  try {
    const res = await axios.get('/captcha/generate')
    captchaQuestion.value = res.data.question
    form.captcha_answer = '' // clear previous answer
  } catch (error) {
    console.error('Captcha load failed:', error)
  }
}


// Load saved data if editing
onMounted(() => {
    if (form.division_id) {
        onDivisionChange().then(() => {
            if (form.district_id) {
                onDistrictChange();
            }
        });
    }

    loadCaptcha();
});
</script>

<template>
    <AppLayout>
        <div title="Create an account" description="Enter your details below to create your account">
            <Head title="Register" />

            <div class="flex flex-col items-center min-h-screen w-full p-4 sm:p-6">
                <!-- Top bar -->
                <div class="w-full max-w-4xl flex justify-end mb-4">
                    <Link :href="`/`">
                        <button
                            class="px-4 py-2 sm:px-6 bg-red-600 text-white text-sm sm:text-base font-medium rounded-lg shadow hover:bg-red-700 transition duration-200">
                            Back
                        </button>
                    </Link>
                </div>

                <!-- Form card -->
                <div
                    class="w-full max-w-4xl rounded-2xl border border-red-200 bg-white shadow-lg p-4 sm:p-8 overflow-hidden">
                    <h2
                        class="text-xl sm:text-2xl font-semibold text-green-800 text-center bg-gray-200 border-gray-300 py-2 sm:py-3 rounded-t-xl shadow-sm border-l-4 border-red-500 mb-5">
                        Create New Account
                    </h2>

                    <Form :form="form" @submit.prevent="submit" class="grid gap-6" enctype="multipart/form-data">

                        <!-- Name + Email -->
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4 sm:gap-6 mt-2 sm:mt-5">
                            <div class="grid gap-2">
                                <Label for="name" class="text-gray-700 font-medium">Name <span class="text-red-400">*</span></Label>
                                <Input id="name" type="text" required autofocus autocomplete="name"
                                    v-model="form.name" placeholder="Full name"
                                    class="rounded-lg border-gray-300 focus:border-red-500 focus:ring-red-500 text-black w-full bg-white" />
                                <InputError :message="form.errors.name" />
                            </div>

                            <div class="grid gap-2">
                                <Label for="email" class="text-gray-700 font-medium">Email</Label>
                                <Input id="email" type="email" autocomplete="email"
                                    v-model="form.email" placeholder="email@example.com"
                                    class="rounded-lg border-gray-300 focus:border-red-500 focus:ring-red-500 text-black w-full bg-white" />
                                <InputError :message="form.errors.email" />
                            </div>
                        </div>

                        <!-- Phone + Division -->
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4 sm:gap-6">
                            <div class="grid gap-2">
                                <Label for="phone" class="text-gray-700 font-medium">Phone <span class="text-red-400">*</span></Label>
                                <Input id="phone" type="text" required autocomplete="phone"
                                    v-model="form.phone" placeholder="Phone No"
                                    class="rounded-lg border-gray-300 focus:border-red-500 focus:ring-red-500 text-black w-full bg-white"/>
                                <InputError :message="form.errors.phone" />
                            </div>

                            <div class="grid gap-2">
                                <Label for="division" class="text-gray-700 font-medium">Division <span class="text-red-400">*</span></Label>
                                <select id="division" v-model="form.division_id" @change="onDivisionChange" required
                                    class="rounded-lg border border-gray-300 focus:border-red-500 focus:ring-red-500 py-2 px-3 bg-white text-black w-full">
                                    <option value="">-- Select Division --</option>
                                    <option v-for="division in props.divisions" :key="division.id" :value="division.id">
                                        {{ division.name }}
                                    </option>
                                </select>
                                <InputError :message="form.errors.division_id" />
                            </div>
                        </div>

                        <!-- District + Thana -->
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4 sm:gap-6">
                            <div class="grid gap-2">
                                <Label for="district" class="text-gray-700 font-medium">District <span class="text-red-400">*</span></Label>
                                <select id="district" v-model="form.district_id" @change="onDistrictChange" required
                                    class="rounded-lg border border-gray-300 focus:border-red-500 focus:ring-red-500 py-2 px-3 bg-white text-black w-full">
                                    <option value="">-- Select District --</option>
                                    <option v-for="district in districts" :key="district.id" :value="district.id">
                                        {{ district.name }}
                                    </option>
                                </select>
                                <InputError :message="form.errors.district_id" />
                            </div>

                            <div class="grid gap-2">
                                <Label for="thana" class="text-gray-700 font-medium">Thana <span class="text-red-400">*</span></Label>
                                <select id="thana" v-model="form.thana_id" required
                                    class="rounded-lg border border-gray-300 focus:border-red-500 focus:ring-red-500 py-2 px-3 bg-white text-black w-full">
                                    <option value="">-- Select Thana --</option>
                                    <option v-for="thana in thanas" :key="thana.id" :value="thana.id">{{ thana.name }}</option>
                                </select>
                                <InputError :message="form.errors.thana_id" />
                            </div>
                        </div>

                        <!-- Address -->
                        <div class="grid gap-2">
                            <Label for="address" class="text-gray-700 font-medium">Address <span class="text-red-400">*</span></Label>
                            <textarea id="address" v-model="form.address" required
                                placeholder="Enter full address"
                                class="rounded-lg border border-gray-300 focus:border-red-500 focus:ring-red-500 py-2 px-3 h-24 sm:h-28 resize-y bg-white text-black w-full">
                            </textarea>
                            <InputError :message="form.errors.address" />
                        </div>

                        <!-- Photo -->
                        <div class="grid gap-2">
                            <Label for="photo" class="text-gray-700 font-medium">Photo <span class="text-red-400">*</span></Label>
                            <Input id="photo" type="file" required @change="handlePhoto"
                                class="rounded-lg border border-gray-300 focus:border-red-500 focus:ring-red-500 py-2 px-3 bg-white text-black w-full" />
                            <InputError :message="form.errors.photo" />
                        </div>

                        <!-- Captcha -->

                        <div class="grid gap-2">
                            <Label class="text-gray-700 font-medium">
                                Solve Captcha<span class="text-red-400">*</span>
                            </Label>

                            <div class="flex flex-wrap items-center gap-2 mt-1">
                                <span
                                class="inline-flex items-center justify-center px-3 py-2 bg-gray-100 rounded-md text-base font-semibold text-black whitespace-nowrap"
                                >
                                {{ captchaQuestion }}
                                </span>

                                <input
                                v-model="form.captcha_answer"
                                type="number"
                                name="captcha_answer"
                                placeholder="Your answer" min="0"
                                class="border rounded-md px-3 py-2 focus:ring focus:ring-indigo-300 text-black w-28 sm:w-auto"
                                />

                                <button
                                type="button"
                                @click="loadCaptcha"
                                class="px-3 py-2 bg-indigo-500 text-white rounded-md hover:bg-indigo-600"
                                >
                                ↻
                                </button>
                            </div>

                            <InputError :message="form.errors.captcha_answer" />
                            </div>


                        <!-- Submit Buttons -->
                        <div class="flex flex-col sm:flex-row justify-end items-center sm:space-x-4 mt-6">
                            <Link :href="`/`" class="w-full sm:w-auto mb-2 sm:mb-0">
                                <button
                                    class="w-full sm:w-auto px-6 py-2 bg-red-600 text-white font-semibold rounded-lg shadow hover:bg-red-700 transition duration-200">
                                    Back
                                </button>
                            </Link>

                            <Button type="submit"
                                class="w-full sm:w-auto px-8 py-2 text-base sm:text-lg font-semibold bg-green-600 text-white rounded-xl shadow hover:bg-green-700 transition duration-200"
                                :disabled="processing">
                                <LoaderCircle v-if="processing" class="h-5 w-5 animate-spin" />
                                <span v-else>Create Account</span>
                            </Button>
                        </div>
                    </Form>
                </div>
            </div>
        </div>
    </AppLayout>
</template>

