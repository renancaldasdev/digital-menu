<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import { Check } from '@lucide/vue';
import { home } from '@/routes';

defineProps<{
    title?: string;
    description?: string;
}>();

const benefits = [
    'Cardápio com fotos, tamanhos e adicionais',
    'Pedidos em tempo real no painel, com aviso sonoro',
    'Link próprio para divulgar no WhatsApp e no Instagram',
];
</script>

<template>
    <!-- Points the shadcn theme at the design system, so ui/* components match in light and dark. -->
    <div
        class="grid min-h-svh bg-canvas text-ink [--background:var(--canvas)] [--border:var(--line)] [--destructive-foreground:var(--danger-ink)] [--foreground:var(--ink)] [--input:var(--line)] [--muted-foreground:var(--ink-muted)] [--primary-foreground:var(--on-brand)] [--primary:var(--brand)] [--radius:14px] [--ring:var(--focus)] lg:grid-cols-2"
    >
        <main class="flex items-center justify-center px-4 py-12 sm:px-6">
            <div class="flex w-full max-w-105 flex-col gap-6">
                <div class="flex flex-col items-start gap-1">
                    <Link
                        :href="home()"
                        class="t-product-name flex min-h-11 items-center text-brand"
                        >Cardápio Digital</Link
                    >
                    <h1 class="t-display">{{ title }}</h1>
                    <p class="text-sm text-ink-muted">{{ description }}</p>
                </div>
                <div>
                    <slot />
                </div>
            </div>
        </main>

        <aside
            class="hidden flex-col justify-center gap-7 bg-brand px-10 py-12 text-on-brand lg:flex"
        >
            <h2 class="max-w-105 text-3xl font-extrabold">
                Seu delivery com pedido organizado desde o primeiro dia.
            </h2>
            <ul class="flex max-w-105 flex-col gap-4">
                <li
                    v-for="benefit in benefits"
                    :key="benefit"
                    class="flex items-start gap-3 text-base"
                >
                    <span
                        class="flex size-7 shrink-0 items-center justify-center rounded-full bg-on-brand/20"
                    >
                        <Check class="size-4" aria-hidden="true" />
                    </span>
                    {{ benefit }}
                </li>
            </ul>
        </aside>
    </div>
</template>
