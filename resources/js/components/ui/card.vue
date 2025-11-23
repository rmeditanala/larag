<script setup lang="ts">
import { computed } from 'vue'

interface CardProps {
  class?: string
}

const props = withDefaults(defineProps<CardProps>(), {
  class: ''
})

const cardClasses = computed(() =>
  'rounded-lg border bg-card text-card-foreground shadow-sm ' + props.class
)
</script>

<template>
  <div :class="cardClasses">
    <slot />
  </div>
</template>