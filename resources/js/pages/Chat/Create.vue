<script setup lang="ts">
import { ref } from 'vue'
import { Head, router } from '@inertiajs/vue3'

const title = ref('')
const initialMessage = ref('')
const loading = ref(false)

const createConversation = () => {
    loading.value = true

    router.post('/chat', {
        title: title.value,
        initial_message: initialMessage.value || 'Hello! How can I help you today?'
    }, {
        onFinish: () => {
            loading.value = false
        }
    })
}
</script>

<template>
    <Head title="Create Conversation" />

    <div class="min-h-screen bg-gray-100 p-8">
        <div class="max-w-2xl mx-auto">
            <div class="mb-6">
                <a href="/chat" class="text-blue-600 hover:text-blue-800">&larr; Back to Chat</a>
            </div>

            <div class="bg-white rounded-lg shadow p-6">
                <h1 class="text-3xl font-bold mb-6">Create New Conversation</h1>

                <form @submit.prevent="createConversation">
                    <div class="mb-4">
                        <label class="block text-gray-700 text-sm font-bold mb-2" for="title">
                            Title (optional)
                        </label>
                        <input
                            id="title"
                            v-model="title"
                            type="text"
                            placeholder="Enter a title for your conversation"
                            class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500"
                        />
                    </div>

                    <div class="mb-6">
                        <label class="block text-gray-700 text-sm font-bold mb-2" for="message">
                            First Message
                        </label>
                        <textarea
                            id="message"
                            v-model="initialMessage"
                            placeholder="Hello! How can I help you today?"
                            rows="4"
                            class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500"
                        ></textarea>
                    </div>

                    <div class="flex items-center justify-between">
                        <button
                            type="button"
                            @click="$inertia.visit('/chat')"
                            class="px-4 py-2 text-gray-600 hover:text-gray-800"
                        >
                            Cancel
                        </button>

                        <button
                            type="submit"
                            :disabled="loading"
                            class="bg-blue-600 text-white px-6 py-2 rounded-md hover:bg-blue-700 disabled:opacity-50"
                        >
                            {{ loading ? 'Creating...' : 'Create Conversation' }}
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</template>