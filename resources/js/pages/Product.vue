<script setup lang="ts">
import { Head } from '@inertiajs/vue3';
import { X } from '@lucide/vue';
import { computed, ref } from 'vue';
import QuantityStepper from '@/components/QuantityStepper.vue';
import { useCart } from '@/composables/useCart';
import StoreLayout from '@/layouts/StoreLayout.vue';
import {
    addItem,
    formatMoney,
    groupError,
    ruleLabel,
    selectedCount,
    toggleOption,
    unitPriceCents,
} from '@/lib/cart';
import { backToMenu, smoothScrollTo } from '@/lib/storeNavigation';
import type { CatalogProduct, OptionGroup, PublicStore } from '@/types';

const props = defineProps<{ store: PublicStore; product: CatalogProduct }>();

const cart = useCart();
const selected = ref<string[]>([]);
const quantity = ref(1);
const notes = ref('');
const showErrors = ref(false);

const total = computed(
    () => unitPriceCents(props.product, selected.value) * quantity.value,
);

// "Size" shows full prices (R$ 42,00). With two groups like it, full prices would mislead.
const sizeGroup = computed(() => {
    const groups = props.product.option_groups.filter(
        (group) =>
            isRadio(group) &&
            group.options.some(({ price_cents }) => price_cents > 0),
    );

    return groups.length === 1 ? groups[0] : null;
});

function isRadio(group: OptionGroup): boolean {
    return group.min_select === 1 && group.max_select === 1;
}

function optionPrice(group: OptionGroup, cents: number): string {
    if (group === sizeGroup.value) {
        return formatMoney(props.product.price_cents + cents);
    }

    return cents > 0 ? `+ ${formatMoney(cents)}` : '';
}

function isLocked(group: OptionGroup, optionId: string): boolean {
    return (
        group.max_select > 1 &&
        !selected.value.includes(optionId) &&
        selectedCount(group, selected.value) >= group.max_select
    );
}

function add() {
    const pending = props.product.option_groups.find((group) =>
        groupError(group, selected.value),
    );

    if (pending) {
        showErrors.value = true;
        const section = document.getElementById(`group-${pending.id}`);

        if (section) {
            smoothScrollTo(section);
            section.querySelector('input')?.focus({ preventScroll: true });
        }

        return;
    }

    cart.value = addItem(cart.value, {
        product_id: props.product.id,
        name: props.product.name,
        option_ids: selected.value,
        quantity: quantity.value,
        notes: notes.value.trim(),
    });
    backToMenu();
}
</script>

<template>
    <Head :title="`${product.name} · ${store.name}`" />

    <StoreLayout :brand-color="store.brand_color">
        <div
            class="relative duration-300 motion-safe:animate-in motion-safe:fade-in"
        >
            <div
                class="t-caption flex h-55 items-center justify-center bg-sand text-ink-muted"
            >
                <img
                    v-if="product.image_url"
                    :src="product.image_url"
                    :alt="product.name"
                    class="size-full object-cover"
                />
                <template v-else>Foto</template>
            </div>
            <button
                type="button"
                aria-label="Voltar ao cardápio"
                class="absolute top-4 left-4 flex size-11 items-center justify-center rounded-(--radius-full) bg-surface focus-visible:outline-3 focus-visible:outline-(--focus)"
                @click="backToMenu"
            >
                <X class="size-5" aria-hidden="true" />
            </button>
        </div>

        <main
            class="flex flex-col gap-4 px-4 pt-4 pb-28 duration-300 motion-safe:animate-in motion-safe:fade-in motion-safe:slide-in-from-bottom-8"
        >
            <div class="flex flex-col gap-1">
                <h1 class="t-title-lg">{{ product.name }}</h1>
                <p v-if="product.description" class="t-body text-ink-muted">
                    {{ product.description }}
                </p>
            </div>

            <p
                v-if="!store.is_open"
                class="t-body rounded-(--radius-md) bg-(--warning-bg) p-3 text-(--warning-ink)"
            >
                Loja fechada agora.
                {{ store.opens_label ? `${store.opens_label}.` : '' }} Você já
                pode montar seu carrinho.
            </p>

            <section
                v-for="group in product.option_groups"
                :id="`group-${group.id}`"
                :key="group.id"
                :role="isRadio(group) ? 'radiogroup' : 'group'"
                :aria-labelledby="`group-${group.id}-name`"
                :aria-describedby="`group-${group.id}-rule`"
                class="scroll-mt-4"
            >
                <div class="flex items-center justify-between gap-3 pb-1">
                    <h2 :id="`group-${group.id}-name`" class="t-product-name">
                        {{ group.name }}
                    </h2>
                    <span
                        :id="`group-${group.id}-rule`"
                        class="cd-chip shrink-0"
                        :class="
                            group.min_select > 0 &&
                            'bg-brand-tint text-brand-tint-ink'
                        "
                        >{{ ruleLabel(group) }}</span
                    >
                </div>
                <p
                    v-if="showErrors && groupError(group, selected)"
                    class="t-caption text-(--danger-ink)"
                    role="alert"
                >
                    {{ groupError(group, selected) }}
                </p>
                <label
                    v-for="option in group.options"
                    :key="option.id"
                    class="t-body flex min-h-13 items-center gap-3 border-b border-line"
                    :class="
                        isLocked(group, option.id)
                            ? 'text-ink-muted'
                            : 'cursor-pointer'
                    "
                >
                    <input
                        :type="isRadio(group) ? 'radio' : 'checkbox'"
                        :name="`group-${group.id}`"
                        :checked="selected.includes(option.id)"
                        :disabled="isLocked(group, option.id)"
                        class="size-5 shrink-0 accent-brand focus-visible:outline-3 focus-visible:outline-offset-2 focus-visible:outline-(--focus)"
                        @change="
                            selected = toggleOption(group, selected, option.id)
                        "
                    />
                    <span class="flex-1 py-2">{{ option.name }}</span>
                    <span class="t-body-strong shrink-0">{{
                        optionPrice(group, option.price_cents)
                    }}</span>
                </label>
            </section>

            <label class="t-body-strong flex flex-col gap-2">
                Alguma observação?
                <textarea
                    v-model="notes"
                    maxlength="255"
                    rows="3"
                    placeholder="Ex.: sem cebola"
                    class="t-body resize-none rounded-(--radius-md) border border-line bg-surface p-3 placeholder:text-ink-muted focus-visible:outline-3 focus-visible:outline-(--focus)"
                ></textarea>
            </label>
        </main>

        <div
            class="fixed inset-x-0 bottom-0 z-10 border-t border-line bg-canvas"
        >
            <div
                class="mx-auto flex max-w-160 items-center gap-3 px-4 pt-3 pb-4"
            >
                <QuantityStepper v-model="quantity" label="Quantidade" />
                <button
                    type="button"
                    class="cd-btn cd-btn--primary flex-1"
                    @click="add"
                >
                    Adicionar · {{ formatMoney(total) }}
                </button>
            </div>
        </div>
    </StoreLayout>
</template>
