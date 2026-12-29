<script lang="ts" setup>
import type { HTMLAttributes } from "vue"

const props = defineProps<{
  class?: HTMLAttributes["class"]
}>()
</script>

<template>
  <nav
    aria-label="Você está em"
    data-slot="Você está em"
    :class="props.class"
  >
    <slot />
  </nav>
</template>
