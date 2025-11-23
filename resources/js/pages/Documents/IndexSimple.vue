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
  formatted_size: string
}

const props = defineProps<{
  documents: Document[]
}>()

const documents = ref<Document[]>(props.documents)
const showDialog = ref(false)
const uploading = ref(false)
const uploadProgress = ref(0)
const supportedTypes = ref<any>({})

const formData = ref({
  file: null as File | null,
  title: '',
  tags: [] as string[]
})

const fetchSupportedTypes = async () => {
  try {
    const response = await api.get('/documents/supported-types')
    supportedTypes.value = response.data
  } catch (error) {
    console.error('Failed to fetch supported types:', error)
  }
}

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

  // Append tags as individual array items for Laravel
  formData.value.tags.forEach((tag, index) => {
    uploadFormData.append(`tags[${index}]`, tag)
  })

  try {
    const response = await api.post('/documents', uploadFormData, {
      headers: {
        'Content-Type': 'multipart/form-data',
      }
    })

    if (response.data) {
      documents.value.unshift(response.data.document)

      // Reset form
      formData.value = {
        file: null,
        title: '',
        tags: []
      }
      showDialog.value = false

      // Poll for status updates
      pollDocumentStatus(response.data.document.id)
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
    await router.delete(`/documents/${id}`)
    documents.value = documents.value.filter(d => d.id !== id)
  }
}

const formatDate = (dateString: string) => {
  return new Date(dateString).toLocaleDateString()
}

onMounted(() => {
  fetchSupportedTypes()
})
</script>

<template>
  <Head title="Documents" />

  <AuthenticatedLayout>
    <div class="container mx-auto px-4 py-8">
      <div class="flex justify-between items-center mb-8">
        <div>
          <h1 class="text-3xl font-bold text-gray-900">Documents</h1>
          <p class="text-gray-600 mt-2">Upload and manage your knowledge base documents</p>
        </div>
        <button
          @click="showDialog = true"
          class="bg-blue-600 text-white px-4 py-2 rounded hover:bg-blue-700"
        >
          Upload Document
        </button>
      </div>

      <!-- Upload Dialog -->
      <div v-if="showDialog" class="fixed inset-0 bg-black bg-opacity-50 flex items-center justify-center z-50">
        <div class="bg-white rounded-lg p-6 max-w-md w-full">
          <h2 class="text-xl font-semibold mb-4">Upload Document</h2>
          <p class="text-gray-600 mb-4">Supported formats: TXT, HTML, MD, PDF, DOCX</p>

          <div class="space-y-4">
            <div>
              <label class="block text-sm font-medium text-gray-700 mb-1">File</label>
              <input
                type="file"
                accept=".txt,.html,.md,.pdf,.docx"
                @change="handleFileChange"
                :disabled="uploading"
                class="w-full border rounded p-2"
              />
            </div>

            <div>
              <label class="block text-sm font-medium text-gray-700 mb-1">Title</label>
              <input
                type="text"
                v-model="formData.title"
                placeholder="Document title"
                :disabled="uploading"
                class="w-full border rounded p-2"
              />
            </div>

            <div v-if="uploading">
              <div class="text-sm text-gray-600">Uploading...</div>
              <div class="w-full bg-gray-200 rounded-full h-2">
                <div class="bg-blue-600 h-2 rounded-full" :style="{width: uploadProgress + '%'}"></div>
              </div>
            </div>
          </div>

          <div class="flex justify-end gap-2 mt-6">
            <button
              @click="showDialog = false"
              :disabled="uploading"
              class="px-4 py-2 border rounded hover:bg-gray-50"
            >
              Cancel
            </button>
            <button
              @click="uploadDocument"
              :disabled="!formData.file || !formData.title || uploading"
              class="px-4 py-2 bg-blue-600 text-white rounded hover:bg-blue-700 disabled:bg-gray-400"
            >
              {{ uploading ? 'Uploading...' : 'Upload' }}
            </button>
          </div>
        </div>
      </div>

      <div v-if="documents.length === 0" class="text-center py-12">
        <div class="text-gray-400 text-6xl mb-4">📄</div>
        <h3 class="text-xl font-semibold text-gray-900 mb-2">No documents uploaded</h3>
        <p class="text-gray-600 mb-6">Upload your first document to start building your knowledge base</p>
        <button
          @click="showDialog = true"
          class="bg-blue-600 text-white px-4 py-2 rounded hover:bg-blue-700"
        >
          Upload Document
        </button>
      </div>

      <div v-else class="space-y-4">
        <div
          v-for="document in documents"
          :key="document.id"
          class="border rounded-lg p-4 hover:shadow-lg transition-shadow"
        >
          <div class="flex justify-between items-start">
            <div class="flex items-start gap-3">
              <div class="text-green-600" v-if="document.status === 'completed'">✅</div>
              <div class="text-blue-600" v-else-if="document.status === 'processing'">⏳</div>
              <div class="text-red-600" v-else-if="document.status === 'failed'">❌</div>
              <div class="text-gray-600" v-else>📄</div>

              <div>
                <h3 class="text-lg font-semibold">{{ document.title }}</h3>
                <p class="text-sm text-gray-600">{{ document.filename }} • {{ document.formatted_size }}</p>

                <div class="flex items-center gap-4 mt-2">
                  <span
                    class="text-sm px-2 py-1 rounded"
                    :class="document.status === 'completed' ? 'bg-green-100 text-green-800' : 'bg-gray-100 text-gray-800'"
                  >
                    {{ document.status }}
                  </span>

                  <span class="text-sm text-gray-500">
                    {{ formatDate(document.created_at) }}
                  </span>
                </div>
              </div>
            </div>

            <button
              @click="deleteDocument(document.id)"
              class="text-red-600 hover:text-red-700"
            >
              Delete
            </button>
          </div>
        </div>
      </div>
    </div>
  </AuthenticatedLayout>
</template>