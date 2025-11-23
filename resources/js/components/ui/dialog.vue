<script setup lang="ts">
import { ref, watch, defineProps, defineEmits } from 'vue'

interface Props {
    open?: boolean
}

const props = withDefaults(defineProps<Props>(), {
    open: false
})

const emit = defineEmits<{
    'update:open': [value: boolean]
}>()

const isOpen = ref(props.open)

watch(() => props.open, (newValue) => {
    isOpen.value = newValue
})

watch(isOpen, (newValue) => {
    emit('update:open', newValue)
})

const closeDialog = () => {
    isOpen.value = false
}
</script>

<template>
    <div v-if="isOpen" class="fixed inset-0 z-50 flex items-center justify-center">
        <!-- Backdrop -->
        <div class="fixed inset-0 bg-black/50" @click="closeDialog"></div>

        <!-- Dialog -->
        <div class="relative bg-white rounded-lg shadow-lg p-6 w-full max-w-md mx-4">
            <div class="flex items-center justify-between mb-4">
                <slot name="title">
                    <h3 class="text-lg font-semibold">Dialog Title</h3>
                </slot>
                <button
                    @click="closeDialog"
                    class="text-gray-400 hover:text-gray-600 text-xl leading-none"
                >
                    ×
                </button>
            </div>

            <slot name="description">
                <p class="text-gray-600 mb-4">Dialog content goes here.</p>
            </slot>

            <slot name="content" />

            <slot name="footer" :close="closeDialog">
                <div class="flex justify-end gap-2 mt-6">
                    <button
                        @click="closeDialog"
                        class="px-4 py-2 text-gray-600 hover:text-gray-800"
                    >
                        Cancel
                    </button>
                    <button
                        @click="closeDialog"
                        class="px-4 py-2 bg-blue-600 text-white rounded hover:bg-blue-700"
                    >
                        Confirm
                    </button>
                </div>
            </slot>
        </div>
    </div>
</template>