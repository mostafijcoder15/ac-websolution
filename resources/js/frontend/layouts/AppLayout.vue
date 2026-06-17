<template>
  <div>
    <!-- Navbar -->
    <nav class="bg-white shadow-md fixed top-0 left-0 right-0 z-50">
      <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <div class="flex justify-between h-16 items-center">
          <!-- Logo -->
          <div class="flex items-center">
            <img src="/img/bsa_logo.jpeg" alt="Logo" class="w-18 h-16 object-contain" />
          </div>

          <!-- Desktop Menu -->
          <div class="hidden md:flex items-center space-x-6 text-gray-700 font-medium">
            <Link href="/" class="hover:text-blue-500">Home</Link>
            <a href="#" class="hover:text-blue-500">Contact</a>
            <Link href="#" class="hover:text-blue-500">About</Link>
            <Link :href="register()" class="hover:text-blue-500">Register</Link>

            <!-- Search Icon / Box -->
            <div class="relative flex items-center">
              <button
                v-if="!isSearchOpen"
                @click="toggleSearch"
                class="p-2 rounded-full hover:bg-gray-100 focus:outline-none"
              >
                🔍
              </button>

              <transition name="fade">
                <div v-if="isSearchOpen" class="flex items-center space-x-2">
                  <input
                    v-model="searchText"
                    type="text"
                    placeholder="Membership No.."
                    class="px-3 py-1 text-sm border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-400 w-40"
                    autofocus
                    @keyup.enter="performSearch"
                  />
                  <button
                    @click="performSearch"
                    class="p-1 text-gray-600 hover:text-blue-600 focus:outline-none cursor-pointer"
                  >
                    <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                      <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-4.35-4.35M9 17a8 8 0 100-16 8 8 0 000 16z" />
                    </svg>
                  </button>
                  <button @click="cancelSearch" class="text-gray-500 hover:text-red-600">
                    ❌
                  </button>
                </div>
              </transition>
            </div>
          </div>

          <!-- Mobile Menu Button -->
          <div class="md:hidden">
            <button
              @click="toggleMobileMenu"
              class="p-2 rounded-md text-gray-700 hover:bg-gray-100 focus:outline-none"
            >
              <svg
                v-if="!isMobileMenuOpen"
                xmlns="http://www.w3.org/2000/svg"
                class="h-6 w-6"
                fill="none"
                viewBox="0 0 24 24"
                stroke="currentColor"
              >
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                  d="M4 6h16M4 12h16M4 18h16" />
              </svg>
              <svg
                v-else
                xmlns="http://www.w3.org/2000/svg"
                class="h-6 w-6"
                fill="none"
                viewBox="0 0 24 24"
                stroke="currentColor"
              >
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                  d="M6 18L18 6M6 6l12 12" />
              </svg>
            </button>
          </div>
        </div>
      </div>
    </nav>

    <!-- Mobile Side Menu -->
    <transition name="slide">
      <div
        v-if="isMobileMenuOpen"
        class="fixed inset-0 bg-black bg-opacity-40 z-40"
        @click.self="toggleMobileMenu"
      >
        <div
          class="absolute top-0 left-0 w-64 bg-white h-full shadow-md p-6 space-y-6 text-gray-700 font-medium"
        >
          <div class="flex justify-between items-center mb-4">
            <img src="/img/bsa_logo.jpeg" alt="Logo" class="w-14 h-12 object-contain" />
            <button @click="toggleMobileMenu" class="text-gray-500 hover:text-red-600">
              ❌
            </button>
          </div>

          <Link href="/" class="block hover:text-blue-500" @click="toggleMobileMenu">Home</Link>
          <a href="#" class="block hover:text-blue-500" @click="toggleMobileMenu">Contact</a>
          <Link href="#" class="block hover:text-blue-500" @click="toggleMobileMenu">About</Link>
          <Link :href="register()" class="block hover:text-blue-500" @click="toggleMobileMenu">Register</Link>
        </div>
      </div>
    </transition>

    <!-- Main Content -->
    <main class="pt-24 px-4 bg-white">
      <slot></slot>
    </main>
  </div>
</template>

<script setup lang="ts">
import { ref, watch } from "vue";
import { register } from '@/routes';
import { Link , router, usePage} from '@inertiajs/vue3';
import { toast } from 'vue3-toastify'

const page = usePage()

watch(
  () => page.props.flash,
  (flash) => {
    if (flash?.success) {
      toast.success(flash.success, { position: "top-right" })
    }
    if (flash?.error) {
      toast.error(flash.error, { position: "top-right" })
    }
  },
  { deep: true, immediate: true }
)

const isSearchOpen = ref(false);
const isMobileMenuOpen = ref(false);
const searchText = ref("");

// function toggleSearch() {
//   isSearchOpen.value = true;
// }

const toggleSearch = () => {
  isSearchOpen.value = !isSearchOpen.value;
};

function cancelSearch() {
  searchText.value = "";
  isSearchOpen.value = false;
}

const toggleMobileMenu = () => {
  isMobileMenuOpen.value = !isMobileMenuOpen.value;
};

function performSearch() {
  if (!searchText.value) {
    toast.warning("Please enter a membership number");
    return;
  }

  router.get(
    '/members/search',
    { membership_no: searchText.value },
    { preserveScroll: true }
  );
}

</script>

<style scoped>
.fade-enter-active,
.fade-leave-active {
  transition: all 0.2s ease;
}
.fade-enter-from,
.fade-leave-to {
  opacity: 0;
  transform: scale(0.95);
}

.slide-enter-active {
  transition: transform 0.3s ease;
}
.slide-enter-from {
  transform: translateX(-100%);
}
.slide-leave-active {
  transition: transform 0.3s ease;
}
.slide-leave-to {
  transform: translateX(-100%);
}
</style>
