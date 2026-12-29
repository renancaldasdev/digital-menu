<script setup lang="ts">
defineProps<{ checked: boolean; label: string; disabled?: boolean }>();
defineEmits<{ change: [checked: boolean] }>();
</script>

<template>
    <button
        type="button"
        role="switch"
        :aria-checked="checked"
        :aria-label="label"
        :disabled="disabled"
        class="group flex size-(--touch-min) shrink-0 cursor-pointer items-center rounded-(--radius-sm) focus-visible:outline-3 focus-visible:outline-(--focus) disabled:opacity-60"
        @click="$emit('change', !checked)"
    >
        <span
            class="flex h-7 w-full items-center rounded-(--radius-pill) bg-(--ink-muted) p-0.5 group-aria-checked:bg-(--success-ink)"
        >
            <span
                class="size-6 rounded-(--radius-full) bg-surface transition-transform group-aria-checked:translate-x-4 motion-reduce:transition-none"
            />
        </span>
    </button>
</template>
