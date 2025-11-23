<script setup lang="ts">
interface Props {
    class?: string
}

defineProps<Props>()
</script>

<template>
    <div class="relative">
        <slot />
    </div>
</template>