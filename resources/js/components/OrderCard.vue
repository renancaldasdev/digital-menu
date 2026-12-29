<script setup lang="ts">
import StatusChip from '@/components/StatusChip.vue';
import type { OrderSummary } from '@/types';

defineProps<{ order: OrderSummary }>();
</script>

<template>
    <article class="cd-order w-full" :aria-label="`Pedido ${order.number}`">
        <div>
            <div class="cd-order__head">
                <span class="cd-order__num">#{{ order.number }}</span>
                <StatusChip :variant="order.status_variant">{{
                    order.status
                }}</StatusChip>
            </div>
            <p class="cd-order__meta">{{ order.meta }}</p>
        </div>
        <ul class="cd-order__items">
            <li v-for="(item, index) in order.items" :key="index">
                {{ item }}
            </li>
        </ul>
        <div class="cd-order__foot">
            <span class="cd-order__total">{{ order.total }}</span>
        </div>
    </article>
</template>
