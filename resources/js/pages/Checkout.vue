<script setup lang="ts">
import { Head, Link, useForm } from '@inertiajs/vue3';
import { ChevronLeft } from '@lucide/vue';
import { computed, nextTick } from 'vue';
import CheckoutField from '@/components/CheckoutField.vue';
import { clearCart, useCart } from '@/composables/useCart';
import StoreLayout from '@/layouts/StoreLayout.vue';
import {
    cartLines,
    formatMoney,
    orderBlocker,
    parseMoney,
    subtotalCents,
} from '@/lib/cart';
import { smoothScrollTo } from '@/lib/storeNavigation';
import type { CatalogProduct, PublicStore } from '@/types';

const props = defineProps<{
    store: PublicStore & { accepts_delivery: boolean; accepts_pickup: boolean };
    orderId: string;
    products: CatalogProduct[];
    zones: { id: string; name: string; fee_cents: number }[];
}>();

const payments = [
    { value: 'pix_manual', label: 'Pix' },
    { value: 'cash', label: 'Dinheiro' },
    { value: 'card_on_delivery', label: 'Cartão' },
];

const canDeliver = computed(
    () => props.store.accepts_delivery && props.zones.length > 0,
);

const cart = useCart();
const lines = computed(() => cartLines(cart.value, props.products));
const blocker = computed(() => orderBlocker(lines.value, props.store));

const form = useForm({
    order_id: props.orderId,
    items: [] as object[],
    fulfillment_type: canDeliver.value
        ? 'delivery'
        : props.store.accepts_pickup
          ? 'pickup'
          : '',
    customer_name: '',
    customer_phone: '',
    delivery_zone_id: '',
    address: '',
    address_complement: '',
    payment_method: 'pix_manual',
    change_for_cents: '',
});

const isDelivery = computed(() => form.fulfillment_type === 'delivery');
const zone = computed(() =>
    props.zones.find(({ id }) => id === form.delivery_zone_id),
);
const subtotal = computed(() => subtotalCents(lines.value));
const fee = computed(() =>
    isDelivery.value ? (zone.value?.fee_cents ?? 0) : 0,
);
const total = computed(() => subtotal.value + fee.value);

// Errors inside the cart come as "items.0.quantity".
const itemsError = computed(
    () =>
        Object.entries(form.errors).find(([field]) =>
            field.startsWith('items'),
        )?.[1],
);

async function showFirstError() {
    await nextTick();
    const field = document.querySelector<HTMLElement>('[aria-invalid="true"]');

    if (field) {
        smoothScrollTo(field.closest('label') ?? field);
        field.focus({ preventScroll: true });
    }
}

function submit() {
    const change = parseMoney(form.change_for_cents);

    if (
        form.payment_method === 'cash' &&
        form.change_for_cents.trim() &&
        change === null
    ) {
        form.setError(
            'change_for_cents',
            'Informe um valor válido para o troco.',
        );
        void showFirstError();

        return;
    }

    form.transform((data) => ({
        ...data,
        change_for_cents: change,
        expected_total_cents: total.value,
        items: cart.value.map(
            ({ product_id, option_ids, quantity, notes }) => ({
                product_id,
                option_ids,
                quantity,
                notes,
            }),
        ),
    })).post('/checkout', {
        // "Back" must not return to a checkout already sent.
        replace: true,
        preserveScroll: 'errors',
        onSuccess: clearCart,
        onError: showFirstError,
    });
}
</script>

<template>
    <Head :title="`Finalizar pedido · ${store.name}`" />

    <StoreLayout :brand-color="store.brand_color">
        <header class="flex items-center gap-3 p-4">
            <Link
                href="/cart"
                aria-label="Voltar ao carrinho"
                class="flex size-11 shrink-0 items-center justify-center rounded-(--radius-full) border border-line bg-surface focus-visible:outline-3 focus-visible:outline-(--focus)"
            >
                <ChevronLeft class="size-5" aria-hidden="true" />
            </Link>
            <h1 class="t-title">Finalizar pedido</h1>
        </header>

        <main v-if="blocker" class="flex flex-col gap-3 px-4 pb-12">
            <p class="t-body">{{ blocker }}</p>
            <Link href="/cart" class="cd-btn cd-btn--secondary"
                >Voltar ao carrinho</Link
            >
        </main>

        <form
            v-else
            class="flex flex-col gap-3 px-4 pb-8"
            novalidate
            @submit.prevent="submit"
        >
            <p
                v-if="store.is_demo"
                class="t-body rounded-(--radius-md) bg-(--info-bg) p-3 text-(--info-ink)"
            >
                Loja de demonstração: o pedido é só uma simulação.
            </p>
            <section class="checkout-card">
                <h2 class="t-product-name">Seu pedido</h2>
                <div
                    v-for="line in lines"
                    :key="line.key"
                    class="t-body flex justify-between gap-3"
                >
                    <span class="min-w-0 break-words"
                        >{{ line.item.quantity }}× {{ line.name
                        }}{{ line.options && ` · ${line.options}` }}</span
                    >
                    <span class="shrink-0">{{
                        formatMoney(line.total_cents)
                    }}</span>
                </div>
            </section>

            <section class="checkout-card">
                <h2 class="t-product-name">Como receber</h2>
                <div
                    v-if="canDeliver && store.accepts_pickup"
                    class="cd-seg"
                    role="group"
                    aria-label="Como receber o pedido"
                >
                    <button
                        type="button"
                        :aria-pressed="isDelivery"
                        @click="form.fulfillment_type = 'delivery'"
                    >
                        Entrega
                    </button>
                    <button
                        type="button"
                        :aria-pressed="!isDelivery"
                        @click="form.fulfillment_type = 'pickup'"
                    >
                        Retirada
                    </button>
                </div>
                <p v-else class="t-body">
                    {{
                        canDeliver
                            ? 'Esta loja só faz entrega.'
                            : store.accepts_pickup
                              ? 'Retirada na loja.'
                              : 'Esta loja não está aceitando entrega nem retirada agora.'
                    }}
                </p>
                <p
                    v-if="form.errors.fulfillment_type"
                    class="t-caption text-(--danger-ink)"
                    role="alert"
                >
                    {{ form.errors.fulfillment_type }}
                </p>
            </section>

            <section class="checkout-card">
                <h2 class="t-product-name">Seus dados</h2>
                <CheckoutField
                    v-slot="field"
                    label="Nome"
                    :error="form.errors.customer_name"
                >
                    <input
                        v-model="form.customer_name"
                        v-bind="field"
                        autocomplete="name"
                        maxlength="255"
                        placeholder="Seu nome"
                    />
                </CheckoutField>
                <CheckoutField
                    v-slot="field"
                    label="WhatsApp"
                    :error="form.errors.customer_phone"
                >
                    <input
                        v-model="form.customer_phone"
                        v-bind="field"
                        type="tel"
                        autocomplete="tel-national"
                        placeholder="(00) 00000-0000"
                    />
                </CheckoutField>
                <template v-if="isDelivery">
                    <CheckoutField
                        v-slot="field"
                        label="Bairro"
                        :error="form.errors.delivery_zone_id"
                    >
                        <select v-model="form.delivery_zone_id" v-bind="field">
                            <option value="" disabled>Escolha o bairro</option>
                            <option
                                v-for="option in zones"
                                :key="option.id"
                                :value="option.id"
                            >
                                {{ option.name }} · taxa
                                {{ formatMoney(option.fee_cents) }}
                            </option>
                        </select>
                    </CheckoutField>
                    <CheckoutField
                        v-slot="field"
                        label="Rua e número"
                        :error="form.errors.address"
                    >
                        <input
                            v-model="form.address"
                            v-bind="field"
                            autocomplete="street-address"
                            maxlength="255"
                            placeholder="Ex.: Rua das Flores, 120"
                        />
                    </CheckoutField>
                    <CheckoutField
                        v-slot="field"
                        label="Complemento (opcional)"
                        :error="form.errors.address_complement"
                    >
                        <input
                            v-model="form.address_complement"
                            v-bind="field"
                            maxlength="255"
                            placeholder="Apto, bloco, referência"
                        />
                    </CheckoutField>
                </template>
            </section>

            <section
                class="checkout-card"
                role="radiogroup"
                aria-labelledby="payment-title"
            >
                <h2 id="payment-title" class="t-product-name">Pagamento</h2>
                <p class="t-caption text-ink-muted">
                    {{
                        isDelivery
                            ? 'Você paga ao entregador, quando o pedido chegar.'
                            : 'Você paga na loja, ao retirar o pedido.'
                    }}
                </p>
                <label
                    v-for="payment in payments"
                    :key="payment.value"
                    class="t-body flex min-h-13 cursor-pointer items-center gap-3 border-b border-line"
                >
                    <input
                        v-model="form.payment_method"
                        type="radio"
                        name="payment_method"
                        :value="payment.value"
                        class="size-5 shrink-0 accent-brand focus-visible:outline-3 focus-visible:outline-offset-2 focus-visible:outline-(--focus)"
                    />
                    {{ payment.label }}
                </label>
                <CheckoutField
                    v-if="form.payment_method === 'cash'"
                    v-slot="field"
                    label="Troco para (opcional)"
                    :error="form.errors.change_for_cents"
                >
                    <input
                        v-model="form.change_for_cents"
                        v-bind="field"
                        inputmode="decimal"
                        placeholder="Ex.: 100,00"
                    />
                </CheckoutField>
            </section>

            <section class="checkout-card">
                <h2 class="t-product-name">Resumo</h2>
                <p class="t-body flex justify-between">
                    <span>Subtotal</span>
                    <span>{{ formatMoney(subtotal) }}</span>
                </p>
                <p v-if="isDelivery" class="t-body flex justify-between">
                    <span>Taxa de entrega</span>
                    <span>{{
                        zone ? formatMoney(fee) : 'Escolha o bairro'
                    }}</span>
                </p>
                <p class="t-body-strong flex justify-between">
                    <span>Total</span>
                    <span>{{ formatMoney(total) }}</span>
                </p>
            </section>

            <p
                v-if="itemsError"
                class="t-body rounded-(--radius-md) bg-(--danger-bg) p-3 text-(--danger-ink)"
                role="alert"
            >
                {{ itemsError }}
            </p>
            <button
                type="submit"
                class="cd-btn cd-btn--cart justify-center"
                :disabled="form.processing || !form.fulfillment_type"
            >
                {{
                    form.processing
                        ? 'Enviando...'
                        : `Enviar pedido · ${formatMoney(total)}`
                }}
            </button>
            <p
                v-if="!store.is_demo"
                class="t-caption text-center text-ink-muted"
            >
                A loja confirma o pedido pelo WhatsApp.
            </p>
        </form>
    </StoreLayout>
</template>

<style scoped>
.checkout-card {
    display: flex;
    flex-direction: column;
    gap: var(--space-3);
    padding: var(--space-4);
    border: 1px solid var(--line);
    border-radius: var(--radius-xl);
    background: var(--surface);
}
</style>
