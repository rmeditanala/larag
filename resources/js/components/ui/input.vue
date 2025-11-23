<script setup lang="ts">
import { computed } from 'vue'

interface Props {
    modelValue?: string | number
    type?: string
    placeholder?: string
    disabled?: boolean
    readonly?: boolean
    class?: string
    id?: string
    required?: boolean
}

const props = withDefaults(defineProps<Props>(), {
    type: 'text',
    disabled: false,
    readonly: false,
    placeholder: '',
    class: '',
    required: false
})

const emit = defineEmits<{
    'update:modelValue': [value: string | number]
}>()

const value = computed({
    get: () => props.modelValue || '',
    set: (value) => emit('update:modelValue', value)
})

const inputClasses = computed(() => [
    'flex h-10 w-full rounded-md border border-input bg-background px-3 py-2 text-sm ring-offset-background file:border-0 file:bg-transparent file:text-sm file:font-medium placeholder:text-muted-foreground focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring focus-visible:ring-offset-2 disabled:cursor-not-allowed disabled:opacity-50',
    props.class
].join(' '))
</script>

<template>
    <input
        :id="id"
        v-model="value"
        :type="type"
        :placeholder="placeholder"
        :disabled="disabled"
        :readonly="readonly"
        :required="required"
        :class="inputClasses"
        v-bind="$attrs"
    />
</template>