<script setup lang="ts">
import { computed } from 'vue'

interface Props {
    value?: number
    max?: number
    class?: string
}

const props = withDefaults(defineProps<Props>(), {
    max: 100,
    class: ''
})

const progressClasses = computed(() => [
    'relative h-4 w-full overflow-hidden rounded-full bg-secondary',
    props.class
].join(' '))

const percentage = computed(() => {
    return Math.min(Math.max((props.value || 0) / props.max * 100, 0), 100)
})

const barStyles = computed(() => ({
    transform: `translateX(-${100 - percentage.value}%)`
}))
</script>

<template>
    <div :class="progressClasses">
        <div
            class="h-full w-full flex-1 bg-primary transition-all"
            :style="barStyles"
        />
    </div>
</template>