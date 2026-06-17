<script setup lang="ts">
defineProps<{
  show: boolean
  title?: string
  loading?: boolean
}>()

const emit = defineEmits(['close'])
</script>

<template>
  <transition name="fade">
    <div v-if="show" class="fixed inset-0 z-50">

      <!-- ✅ FULL PAGE OVERLAY -->
      <div
        class="fixed inset-0 bg-black/10 backdrop-blur-[1px]"
        @click="emit('close')"
      ></div>

      <!-- ✅ MODAL CONTAINER (top menu নিচে + left offset) -->
      <div
        class="relative flex justify-start"
        style="top:50px; left:25%;"
      >
        <div
          class="mt-4 w-full max-w-[50rem] rounded-xl bg-white shadow-lg"
        >

          <!-- Header -->
          <div class="flex items-center justify-between bg-gray-600 border-b px-4 py-2">
            <h3 class="text-white text-lg font-semibold">{{ title }}</h3>
            <button
              @click="emit('close')"
              class="text-white hover:text-red-400 text-xl"
            >
              ✕
            </button>
          </div>

          <!-- Body -->
          <div class="p-6">
            <div v-if="loading" class="flex justify-center py-6">
              <div class="loader h-10 w-10 rounded-full border-4 border-gray-200"></div>
            </div>
            <slot v-else />
          </div>

        </div>
      </div>

    </div>
  </transition>
</template>

<style scoped>
.fade-enter-active,
.fade-leave-active {
  transition: opacity 0.2s;
}
.fade-enter-from,
.fade-leave-to {
  opacity: 0;
}

.loader {
  border-top-color: #3490dc;
  animation: spin 1s linear infinite;
}
@keyframes spin {
  to {
    transform: rotate(360deg);
  }
}
</style>
