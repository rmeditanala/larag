<script setup lang="ts">
import { ref, onMounted } from 'vue'
import { router, Head } from '@inertiajs/vue3'
import axios from 'axios'
import AuthenticatedLayout from '@/layouts/AuthenticatedLayout.vue'

// Create axios instance with proper configuration
const api = axios.create({
    baseURL: window.location.origin,
    headers: {
        'X-Requested-With': 'XMLHttpRequest',
        'Accept': 'application/json',
        'Content-Type': 'application/json',
    },
    withCredentials: true,
    withXSRFToken: true,
})

interface Document {
  id: number
  title: string
  filename: string
  mime_type: string
  size: number
  status: 'uploading' | 'processing' | 'completed' | 'failed'
  created_at: string
  tags: string[]
  formatted_size?: string
}

const props = defineProps<{
  documents: Document[]
}>()

const documents = ref<Document[]>(props.documents || [])
const showDialog = ref(false)
const uploading = ref(false)
const uploadProgress = ref(0)

const formData = ref({
  file: null as File | null,
  title: '',
})

const handleFileChange = (event: Event) => {
  const target = event.target as HTMLInputElement
  if (target.files && target.files[0]) {
    const file = target.files[0]
    formData.value.file = file

    // Auto-fill title from filename if empty
    if (!formData.value.title) {
      formData.value.title = file.name.replace(/\.[^/.]+$/, '')
    }
  }
}

const uploadDocument = async () => {
  if (!formData.value.file || !formData.value.title) return

  uploading.value = true
  uploadProgress.value = 0

  const uploadFormData = new FormData()
  uploadFormData.append('file', formData.value.file)
  uploadFormData.append('title', formData.value.title)

  try {
    const response = await api.post('/documents', uploadFormData, {
      headers: {
        'Content-Type': 'multipart/form-data',
      }
    })

    if (response.data && response.data.document) {
      // Add formatted_size to the document if not present
      if (!response.data.document.formatted_size) {
        const bytes = response.data.document.size
        const units = ['B', 'KB', 'MB', 'GB']
        let size = bytes
        let unitIndex = 0

        while (size > 1024 && unitIndex < units.length - 1) {
          size /= 1024
          unitIndex++
        }

        response.data.document.formatted_size = Math.round(size) + ' ' + units[unitIndex]
      }

      documents.value.unshift(response.data.document)

      // Reset form
      formData.value = {
        file: null,
        title: '',
      }
      showDialog.value = false

      // Poll for status updates
      pollDocumentStatus(response.data.document.id)

      console.log('Document uploaded successfully:', response.data.document)
    }
  } catch (error) {
    console.error('Upload error:', error)
    alert('Failed to upload document. Please try again.')
  } finally {
    uploading.value = false
    uploadProgress.value = 0
  }
}

const pollDocumentStatus = async (documentId: number) => {
  const poll = async () => {
    try {
      const response = await api.get(`/documents/${documentId}/status`)
      const status = response.data

      const docIndex = documents.value.findIndex(d => d.id === documentId)
      if (docIndex !== -1) {
        documents.value[docIndex] = { ...documents.value[docIndex], ...status }
      }

      if (status.status === 'processing') {
        setTimeout(poll, 2000) // Poll every 2 seconds
      }
    } catch (error) {
      console.error('Status poll error:', error)
    }
  }

  setTimeout(poll, 1000) // Start polling after 1 second
}

const deleteDocument = async (id: number) => {
  if (confirm('Are you sure you want to delete this document?')) {
    try {
      await router.delete(`/documents/${id}`)
      documents.value = documents.value.filter(d => d.id !== id)
      console.log('Document deleted:', id)
    } catch (error) {
      console.error('Delete error:', error)
      alert('Failed to delete document.')
    }
  }
}

const formatDate = (dateString: string) => {
  return new Date(dateString).toLocaleDateString()
}

const formatSize = (bytes: number): string => {
  const units = ['B', 'KB', 'MB', 'GB']
  let size = bytes
  let unitIndex = 0

  while (size > 1024 && unitIndex < units.length - 1) {
    size /= 1024
    unitIndex++
  }

  return Math.round(size) + ' ' + units[unitIndex]
}

const getStatusIcon = (status: string) => {
  switch (status) {
    case 'completed': return '✅'
    case 'processing': return '⏳'
    case 'uploading': return '📤'
    case 'failed': return '❌'
    default: return '📄'
  }
}

const getStatusColor = (status: string) => {
  switch (status) {
    case 'completed': return 'text-green-600'
    case 'processing': return 'text-blue-600'
    case 'uploading': return 'text-yellow-600'
    case 'failed': return 'text-red-600'
    default: return 'text-gray-600'
  }
}

console.log('Documents component loaded:', documents.value.length, 'documents')
</script>

<template>
  <Head title="Documents" />

  <AuthenticatedLayout>
    <div class="container mx-auto px-4 py-8">
      <!-- Header -->
      <div class="flex justify-between items-center mb-8">
        <div>
          <h1 class="text-3xl font-bold text-gray-900">Documents</h1>
          <p class="text-gray-600 mt-2">Upload and manage your knowledge base documents</p>
        </div>
        <button
          @click="showDialog = true"
          class="bg-blue-600 text-white px-6 py-3 rounded-lg hover:bg-blue-700 transition-colors font-medium"
        >
          📄 Upload Document
        </button>
      </div>

      <!-- Upload Dialog -->
      <div v-if="showDialog" class="fixed inset-0 bg-black bg-opacity-50 flex items-center justify-center z-50">
        <div class="bg-white rounded-lg p-6 max-w-md w-full mx-4">
          <h2 class="text-xl font-semibold mb-4">Upload Document</h2>
          <p class="text-gray-600 mb-6">Upload a document to add it to your knowledge base. Supported formats: TXT, HTML, MD, PDF, DOCX</p>

          <div class="space-y-4">
            <div>
              <label class="block text-sm font-medium text-gray-700 mb-2">File</label>
              <input
                type="file"
                accept=".txt,.html,.md,.pdf,.docx"
                @change="handleFileChange"
                :disabled="uploading"
                class="w-full border border-gray-300 rounded-lg p-3 focus:ring-2 focus:ring-blue-500 focus:border-transparent"
              />
            </div>

            <div>
              <label class="block text-sm font-medium text-gray-700 mb-2">Title</label>
              <input
                type="text"
                v-model="formData.title"
                placeholder="Document title"
                :disabled="uploading"
                class="w-full border border-gray-300 rounded-lg p-3 focus:ring-2 focus:ring-blue-500 focus:border-transparent"
              />
            </div>

            <div v-if="uploading" class="bg-blue-50 p-4 rounded-lg">
              <div class="flex items-center justify-between mb-2">
                <span class="text-sm font-medium text-blue-900">Uploading...</span>
                <span class="text-sm text-blue-700">{{ uploadProgress }}%</span>
              </div>
              <div class="w-full bg-blue-200 rounded-full h-2">
                <div
                  class="bg-blue-600 h-2 rounded-full transition-all duration-300"
                  :style="{width: uploadProgress + '%'}"
                ></div>
              </div>
            </div>
          </div>

          <div class="flex justify-end gap-3 mt-6">
            <button
              @click="showDialog = false"
              :disabled="uploading"
              class="px-4 py-2 border border-gray-300 rounded-lg hover:bg-gray-50 transition-colors"
            >
              Cancel
            </button>
            <button
              @click="uploadDocument"
              :disabled="!formData.file || !formData.title || uploading"
              class="px-4 py-2 bg-blue-600 text-white rounded-lg hover:bg-blue-700 disabled:bg-gray-400 transition-colors"
            >
              {{ uploading ? 'Uploading...' : 'Upload' }}
            </button>
          </div>
        </div>
      </div>

      <!-- Empty State -->
      <div v-if="!documents || documents.length === 0" class="text-center py-16">
        <div class="text-gray-400 text-8xl mb-6">📂</div>
        <h3 class="text-2xl font-semibold text-gray-900 mb-3">No documents uploaded yet</h3>
        <p class="text-gray-600 mb-8 max-w-md mx-auto">
          Upload your first document to start building your knowledge base for AI-powered conversations.
        </p>
        <button
          @click="showDialog = true"
          class="bg-blue-600 text-white px-6 py-3 rounded-lg hover:bg-blue-700 transition-colors font-medium"
        >
          Upload Your First Document
        </button>
      </div>

      <!-- Documents List -->
      <div v-else class="space-y-4">
        <div class="flex items-center justify-between mb-6">
          <h2 class="text-lg font-medium text-gray-900">{{ documents.length }} Documents</h2>
          <p class="text-sm text-gray-500">Click on a document to view details</p>
        </div>

        <div
          v-for="document in documents"
          :key="document.id"
          class="bg-white border border-gray-200 rounded-lg p-6 hover:shadow-lg transition-shadow"
        >
          <div class="flex justify-between items-start">
            <div class="flex items-start gap-4 flex-1">
              <!-- Status Icon -->
              <div :class="['text-2xl flex-shrink-0', getStatusColor(document.status)]">
                {{ getStatusIcon(document.status) }}
              </div>

              <!-- Document Info -->
              <div class="flex-1 min-w-0">
                <h3 class="text-lg font-semibold text-gray-900 truncate">{{ document.title }}</h3>
                <p class="text-sm text-gray-600 mt-1">{{ document.filename }}</p>

                <div class="flex items-center gap-4 mt-3 text-sm">
                  <!-- Status Badge -->
                  <span
                    :class="[
                      'px-2 py-1 rounded-full text-xs font-medium',
                      document.status === 'completed' ? 'bg-green-100 text-green-800' :
                      document.status === 'processing' ? 'bg-blue-100 text-blue-800' :
                      document.status === 'uploading' ? 'bg-yellow-100 text-yellow-800' :
                      'bg-red-100 text-red-800'
                    ]"
                  >
                    {{ document.status }}
                  </span>

                  <!-- File Size -->
                  <span class="text-gray-500">
                    {{ document.formatted_size || formatSize(document.size) }}
                  </span>

                  <!-- Upload Date -->
                  <span class="text-gray-500">
                    {{ formatDate(document.created_at) }}
                  </span>
                </div>
              </div>
            </div>

            <!-- Actions -->
            <div class="flex gap-2 ml-4">
              <button
                @click="deleteDocument(document.id)"
                class="text-red-600 hover:text-red-700 transition-colors"
                title="Delete document"
              >
                🗑️
              </button>
            </div>
          </div>
        </div>
      </div>
    </div>
  </AuthenticatedLayout>
</template>