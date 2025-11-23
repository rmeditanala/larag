<script setup lang="ts">
import { Head } from '@inertiajs/vue3'
import AuthenticatedLayout from '@/layouts/AuthenticatedLayout.vue'

interface Document {
  id: number
  title: string
  filename: string
  status: string
  created_at: string
}

const props = defineProps<{
  documents: Document[]
}>()

console.log('Documents component loaded:', props.documents?.length || 0, 'documents')
</script>

<template>
  <Head title="Documents" />

  <AuthenticatedLayout>
    <div class="container mx-auto px-4 py-8">
      <h1 class="text-3xl font-bold text-gray-900 mb-4">Documents</h1>

      <div v-if="!documents || documents.length === 0">
        <p>No documents uploaded yet.</p>
      </div>

      <div v-else>
        <p>{{ documents.length }} documents found</p>
        <ul>
          <li v-for="doc in documents" :key="doc.id">
            {{ doc.title }} ({{ doc.status }})
          </li>
        </ul>
      </div>
    </div>
  </AuthenticatedLayout>
</template>