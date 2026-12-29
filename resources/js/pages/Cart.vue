<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import { ChevronLeft } from '@lucide/vue';
import { computed } from 'vue';
import QuantityStepper from '@/components/QuantityStepper.vue';
import StatusChip from '@/components/StatusChip.vue';
import { useCart } from '@/composables/useCart';
import StoreLayout from '@/layouts/StoreLayout.vue';
import {
    cartLines,
    formatMoney,
    itemKey,
    orderBlocker,
    subtotalCents,
} from '@/lib/cart';
import type { CatalogProduct, PublicStore } from '@/types';

const props = defineProps<{
    store: PublicStore;
    products: CatalogProduct[];
}>();

const cart = useCart();
const lines = computed(() => cartLines(cart.value, props.products));

const blocker = computed(() => orderBlocker(lines.value, props.store));

function setQuantity(key: string, quantity: number) {
    if (quantity === 0) {
        remove(key);

        return;
    }

    cart.value = cart.value.map((item) =>
        itemKey(item) === key ? { ...item, quantity } : item,
    );
}

function remove(key: string) {
    cart.value = cart.value.filter((item) => itemKey(item) !== key);
}
</script>

<template>
    <Head :title="`Carrinho · ${store.name}`" />

    <StoreLayout :brand-color="store.brand_color">
        <header class="flex items-center gap-3 p-4">
            <Link
                href="/"
                aria-label="Voltar ao cardápio"
                class="flex size-11 shrink-0 items-center justify-center rounded-(--radius-full) border border-line bg-surface focus-visible:outline-3 focus-visible:outline-(--focus)"
            >
                <ChevronLeft class="size-5" aria-hidden="true" />
            </Link>
            <h1 class="t-title">Carrinho</h1>
        </header>

        <main class="flex flex-col gap-3 px-4 pb-12">
            <template v-if="lines.length">
                <ul
                    class="rounded-(--radius-xl) border border-line bg-surface px-4"
                >
                    <li
                        v-for="line in lines"
                        :key="line.key"
                        class="flex flex-col gap-2 border-b border-line py-4 last:border-b-0"
                    >
                        <div class="flex items-start justify-between gap-3">
                            <h2 class="t-product-name min-w-0 break-words">
                                {{ line.name }}
                            </h2>
                            <span
                                v-if="line.is_available"
                                class="t-body-strong shrink-0"
                                >{{ formatMoney(line.total_cents) }}</span
                            >
                            <StatusChip
                                v-else
                                variant="warning"
                                class="shrink-0"
                                >Indisponível</StatusChip
                            >
                        </div>
                        <p v-if="line.options" class="t-caption text-ink-muted">
                            {{ line.options }}
                        </p>
                        <p
                            v-if="line.item.notes"
                            class="t-caption break-words text-ink-muted"
                        >
                            Obs.: {{ line.item.notes }}
                        </p>
                        <p v-if="!line.is_available" class="t-caption">
                            Este item saiu do cardápio ou mudou de opções.
                            Remova e escolha de novo.
                        </p>
                        <div class="flex items-center justify-between">
                            <QuantityStepper
                                v-if="line.is_available"
                                :model-value="line.item.quantity"
                                :min="0"
                                :label="`Quantidade de ${line.name}`"
                                @update:model-value="
                                    setQuantity(line.key, $event)
                                "
                            />
                            <button
                                type="button"
                                class="cd-btn ml-auto bg-(--danger-bg) text-(--danger-ink)"
                                :aria-label="`Remover ${line.name}`"
                                @click="remove(line.key)"
                            >
                                Remover
                            </button>
                        </div>
                    </li>
                </ul>

                <p class="t-title flex justify-between px-4 py-2">
                    <span>Subtotal</span>
                    <span>{{ formatMoney(subtotalCents(lines)) }}</span>
                </p>
            </template>
            <p v-if="blocker" class="t-body text-ink-muted">{{ blocker }}</p>
            <Link
                v-else
                href="/checkout"
                class="cd-btn cd-btn--cart justify-center"
                >Finalizar pedido</Link
            >

            <Link href="/" class="cd-btn cd-btn--secondary">{{
                lines.length ? 'Adicionar mais itens' : 'Ver cardápio'
            }}</Link>
        </main>
    </StoreLayout>
</template>
