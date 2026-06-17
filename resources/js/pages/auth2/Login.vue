<script setup lang="ts">
import AuthenticatedSessionController from '@/actions/App/Http/Controllers/Auth/AuthenticatedSessionController';
import InputError from '@/components/InputError.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Form, Head } from '@inertiajs/vue3';
import { LoaderCircle } from 'lucide-vue-next';
defineProps<{
    status?: string;
    canResetPassword: boolean;
}>();
</script>

<template>
    <Head title="Log in" />
  <div class="flex min-h-screen items-center justify-center bg-gradient-to-r from-blue-500 via-indigo-500 to-purple-500">
    <div class="w-full max-w-md bg-white/90 backdrop-blur-md rounded-2xl shadow-2xl p-8">
      <div class="text-center mb-6">
        <h1 class="text-3xl font-bold text-gray-800">Log in to your account 👋</h1>
        <p class="text-gray-500 mt-1">Enter your email and password below to log in</p>
      </div>

        <div
            v-if="status"
            class="mb-4 text-center text-sm font-medium text-green-600"
        >
            {{ status }}
        </div>


        <Form
            v-bind="AuthenticatedSessionController.store.form()"
            :reset-on-success="['password']"
            v-slot="{ errors, processing }"
            class="space-y-5"
        >
        <div>
          <Label class="block text-gray-700 font-medium mb-1">Email</Label>
          <Input
            type="email"
            name="email"
            placeholder="you@example.com"
            required
            class="w-full px-4 py-2 border border-gray-300 rounded-xl
           bg-white !bg-white text-black placeholder:text-gray-400
           focus:ring-2 focus:ring-indigo-400 focus:outline-none"

          />
          <InputError :message="errors.email" />
        </div>

        <div>
          <Label class="block text-gray-700 font-medium mb-1">Password</Label>
          <Input
            type="password"
            name="password"
            placeholder="••••••••"
            required
            class="w-full px-4 py-2 border border-gray-300 rounded-xl focus:ring-2 focus:ring-indigo-400 focus:outline-none"
            style="background-color: #ffffff !important; color: #000000;"
          />
           <InputError :message="errors.password" />
        </div>

        <Button
          type="submit"
          class="w-full bg-indigo-600 text-white font-semibold py-2 rounded-xl hover:bg-indigo-700 transition-colors duration-200"
          :disabled="processing"
          data-test="login-button"

        >
            <LoaderCircle
                v-if="processing"
                class="h-4 w-4 animate-spin"
            />
          Sign In
        </Button>
      </Form>
    </div>
  </div>
</template>



