<script setup lang="ts">
import { Minus, Plus } from '@lucide/vue';
import { MAX_QUANTITY } from '@/lib/cart';

withDefaults(defineProps<{ label: string; min?: number }>(), { min: 1 });

const quantity = defineModel<number>({ required: true });
</script>

<template>
    <div
        class="flex shrink-0 items-center rounded-(--radius-pill) border border-line bg-surface"
        role="group"
        :aria-label="label"
    >
        <button
            type="button"
            class="flex size-11 items-center justify-center rounded-(--radius-pill) focus-visible:outline-3 focus-visible:outline-(--focus) disabled:opacity-40"
            aria-label="Diminuir quantidade"
            :disabled="quantity <= min"
            @click="quantity--"
        >
            <Minus class="size-4.5" aria-hidden="true" />
        </button>
        <span class="t-body-strong min-w-5 text-center" aria-live="polite">{{
            quantity
        }}</span>
        <button
            type="button"
            class="flex size-11 items-center justify-center rounded-(--radius-pill) focus-visible:outline-3 focus-visible:outline-(--focus) disabled:opacity-40"
            aria-label="Aumentar quantidade"
            :disabled="quantity >= MAX_QUANTITY"
            @click="quantity++"
        >
            <Plus class="size-4.5" aria-hidden="true" />
        </button>
    </div>
</template>
