<script setup lang="ts">
import { computed } from 'vue'

interface CardHeaderProps {
  class?: string
}

const props = withDefaults(defineProps<CardHeaderProps>(), {
  class: ''
})

const headerClasses = computed(() => 'flex flex-col space-y-1.5 p-6 ' + props.class)
</script>

<template>
  <div :class="headerClasses">
    <slot />
  </div>
</template>