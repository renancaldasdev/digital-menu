<script setup lang="ts">
import { router } from '@inertiajs/vue3';
import { ArrowDown, ArrowUp } from '@lucide/vue';

const props = defineProps<{
    name: string;
    url: string;
    isFirst: boolean;
    isLast: boolean;
}>();

function move(direction: 'up' | 'down') {
    router.patch(props.url, { direction }, { preserveScroll: true });
}
</script>

<template>
    <div class="flex">
        <button
            type="button"
            class="cd-btn cd-btn--ghost text-ink disabled:opacity-30"
            :aria-label="`Subir ${name}`"
            :disabled="isFirst"
            @click="move('up')"
        >
            <ArrowUp class="size-5" aria-hidden="true" />
        </button>
        <button
            type="button"
            class="cd-btn cd-btn--ghost text-ink disabled:opacity-30"
            :aria-label="`Descer ${name}`"
            :disabled="isLast"
            @click="move('down')"
        >
            <ArrowDown class="size-5" aria-hidden="true" />
        </button>
    </div>
</template>
