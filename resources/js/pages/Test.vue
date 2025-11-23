<script setup lang="ts">
import { Head } from '@inertiajs/vue3'
import AuthenticatedLayout from '@/layouts/AuthenticatedLayout.vue'

const props = defineProps<{
  message: string
}>()

console.log('Test component loaded:', props.message)
</script>

<template>
  <Head title="Test" />

  <AuthenticatedLayout>
    <div class="container mx-auto px-4 py-8">
      <h1 class="text-3xl font-bold text-gray-900 mb-4">Test Page</h1>
      <p class="text-lg">{{ message }}</p>
      <p class="text-sm text-gray-600 mt-4">If you can see this, everything is working!</p>
    </div>
  </AuthenticatedLayout>
</template>