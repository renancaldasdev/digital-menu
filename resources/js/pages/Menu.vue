<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import { useEventListener } from '@vueuse/core';
import { computed, ref } from 'vue';
import ProductRow from '@/components/ProductRow.vue';
import StatusChip from '@/components/StatusChip.vue';
import { useCart } from '@/composables/useCart';
import StoreLayout from '@/layouts/StoreLayout.vue';
import { cartLines, formatMoney, subtotalCents } from '@/lib/cart';
import { smoothScrollTo } from '@/lib/storeNavigation';
import type { MenuCategory, PublicStore } from '@/types';

const props = defineProps<{
    store: PublicStore & {
        description: string | null;
        accepts_delivery: boolean;
        accepts_pickup: boolean;
        delivery_fee: string | null;
        cover_url: string | null;
        logo_url: string | null;
        delivery_time_minutes: number | null;
        pickup_time_minutes: number | null;
        min_order: string | null;
    };
    categories: MenuCategory[];
}>();

const cart = useCart();
const itemCount = computed(() =>
    cart.value.reduce((total, item) => total + item.quantity, 0),
);
const subtotal = computed(() =>
    subtotalCents(
        cartLines(
            cart.value,
            props.categories.flatMap(({ products }) => products),
        ),
    ),
);

const isDelivery = ref(props.store.accepts_delivery);
const minutes = computed(() =>
    isDelivery.value
        ? props.store.delivery_time_minutes
        : props.store.pickup_time_minutes,
);

const nav = ref<HTMLElement>();
const activeId = ref(props.categories[0]?.id);
let tapped = false;

const section = (id: string) => document.getElementById(`category-${id}`);

function goTo(id: string) {
    const target = section(id);

    if (target) {
        smoothScrollTo(target);
    }

    activeId.value = id;
    tapped = true;
}

useEventListener(['wheel', 'touchmove', 'keydown', 'mousedown'], () => {
    tapped = false;
});

useEventListener('scroll', () => {
    // The last categories may not reach the top, so a tap wins until the customer scrolls.
    if (tapped) {
        return;
    }

    const top = (nav.value?.getBoundingClientRect().bottom ?? 0) + 24;
    activeId.value = (
        props.categories.findLast(
            ({ id }) =>
                (section(id)?.getBoundingClientRect().top ?? Infinity) <= top,
        ) ?? props.categories[0]
    )?.id;
});
</script>

<template>
    <Head :title="`Cardápio ${store.name}`">
        <meta
            v-if="store.description"
            head-key="description"
            name="description"
            :content="store.description"
        />
    </Head>

    <StoreLayout :brand-color="store.brand_color">
        <div :class="cart.length ? 'pb-28' : 'pb-12'">
            <div
                class="t-caption flex h-37.5 items-center justify-center bg-sand text-ink-muted"
            >
                <img
                    v-if="store.cover_url"
                    :src="store.cover_url"
                    alt=""
                    class="size-full object-cover"
                />
                <template v-else>Foto</template>
            </div>

            <header
                class="relative mx-4 -mt-11 flex flex-col gap-3 rounded-(--radius-xl) border border-line bg-surface p-4"
            >
                <div class="flex items-center gap-3">
                    <img
                        v-if="store.logo_url"
                        :src="store.logo_url"
                        alt=""
                        class="size-14 shrink-0 rounded-(--radius-lg) object-contain"
                    />
                    <div
                        v-else
                        class="t-title-lg flex size-14 shrink-0 items-center justify-center rounded-(--radius-lg) bg-brand-tint text-brand-tint-ink"
                        aria-hidden="true"
                    >
                        {{ store.name.charAt(0) }}
                    </div>
                    <div class="min-w-0">
                        <h1 class="t-title-lg">{{ store.name }}</h1>
                        <p
                            v-if="store.description"
                            class="t-caption text-ink-muted"
                        >
                            {{ store.description }}
                        </p>
                    </div>
                </div>
                <div class="flex flex-wrap gap-2">
                    <StatusChip :variant="store.is_open ? 'success' : 'danger'">
                        {{ store.is_open ? 'Aberto agora' : 'Fechado agora' }}
                    </StatusChip>
                    <span v-if="store.opens_label" class="cd-chip">{{
                        store.opens_label
                    }}</span>
                    <span v-if="minutes" class="cd-chip"
                        >{{ minutes }} min</span
                    >
                    <span
                        v-if="isDelivery && store.delivery_fee"
                        class="cd-chip"
                        >Taxa a partir de {{ store.delivery_fee }}</span
                    >
                    <span v-if="store.min_order" class="cd-chip"
                        >Pedido mínimo {{ store.min_order }}</span
                    >
                </div>
            </header>

            <div
                v-if="store.accepts_delivery && store.accepts_pickup"
                class="cd-seg mx-4 mt-4"
                role="group"
                aria-label="Como receber o pedido"
            >
                <button
                    type="button"
                    :aria-pressed="isDelivery"
                    @click="isDelivery = true"
                >
                    Entrega
                </button>
                <button
                    type="button"
                    :aria-pressed="!isDelivery"
                    @click="isDelivery = false"
                >
                    Retirada
                </button>
            </div>

            <p
                v-if="categories.length === 0"
                class="t-body mt-4 px-4 text-ink-muted"
            >
                Esta loja ainda não tem produtos no cardápio. Volte mais tarde.
            </p>

            <template v-else>
                <nav
                    ref="nav"
                    class="cd-pills sticky top-0 z-10 mt-2 bg-canvas px-4 py-2"
                    aria-label="Categorias"
                >
                    <button
                        v-for="category in categories"
                        :key="category.id"
                        type="button"
                        class="cd-pill"
                        :aria-pressed="category.id === activeId"
                        @click="goTo(category.id)"
                    >
                        {{ category.name }}
                    </button>
                </nav>

                <main>
                    <section
                        v-for="category in categories"
                        :id="`category-${category.id}`"
                        :key="category.id"
                        class="scroll-mt-16 px-4 pt-4 not-first:mt-4 not-first:border-t-8 not-first:border-line not-first:pt-6"
                    >
                        <h2 class="t-title">{{ category.name }}</h2>
                        <ul>
                            <ProductRow
                                v-for="product in category.products"
                                :key="product.id"
                                :product="product"
                            />
                        </ul>
                    </section>
                </main>
            </template>
        </div>

        <div
            v-if="cart.length"
            class="fixed inset-x-0 bottom-0 z-10 border-t border-line bg-canvas"
        >
            <div class="mx-auto max-w-160 px-4 pt-3 pb-4">
                <Link href="/cart" class="cd-btn cd-btn--cart">
                    <span class="cd-count"
                        >{{ itemCount }}
                        {{ itemCount === 1 ? 'item' : 'itens' }}</span
                    >
                    <span>Ver carrinho</span>
                    <span>{{ formatMoney(subtotal) }}</span>
                </Link>
            </div>
        </div>
    </StoreLayout>
</template>
