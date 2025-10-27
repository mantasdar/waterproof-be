<template>
  <div>
    <div class="min-h-screen bg-gray-100 py-6 flex flex-col justify-center sm:py-12">
      <div class="relative py-3 sm:max-w-xl sm:mx-auto">
        <div class="relative px-4 py-10 bg-white shadow-lg sm:rounded-3xl sm:p-20">
          <div class="max-w-md mx-auto">
            <div class="divide-y divide-gray-200">
              <div class="py-8 text-base leading-6 space-y-4 text-gray-700 sm:text-lg sm:leading-7">
                <h1 class="text-3xl font-bold text-gray-900 mb-4">
                  Welcome to Laravel + Vue 3 + Vite
                </h1>
                <p>You're running:</p>
                <ul class="list-disc space-y-2 ml-5">
                  <li>Laravel 12 (latest)</li>
                  <li>Vue.js 3</li>
                  <li>Vite (Fast Build Tool)</li>
                  <li>Tailwind CSS</li>
                </ul>
                <div class="pt-6">
                  <button
                    @click="count++"
                    class="bg-blue-500 hover:bg-blue-700 text-white font-bold py-2 px-4 rounded"
                  >
                    Count is: {{ count }}
                  </button>
                </div>
              </div>
            </div>
          </div>
        </div>
      </div>
    </div>
  </div>
</template>

<script setup>
import { ref } from 'vue';

const count = ref(0);
</script>

<style scoped>
/* Add any component-specific styles here */
</style>
