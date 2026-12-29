<script setup lang="ts">
import { Head, Link, usePoll } from '@inertiajs/vue3';
import StatusChip from '@/components/StatusChip.vue';
import StoreLayout from '@/layouts/StoreLayout.vue';
import type { OrderSummary, PublicStore } from '@/types';

defineProps<{
    store: PublicStore;
    order: {
        number: number;
        status: string;
        status_variant: OrderSummary['status_variant'];
        is_pending: boolean;
        is_cancelled: boolean;
        is_finished: boolean;
        fulfillment: string;
        minutes: number | null;
        payment: string;
        items: { summary: string; notes: string | null; total: string }[];
        delivery_fee: string | null;
        total: string;
    };
    whatsappUrl: string | null;
}>();

usePoll(15000, { only: ['order'] });
</script>

<template>
    <Head :title="`Pedido #${order.number} · ${store.name}`">
        <meta head-key="robots" name="robots" content="noindex" />
    </Head>

    <StoreLayout :brand-color="store.brand_color">
        <main class="flex flex-col gap-4 px-4 pt-6 pb-8">
            <p class="t-product-name">{{ store.name }}</p>
            <div class="flex flex-col items-start gap-2">
                <StatusChip :variant="order.status_variant">{{
                    order.status
                }}</StatusChip>
                <h1 class="t-display">Pedido #{{ order.number }}</h1>
                <p
                    v-if="store.is_demo"
                    class="t-body rounded-(--radius-md) bg-(--info-bg) p-3 text-(--info-ink)"
                >
                    Pedido simulado. Nada foi salvo nem enviado.
                </p>
                <p v-else-if="order.is_pending" class="t-body text-ink-muted">
                    A loja recebeu seu pedido. Esta página avisa quando ele for
                    aceito.
                </p>
                <p v-else-if="order.is_cancelled" class="t-body text-ink-muted">
                    A loja cancelou este pedido. Em caso de dúvida, fale com ela
                    pelo WhatsApp.
                </p>
                <p
                    v-if="order.minutes && !order.is_finished"
                    class="t-body text-ink-muted"
                >
                    {{ order.fulfillment }} em cerca de {{ order.minutes }} min.
                </p>
            </div>

            <section
                class="flex flex-col gap-3 rounded-(--radius-xl) border border-line bg-surface p-4"
            >
                <h2 class="t-product-name">Resumo</h2>
                <div v-for="(item, index) in order.items" :key="index">
                    <p class="t-body flex justify-between gap-3">
                        <span class="min-w-0 break-words">{{
                            item.summary
                        }}</span>
                        <span class="shrink-0">{{ item.total }}</span>
                    </p>
                    <p
                        v-if="item.notes"
                        class="t-caption break-words text-ink-muted"
                    >
                        Obs.: {{ item.notes }}
                    </p>
                </div>
                <p
                    v-if="order.delivery_fee"
                    class="t-body flex justify-between"
                >
                    <span>Taxa de entrega</span>
                    <span>{{ order.delivery_fee }}</span>
                </p>
                <p class="t-body-strong flex justify-between">
                    <span>Total · {{ order.payment }}</span>
                    <span>{{ order.total }}</span>
                </p>
            </section>

            <a
                v-if="whatsappUrl"
                :href="whatsappUrl"
                target="_blank"
                rel="noopener"
                class="cd-btn cd-btn--secondary"
                >Falar com a loja no WhatsApp</a
            >
            <Link href="/" class="cd-btn cd-btn--ghost text-ink"
                >Voltar ao cardápio</Link
            >
        </main>
    </StoreLayout>
</template>
