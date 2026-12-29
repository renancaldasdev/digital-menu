<script setup lang="ts">
defineProps<{ brandColor: string | null }>();
</script>

<template>
    <div
        class="min-h-svh bg-canvas text-ink"
        :style="
            brandColor
                ? {
                      '--brand': brandColor,
                      '--brand-tint':
                          'color-mix(in srgb, var(--brand) 12%, var(--surface))',
                      '--brand-tint-ink':
                          'color-mix(in srgb, var(--brand) 70%, var(--ink))',
                  }
                : undefined
        "
    >
        <div class="mx-auto max-w-160"><slot /></div>
    </div>
</template>
