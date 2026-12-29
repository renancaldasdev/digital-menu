<script setup lang="ts">
defineProps<{
    variant: 'success' | 'warning' | 'info' | 'danger';
}>();
</script>

<template>
    <span :class="['cd-chip', `cd-chip--${variant}`]"><slot /></span>
</template>
