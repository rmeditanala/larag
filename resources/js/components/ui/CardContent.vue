<script setup lang="ts">
import { computed } from 'vue'

interface CardContentProps {
  class?: string
}

const props = withDefaults(defineProps<CardContentProps>(), {
  class: ''
})

const contentClasses = computed(() => 'p-6 pt-0 ' + props.class)
</script>

<template>
  <div :class="contentClasses">
    <slot />
  </div>
</template>