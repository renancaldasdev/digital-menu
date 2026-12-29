<script setup lang="ts">
defineProps<{ brandColor: string | null }>();
</script>

<template>
    <div
        class="min-h-svh bg-canvas text-ink"
        :style="brandColor ? { '--brand': brandColor } : undefined"
    >
        <div class="mx-auto max-w-160"><slot /></div>
    </div>
</template>
