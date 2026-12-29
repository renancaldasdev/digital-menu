<script setup lang="ts">
import { computed, useId } from 'vue';

const props = defineProps<{ label: string; error?: string }>();

const errorId = useId();

/** Attributes for the input or select in the slot. */
const field = computed(() => ({
    'aria-invalid': props.error ? ('true' as const) : undefined,
    'aria-describedby': props.error ? errorId : undefined,
    class: [
        't-body h-12 w-full rounded-(--radius-md) border bg-surface px-3 text-ink placeholder:text-ink-muted focus-visible:outline-3 focus-visible:outline-(--focus)',
        props.error ? 'border-(--danger-ink)' : 'border-line',
    ],
}));
</script>

<template>
    <div class="flex flex-col gap-1">
        <label class="t-caption flex flex-col gap-1">
            {{ label }}
            <slot v-bind="field" />
        </label>
        <p
            v-if="error"
            :id="errorId"
            class="t-caption text-(--danger-ink)"
            role="alert"
        >
            {{ error }}
        </p>
    </div>
</template>
