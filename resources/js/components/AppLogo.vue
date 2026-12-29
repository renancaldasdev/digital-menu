<script setup lang="ts">
import { usePage } from '@inertiajs/vue3';
import { computed } from 'vue';

const page = usePage();
const name = computed(() => page.props.store?.name ?? page.props.name);
</script>

<template>
    <img
        v-if="page.props.store?.logo_url"
        :src="page.props.store.logo_url"
        alt=""
        class="size-8 shrink-0 rounded-md object-contain"
    />
    <div
        v-else
        class="flex aspect-square size-8 items-center justify-center rounded-md bg-brand-tint font-extrabold text-brand-tint-ink"
        aria-hidden="true"
    >
        {{ name.charAt(0) }}
    </div>
    <div class="ml-1 grid flex-1 text-left text-sm">
        <span class="mb-0.5 truncate leading-tight font-semibold">{{
            name
        }}</span>
        <span class="t-caption truncate text-ink-muted">Painel do lojista</span>
    </div>
</template>
