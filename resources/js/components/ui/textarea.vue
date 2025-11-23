<script setup lang="ts">
import { computed, defineProps } from 'vue'

interface Props {
    modelValue?: string
    placeholder?: string
    rows?: number
    disabled?: boolean
    class?: string
    id?: string
}

const props = withDefaults(defineProps<Props>(), {
    rows: 3,
    disabled: false,
    placeholder: '',
    class: ''
})

const emit = defineEmits<{
    'update:modelValue': [value: string]
}>()

const value = computed({
    get: () => props.modelValue || '',
    set: (value) => emit('update:modelValue', value)
})

const textareaClasses = computed(() => [
    'flex min-h-[80px] w-full rounded-md border border-input bg-background px-3 py-2 text-sm ring-offset-background placeholder:text-muted-foreground focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring focus-visible:ring-offset-2 disabled:cursor-not-allowed disabled:opacity-50',
    props.class
].join(' '))
</script>

<template>
    <textarea
        :id="id"
        v-model="value"
        :placeholder="placeholder"
        :rows="rows"
        :disabled="disabled"
        :class="textareaClasses"
        v-bind="$attrs"
    />
</template>