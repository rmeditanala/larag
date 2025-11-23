<script setup lang="ts">
import { Link, usePage } from '@inertiajs/vue3'
import { Head } from '@inertiajs/vue3'
import { Button } from '@/components/ui/button'
import { MessageCircleIcon, FileTextIcon, UserIcon, LogOutIcon } from 'lucide-vue-next'

const page = usePage()
const user = page.props.auth.user
</script>

<template>
  <div class="min-h-screen bg-gray-50">
    <Head title="AI Chatbot" />

    <!-- Navigation -->
    <nav class="bg-white shadow-sm border-b">
      <div class="container mx-auto px-4">
        <div class="flex justify-between items-center h-16">
          <!-- Logo -->
          <Link href="/" class="flex items-center space-x-2">
            <div class="w-8 h-8 bg-blue-600 rounded-lg flex items-center justify-center">
              <MessageCircleIcon class="h-5 w-5 text-white" />
            </div>
            <span class="text-xl font-bold text-gray-900">AI Chatbot</span>
          </Link>

          <!-- Navigation Links -->
          <div class="hidden md:flex items-center space-x-8">
            <Link
              href="/chat"
              class="flex items-center space-x-2 text-gray-700 hover:text-blue-600 transition-colors"
              :class="{ 'text-blue-600': $page.url.startsWith('/chat') }"
            >
              <MessageCircleIcon class="h-4 w-4" />
              <span>Chat</span>
            </Link>
            <Link
              href="/documents"
              class="flex items-center space-x-2 text-gray-700 hover:text-blue-600 transition-colors"
              :class="{ 'text-blue-600': $page.url.startsWith('/documents') }"
            >
              <FileTextIcon class="h-4 w-4" />
              <span>Documents</span>
            </Link>
            <Link
              href="/dashboard"
              class="flex items-center space-x-2 text-gray-700 hover:text-blue-600 transition-colors"
              :class="{ 'text-blue-600': $page.url.startsWith('/dashboard') }"
            >
              <UserIcon class="h-4 w-4" />
              <span>Dashboard</span>
            </Link>
          </div>

          <!-- User Menu -->
          <div class="flex items-center space-x-4">
            <span class="text-sm text-gray-700">{{ user?.name }}</span>
            <Button variant="ghost" size="sm" @click="$inertia.post('/logout')">
              <LogOutIcon class="h-4 w-4" />
            </Button>
          </div>
        </div>
      </div>
    </nav>

    <!-- Page Content -->
    <main>
      <slot />
    </main>
  </div>
</template>