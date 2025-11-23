<script setup lang="ts">
import { ref } from 'vue'
import { Head, router } from '@inertiajs/vue3'
import axios from 'axios'

// Create axios instance for API calls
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

const props = defineProps({
    conversations: Array
})

const conversations = ref(props.conversations)
const loading = ref(false)
const newConversationTitle = ref('')
const newMessage = ref('')

const createNewConversation = async () => {
    if (!newMessage.value.trim()) {
        alert('Please enter a message for the new conversation')
        return
    }

    loading.value = true

    try {
        const response = await api.post('/chat', {
            title: newConversationTitle.value || null,
            initial_message: newMessage.value.trim()
        })

        if (response.data.success) {
            conversations.value.unshift(response.data.conversation)
            newConversationTitle.value = ''
            newMessage.value = ''

            // Redirect to the new conversation
            router.visit(`/chat/${response.data.conversation.id}`)
        } else {
            alert('Failed to create conversation: ' + (response.data.error || 'Unknown error'))
        }
    } catch (error) {
        console.error('Conversation creation error:', error)
        alert('Failed to create conversation. Please try again.')
    } finally {
        loading.value = false
    }
}
</script>

<template>
    <Head title="Chat Interface" />

    <div class="min-h-screen bg-gray-100 p-8">
        <h1 class="text-3xl font-bold mb-6">AI Chat Interface</h1>

        <!-- Create New Conversation -->
        <div class="bg-white rounded-lg shadow p-6 mb-6">
            <h2 class="text-xl font-semibold mb-4">Create New Conversation</h2>
            <div class="space-y-4">
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">
                        Title (optional)
                    </label>
                    <input
                        v-model="newConversationTitle"
                        type="text"
                        placeholder="Enter a title for your conversation"
                        class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500"
                    />
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">
                        First Message
                    </label>
                    <textarea
                        v-model="newMessage"
                        placeholder="Hello! How can I help you today?"
                        rows="3"
                        class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500"
                    ></textarea>
                </div>
                <button
                    @click="createNewConversation"
                    :disabled="loading || !newMessage.trim()"
                    class="bg-blue-600 text-white px-6 py-2 rounded-md hover:bg-blue-700 disabled:opacity-50 disabled:cursor-not-allowed"
                >
                    {{ loading ? 'Creating...' : 'Start Chat' }}
                </button>
            </div>
        </div>

        <!-- Existing Conversations -->
        <div class="bg-white rounded-lg shadow p-6">
            <h2 class="text-xl font-semibold mb-4">Your Conversations</h2>

            <div v-if="conversations.length > 0">
                <div v-for="conversation in conversations" :key="conversation.id"
                     class="border rounded p-4 mb-2 hover:bg-gray-50 cursor-pointer"
                     @click="router.visit(`/chat/${conversation.id}`)">
                    <h3 class="font-medium">{{ conversation.title }}</h3>
                    <p class="text-sm text-gray-600">Status: {{ conversation.status }}</p>
                    <div v-if="conversation.last_message" class="text-sm text-gray-500 mt-1">
                        Last: {{ conversation.last_message.content.substring(0, 50) }}...
                    </div>
                </div>
            </div>

            <div v-else class="text-gray-500">
                No conversations yet. Start your first conversation above!
            </div>
        </div>

        <!-- Quick Actions -->
        <div class="mt-6 bg-white rounded-lg shadow p-6">
            <h2 class="text-xl font-semibold mb-4">Quick Actions</h2>
            <div class="flex flex-wrap gap-4">
                <a href="/documents" class="text-blue-600 hover:text-blue-800">Manage Documents</a>
                <a href="/dashboard" class="text-blue-600 hover:text-blue-800">Dashboard</a>
                <a href="/" class="text-blue-600 hover:text-blue-800">Home</a>
            </div>
        </div>
    </div>
</template>