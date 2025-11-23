<script setup lang="ts">
import { computed } from 'vue'

interface CardTitleProps {
  class?: string
}

const props = withDefaults(defineProps<CardTitleProps>(), {
  class: ''
})

const titleClasses = computed(() => 'text-2xl font-semibold leading-none tracking-tight ' + props.class)
</script>

<template>
  <h3 :class="titleClasses">
    <slot />
  </h3>
</template>