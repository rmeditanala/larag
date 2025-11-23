<script setup lang="ts">
interface Props {
    class?: string
}

const props = withDefaults(defineProps<Props>(), {
    class: ''
})

defineEmits<{
    click: []
}>()
</script>

<template>
    <button :class="props.class" @click="$emit('click')">
        <slot />
    </button>
</template>