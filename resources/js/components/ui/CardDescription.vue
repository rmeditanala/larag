<script setup lang="ts">
import { computed } from 'vue'

interface CardDescriptionProps {
  class?: string
}

const props = withDefaults(defineProps<CardDescriptionProps>(), {
  class: ''
})

const descriptionClasses = computed(() => 'text-sm text-muted-foreground ' + props.class)
</script>

<template>
  <p :class="descriptionClasses">
    <slot />
  </p>
</template>