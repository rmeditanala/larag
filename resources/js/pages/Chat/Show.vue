<script setup lang="ts">
import { ref, computed, onMounted, nextTick } from 'vue'
import { router, Head, usePage } from '@inertiajs/vue3'
import axios from 'axios'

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
import AuthenticatedLayout from '@/layouts/AuthenticatedLayout.vue'
import { Button } from '@/components/ui/button'
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card'
import { Badge } from '@/components/ui/badge'
import Textarea from '@/components/ui/textarea.vue'
import { ArrowLeft, Send, User, Bot, FileText } from 'lucide-vue-next'

interface Message {
  id: number
  role: 'user' | 'assistant'
  content: string
  sources?: Array<{
    title: string
    content: string
  }>
  created_at: string
}

interface Conversation {
  id: number
  title: string
  status: string
  messages: Message[]
}

const props = defineProps<{
  conversation: Conversation
  messages: Message[]
}>()

const conversation = ref<Conversation>(props.conversation)
const messages = ref<Message[]>(props.messages)
const messagesContainer = ref<HTMLElement>()
const newMessage = ref('')
const sending = ref(false)

const scrollToBottom = () => {
  nextTick(() => {
    if (messagesContainer.value) {
      messagesContainer.value.scrollTop = messagesContainer.value.scrollHeight
    }
  })
}

const sendMessage = async () => {
  if (!newMessage.value.trim() || sending.value) return

  const messageContent = newMessage.value
  newMessage.value = ''
  sending.value = true

  // Add user message immediately
  const userMessage = {
    id: Date.now(), // temporary ID
    role: 'user' as const,
    content: messageContent,
    created_at: new Date().toISOString(),
    sources: null,
  }
  messages.value.push(userMessage)
  scrollToBottom()

  try {
    console.log('Sending message:', { content: messageContent })
    const response = await api.post(`/chat/${conversation.value.id}/message`, {
      content: messageContent,
      use_rag: true,
    })

    console.log('Response:', response.data)

    if (response.data.success) {
      console.log('Success! Adding messages...')
      console.log('Response data:', response.data)

      // Replace temporary user message with real one
      const userIndex = messages.value.findIndex(m => m.id === userMessage.id)
      if (userIndex !== -1) {
        console.log('Replacing user message at index:', userIndex)
        messages.value[userIndex] = response.data.user_message
      }

      // Add assistant message
      console.log('Adding assistant message:', response.data.assistant_message)
      messages.value.push(response.data.assistant_message)
      scrollToBottom()
      console.log('Messages updated. Total messages:', messages.value.length)
      console.log('Current messages array:', messages.value)
    } else {
      console.error('API returned error:', response.data)
      throw new Error(response.data.error || 'Unknown error')
    }

  } catch (error) {
    console.error('Message send error:', error)

    // Remove the temporary user message on error
    const userIndex = messages.value.findIndex(m => m.id === userMessage.id)
    if (userIndex !== -1) {
      messages.value.splice(userIndex, 1)
    }

    // Restore the message content
    newMessage.value = messageContent

    // Show error to user
    alert('Failed to send message. Please try again.')
  } finally {
    sending.value = false
  }
}

const goBack = () => {
  router.visit('/chat')
}

const formatTime = (dateString: string) => {
  return new Date(dateString).toLocaleTimeString([], { hour: '2-digit', minute: '2-digit' })
}

const formatDate = (dateString: string) => {
  const date = new Date(dateString)
  const today = new Date()
  const yesterday = new Date(today)
  yesterday.setDate(yesterday.getDate() - 1)

  if (date.toDateString() === today.toDateString()) {
    return 'Today'
  } else if (date.toDateString() === yesterday.toDateString()) {
    return 'Yesterday'
  } else {
    return date.toLocaleDateString()
  }
}

const groupMessagesByDate = (messages: Message[]) => {
  const groups: Record<string, Message[]> = {}

  messages.forEach(message => {
    const date = formatDate(message.created_at)
    if (!groups[date]) {
      groups[date] = []
    }
    groups[date].push(message)
  })

  return groups
}

const messageGroups = computed<Record<string, Message[]>>(() => groupMessagesByDate(messages.value))

onMounted(() => {
  scrollToBottom()
})
</script>

<template>
  <Head :title="conversation.title" />

  <AuthenticatedLayout>
    <div class="flex flex-col h-screen">
      <!-- Header -->
      <div class="border-b bg-white px-6 py-4">
        <div class="flex items-center gap-4">
          <Button variant="ghost" size="sm" @click="goBack" class="p-2">
            <ArrowLeft class="h-4 w-4" />
          </Button>
          <div>
            <h1 class="text-xl font-semibold text-gray-900">{{ conversation.title }}</h1>
            <div class="flex items-center gap-2">
              <Badge variant="outline">{{ conversation.status }}</Badge>
              <span class="text-sm text-gray-500">
                {{ messages.length }} messages
              </span>
            </div>
          </div>
        </div>
      </div>

      <!-- Messages -->
      <div ref="messagesContainer" class="flex-1 overflow-y-auto px-6 py-4 space-y-6">
        <div v-for="(dayMessages, date) in messageGroups" :key="date" class="space-y-4">
          <div class="flex items-center gap-4 my-6">
            <div class="h-px bg-gray-200 flex-1"></div>
            <span class="text-sm text-gray-500 font-medium">{{ date }}</span>
            <div class="h-px bg-gray-200 flex-1"></div>
          </div>

          <div class="space-y-4">
            <div
              v-for="message in dayMessages"
              :key="message.id"
              :class="[
                'flex gap-4',
                message.role === 'user' ? 'justify-end' : 'justify-start'
              ]"
            >
              <!-- Avatar -->
              <div
                :class="[
                  'flex-shrink-0 w-8 h-8 rounded-full flex items-center justify-center',
                  message.role === 'user'
                    ? 'bg-blue-600 text-white order-2'
                    : 'bg-gray-600 text-white order-1'
                ]"
              >
                <User v-if="message.role === 'user'" class="h-4 w-4" />
                <Bot v-else class="h-4 w-4" />
              </div>

              <!-- Message Content -->
              <div
                :class="[
                  'max-w-xl rounded-lg px-4 py-3',
                  message.role === 'user'
                    ? 'bg-blue-600 text-white order-1'
                    : 'bg-gray-100 text-gray-900 order-2'
                ]"
              >
                <div class="whitespace-pre-wrap">{{ message.content }}</div>

                <!-- Sources -->
                <div v-if="message.sources && message.sources.length > 0" class="mt-3 pt-3 border-t border-current/20">
                  <div class="flex items-center gap-2 mb-2">
                    <FileText class="h-3 w-3" />
                    <span class="text-xs font-medium">Sources:</span>
                  </div>
                  <div v-for="(source, index) in message.sources" :key="index" class="text-xs opacity-90">
                    [Source: {{ source.title }}]
                  </div>
                </div>

                <div :class="[
                  'text-xs mt-2',
                  message.role === 'user' ? 'text-blue-100' : 'text-gray-500'
                ]">
                  {{ formatTime(message.created_at) }}
                </div>
              </div>
            </div>
          </div>
        </div>

        <div v-if="sending" class="flex gap-4 justify-start">
          <div class="flex-shrink-0 w-8 h-8 rounded-full bg-gray-600 text-white flex items-center justify-center">
            <Bot class="h-4 w-4" />
          </div>
          <div class="bg-gray-100 rounded-lg px-4 py-3 max-w-xl">
            <div class="flex space-x-1">
              <div class="w-2 h-2 bg-gray-400 rounded-full animate-bounce" style="animation-delay: 0ms"></div>
              <div class="w-2 h-2 bg-gray-400 rounded-full animate-bounce" style="animation-delay: 150ms"></div>
              <div class="w-2 h-2 bg-gray-400 rounded-full animate-bounce" style="animation-delay: 300ms"></div>
            </div>
          </div>
        </div>
      </div>

      <!-- Message Input -->
      <div class="border-t bg-white px-6 py-4">
        <div class="flex gap-4">
          <Textarea
            v-model="newMessage"
            placeholder="Type your message..."
            class="flex-1 resize-none"
            :rows="1"
            :disabled="sending"
            @keydown.enter.prevent="sendMessage"
          />
          <Button
            @click="sendMessage"
            :disabled="!newMessage.trim() || sending"
            class="self-end"
          >
            <Send class="h-4 w-4" />
          </Button>
        </div>
        <div class="text-xs text-gray-500 mt-2">
          Press Enter to send, Shift+Enter for new line
        </div>
      </div>
    </div>
  </AuthenticatedLayout>
</template>