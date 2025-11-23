<script setup lang="ts">
import { computed } from 'vue'

interface Props {
    for?: string
    class?: string
}

const props = withDefaults(defineProps<Props>(), {
    class: ''
})

const labelClasses = computed(() => [
    'text-sm font-medium leading-none peer-disabled:cursor-not-allowed peer-disabled:opacity-70',
    props.class
].join(' '))
</script>

<template>
    <label :for="for" :class="labelClasses">
        <slot />
    </label>
</template>