<script setup lang="ts">
interface Props {
    class?: string
}

defineProps<Props>()
</script>

<template>
    <p class="text-sm text-muted-foreground">
        <slot />
    </p>
</template>