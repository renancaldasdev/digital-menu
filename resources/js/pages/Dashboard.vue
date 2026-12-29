<script setup lang="ts">
import { Head, usePage, usePoll } from '@inertiajs/vue3';
import { computed } from 'vue';
import OrderCard from '@/components/OrderCard.vue';
import StatusChip from '@/components/StatusChip.vue';
import { dashboard } from '@/routes';
import type { OrderSummary } from '@/types';

defineOptions({
    layout: {
        breadcrumbs: [
            {
                title: 'Pedidos',
                href: dashboard(),
            },
        ],
    },
});

const props = defineProps<{
    today: string;
    isOpen: boolean;
    columns: { title: string; orders: OrderSummary[] }[];
}>();

const page = usePage();
const isEmpty = computed(() =>
    props.columns.every((column) => column.orders.length === 0),
);

usePoll(10000, { only: ['today', 'isOpen', 'columns'] });
</script>

<template>
    <Head title="Pedidos" />

    <div class="flex flex-1 flex-col gap-6 p-6">
        <header class="flex flex-wrap items-center justify-between gap-3">
            <div>
                <h1 class="t-display">Pedidos</h1>
                <p class="t-body text-ink-muted">Hoje, {{ today }}</p>
            </div>
            <StatusChip :variant="isOpen ? 'success' : 'danger'">
                {{ isOpen ? 'Loja aberta' : 'Loja fechada' }}
            </StatusChip>
        </header>

        <div
            v-if="isEmpty"
            class="flex flex-col items-start gap-4 rounded-(--radius-xl) border border-line bg-surface p-6"
        >
            <div>
                <h2 class="t-title">Nenhum pedido hoje</h2>
                <p class="t-body mt-1 text-ink-muted">
                    Os novos pedidos aparecem aqui. Divulgue o link do seu
                    cardápio para começar a receber.
                </p>
            </div>
            <a
                v-if="page.props.store"
                :href="page.props.store.menu_url"
                target="_blank"
                rel="noopener"
                class="cd-btn cd-btn--primary"
                >Ver cardápio</a
            >
        </div>

        <div v-else class="flex items-start gap-4 overflow-x-auto pb-4">
            <section
                v-for="column in columns"
                :key="column.title"
                class="flex min-w-70 flex-1 flex-col gap-3"
            >
                <div class="flex items-center justify-between">
                    <h2 class="t-title">{{ column.title }}</h2>
                    <span class="cd-chip">{{ column.orders.length }}</span>
                </div>
                <OrderCard
                    v-for="order in column.orders"
                    :key="order.public_id"
                    :order="order"
                />
                <p
                    v-if="column.orders.length === 0"
                    class="t-caption text-ink-muted"
                >
                    Nenhum pedido nesta etapa.
                </p>
            </section>
        </div>
    </div>
</template>
