<script setup lang="ts">
import { ref, onMounted } from 'vue'
import { router, Head } from '@inertiajs/vue3'
import AuthenticatedLayout from '@/layouts/AuthenticatedLayout.vue'
import { Button } from '@/components/ui/button'
import { Card, CardContent, CardDescription, CardHeader, CardTitle } from '@/components/ui/card'
import { Badge } from '@/components/ui/badge'
import { PlusIcon, MessageCircleIcon, ArchiveIcon, TrashIcon } from 'lucide-vue-next'

interface Conversation {
  id: number
  title: string
  status: string
  updated_at: string
  last_message?: {
    content: string
    created_at: string
  }
}

const props = defineProps<{
  conversations: Conversation[]
}>()

const conversations = ref<Conversation[]>(props.conversations)
const loading = ref(false)

const createNewConversation = () => {
  router.post('/chat', {
    title: 'New Conversation',
    initial_message: 'Hello! How can I help you today?'
  }, {
    onSuccess: (page) => {
      router.get(`/chat/${page.props.conversation.id}`)
    }
  })
}

const deleteConversation = (id: number) => {
  if (confirm('Are you sure you want to delete this conversation?')) {
    router.delete(`/chat/${id}`, {
      onSuccess: () => {
        conversations.value = conversations.value.filter(c => c.id !== id)
      }
    })
  }
}

const archiveConversation = (id: number) => {
  router.post(`/chat/${id}/archive`, {}, {
    onSuccess: () => {
      conversations.value = conversations.value.filter(c => c.id !== id)
    }
  })
}

const formatDate = (dateString: string) => {
  return new Date(dateString).toLocaleDateString()
}

const formatTime = (dateString: string) => {
  return new Date(dateString).toLocaleTimeString([], { hour: '2-digit', minute: '2-digit' })
}
</script>

<template>
  <Head title="Chat" />

  <AuthenticatedLayout>
    <div class="container mx-auto px-4 py-8">
      <div class="flex justify-between items-center mb-8">
        <div>
          <h1 class="text-3xl font-bold text-gray-900">AI Chat</h1>
          <p class="text-gray-600 mt-2">Start a new conversation or continue an existing one</p>
        </div>
        <Button @click="createNewConversation" class="flex items-center gap-2">
          <PlusIcon class="h-4 w-4" />
          New Conversation
        </Button>
      </div>

      <div v-if="conversations.length === 0" class="text-center py-12">
        <MessageCircleIcon class="h-16 w-16 text-gray-400 mx-auto mb-4" />
        <h3 class="text-xl font-semibold text-gray-900 mb-2">No conversations yet</h3>
        <p class="text-gray-600 mb-6">Start your first conversation to see it here</p>
        <Button @click="createNewConversation">Start Chatting</Button>
      </div>

      <div v-else class="grid gap-4 md:grid-cols-2 lg:grid-cols-3">
        <Card
          v-for="conversation in conversations"
          :key="conversation.id"
          class="hover:shadow-lg transition-shadow cursor-pointer"
          @click="router.visit(`/chat/${conversation.id}`)"
        >
          <CardHeader>
            <div class="flex justify-between items-start">
              <CardTitle class="text-lg truncate">{{ conversation.title }}</CardTitle>
              <div class="flex gap-2" @click.stop>
                <Button
                  variant="ghost"
                  size="sm"
                  @click="archiveConversation(conversation.id)"
                  class="h-8 w-8 p-0"
                >
                  <ArchiveIcon class="h-4 w-4" />
                </Button>
                <Button
                  variant="ghost"
                  size="sm"
                  @click="deleteConversation(conversation.id)"
                  class="h-8 w-8 p-0 text-red-600 hover:text-red-700"
                >
                  <TrashIcon class="h-4 w-4" />
                </Button>
              </div>
            </div>
            <div class="flex items-center gap-2">
              <Badge variant="outline">{{ conversation.status }}</Badge>
              <span class="text-sm text-gray-500">{{ formatDate(conversation.updated_at) }}</span>
            </div>
          </CardHeader>
          <CardContent>
            <div v-if="conversation.last_message" class="text-sm text-gray-600 line-clamp-3">
              {{ conversation.last_message.content }}
            </div>
            <div class="text-xs text-gray-500 mt-2">
              Last active {{ formatTime(conversation.updated_at) }}
            </div>
          </CardContent>
        </Card>
      </div>
    </div>
  </AuthenticatedLayout>
</template>