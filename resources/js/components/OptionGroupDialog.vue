<script setup lang="ts">
import { useForm } from '@inertiajs/vue3';
import { ArrowDown, ArrowUp, Plus, X } from '@lucide/vue';
import { computed, ref } from 'vue';
import {
    store,
    update,
} from '@/actions/App/Http/Controllers/OptionGroupController';
import CheckoutField from '@/components/CheckoutField.vue';
import { Button } from '@/components/ui/button';
import {
    Dialog,
    DialogClose,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogHeader,
    DialogTitle,
    DialogTrigger,
} from '@/components/ui/dialog';
import { centsToInput, formatMoney, parseMoney } from '@/lib/cart';
import type { LinkableCategory, PanelOptionGroup } from '@/types';

const props = defineProps<{
    categories: LinkableCategory[];
    group?: PanelOptionGroup;
}>();

type OptionRow = { key: number; id?: string; name: string; price: string };

let nextKey = 0;
const newOption = (): OptionRow => ({ key: nextKey++, name: '', price: '' });

const isOpen = ref(false);
const form = useForm({
    name: '',
    is_required: true,
    is_multiple: false,
    min: 1,
    max: 2,
    options: [] as OptionRow[],
    product_ids: [] as string[],
});
// The server names the fields differently from this form.
const errors = computed(() => form.errors as Record<string, string>);
const productsError = computed(
    () =>
        Object.entries(errors.value).find(([field]) =>
            field.startsWith('product_ids'),
        )?.[1],
);

/** Shows that the value is added to the price of the product, not the final price. */
const example = computed(() => {
    const products = props.categories.flatMap(({ products }) => products);
    const product =
        products.find(({ id }) => form.product_ids.includes(id)) ?? products[0];
    const option = form.options.findLast(({ price }) => parseMoney(price));
    const extra = parseMoney(option?.price ?? '');

    return product && option && extra
        ? `Exemplo: ${product.name} ${formatMoney(product.price_cents)} + ${option.name || 'opção'} ${formatMoney(extra)} = ${formatMoney(product.price_cents + extra)}.`
        : 'O acréscimo é somado ao preço do produto. Deixe vazio se não mudar o preço.';
});

function load() {
    const { group } = props;
    form.clearErrors();
    form.name = group?.name ?? '';
    form.is_required = group ? group.min_select > 0 : true;
    form.is_multiple = group ? group.max_select > 1 : false;
    form.min = Math.max(1, group?.min_select ?? 1);
    form.max = Math.max(2, group?.max_select ?? 2);
    form.options = group
        ? group.options.map(({ id, name, price_cents }) => ({
              key: nextKey++,
              id,
              name,
              price: centsToInput(price_cents),
          }))
        : [newOption(), newOption()];
    form.product_ids = [...(group?.product_ids ?? [])];
}

function moveOption(from: number, to: number) {
    form.options.splice(to, 0, ...form.options.splice(from, 1));
}

const isFullySelected = ({ products }: LinkableCategory) =>
    products.every(({ id }) => form.product_ids.includes(id));

function toggleCategory(category: LinkableCategory) {
    const ids = category.products.map(({ id }) => id);
    const others = form.product_ids.filter((id) => !ids.includes(id));
    form.product_ids = isFullySelected(category) ? others : [...others, ...ids];
}

function save() {
    form.transform((data) => ({
        name: data.name,
        min_select: data.is_required ? (data.is_multiple ? data.min : 1) : 0,
        max_select: data.is_multiple ? data.max : 1,
        options: data.options.map(({ id, name, price }) => ({
            id,
            name,
            price_cents: price.trim() ? parseMoney(price) : 0,
        })),
        product_ids: data.product_ids,
    })).submit(props.group ? update(props.group.id) : store(), {
        preserveScroll: true,
        preserveState: true,
        onSuccess: () => (isOpen.value = false),
    });
}
</script>

<template>
    <Dialog v-model:open="isOpen" @update:open="load">
        <DialogTrigger as-child><slot /></DialogTrigger>
        <DialogContent
            class="max-h-[calc(100dvh-2rem)] overflow-y-auto sm:max-w-2xl"
        >
            <form
                class="flex min-w-0 flex-col gap-6"
                novalidate
                @submit.prevent="save"
            >
                <DialogHeader>
                    <DialogTitle>{{
                        group ? 'Editar grupo' : 'Novo grupo'
                    }}</DialogTitle>
                    <DialogDescription
                        >Um grupo reúne as escolhas de um tipo, como Tamanho,
                        Borda ou Adicionais.</DialogDescription
                    >
                </DialogHeader>

                <CheckoutField
                    v-slot="field"
                    label="Nome do grupo"
                    :error="errors.name"
                >
                    <input
                        v-model="form.name"
                        v-bind="field"
                        type="text"
                        maxlength="255"
                        placeholder="Ex.: Tamanho"
                    />
                </CheckoutField>

                <div class="grid gap-4 sm:grid-cols-2">
                    <div class="flex flex-col gap-1">
                        <p id="is-required" class="t-caption">
                            O cliente precisa escolher?
                        </p>
                        <div
                            class="cd-seg"
                            role="group"
                            aria-labelledby="is-required"
                        >
                            <button
                                type="button"
                                :aria-pressed="form.is_required"
                                @click="form.is_required = true"
                            >
                                Sim
                            </button>
                            <button
                                type="button"
                                :aria-pressed="!form.is_required"
                                @click="form.is_required = false"
                            >
                                Não
                            </button>
                        </div>
                    </div>
                    <div class="flex flex-col gap-1">
                        <p id="is-multiple" class="t-caption">
                            Quantas opções pode escolher?
                        </p>
                        <div
                            class="cd-seg"
                            role="group"
                            aria-labelledby="is-multiple"
                        >
                            <button
                                type="button"
                                :aria-pressed="!form.is_multiple"
                                @click="form.is_multiple = false"
                            >
                                Só uma
                            </button>
                            <button
                                type="button"
                                :aria-pressed="form.is_multiple"
                                @click="form.is_multiple = true"
                            >
                                Mais de uma
                            </button>
                        </div>
                    </div>
                    <template v-if="form.is_multiple">
                        <CheckoutField
                            v-if="form.is_required"
                            v-slot="field"
                            label="No mínimo"
                            :error="errors.min_select"
                        >
                            <input
                                v-model="form.min"
                                v-bind="field"
                                type="number"
                                min="1"
                                :max="form.max"
                            />
                        </CheckoutField>
                        <CheckoutField
                            v-slot="field"
                            label="No máximo"
                            :error="errors.max_select"
                        >
                            <input
                                v-model="form.max"
                                v-bind="field"
                                type="number"
                                min="1"
                                :max="form.options.length"
                            />
                        </CheckoutField>
                    </template>
                </div>

                <fieldset class="flex min-w-0 flex-col gap-3">
                    <legend class="t-product-name mb-3">Opções</legend>
                    <div
                        v-for="(option, index) in form.options"
                        :key="option.key"
                        class="flex items-start gap-2"
                    >
                        <CheckoutField
                            v-slot="field"
                            class="min-w-0 flex-1"
                            label="Nome"
                            :error="
                                errors[`options.${index}.name`] ??
                                errors[`options.${index}.id`]
                            "
                        >
                            <input
                                v-model="option.name"
                                v-bind="field"
                                type="text"
                                maxlength="255"
                                placeholder="Ex.: Grande"
                            />
                        </CheckoutField>
                        <CheckoutField
                            v-slot="field"
                            class="w-32"
                            label="Acréscimo (R$)"
                            :error="errors[`options.${index}.price_cents`]"
                        >
                            <input
                                v-model="option.price"
                                v-bind="field"
                                type="text"
                                inputmode="decimal"
                                placeholder="0,00"
                            />
                        </CheckoutField>
                        <div class="flex pt-6">
                            <button
                                type="button"
                                class="cd-btn cd-btn--ghost text-ink disabled:opacity-30"
                                :aria-label="`Subir opção ${index + 1}`"
                                :disabled="index === 0"
                                @click="moveOption(index, index - 1)"
                            >
                                <ArrowUp class="size-5" aria-hidden="true" />
                            </button>
                            <button
                                type="button"
                                class="cd-btn cd-btn--ghost text-ink disabled:opacity-30"
                                :aria-label="`Descer opção ${index + 1}`"
                                :disabled="index === form.options.length - 1"
                                @click="moveOption(index, index + 1)"
                            >
                                <ArrowDown class="size-5" aria-hidden="true" />
                            </button>
                            <button
                                type="button"
                                class="cd-btn cd-btn--ghost text-(--danger-ink) disabled:opacity-30"
                                :aria-label="`Remover opção ${index + 1}`"
                                :disabled="form.options.length === 1"
                                @click="form.options.splice(index, 1)"
                            >
                                <X class="size-5" aria-hidden="true" />
                            </button>
                        </div>
                    </div>
                    <p
                        v-if="errors.options"
                        class="t-caption text-(--danger-ink)"
                        role="alert"
                    >
                        {{ errors.options }}
                    </p>
                    <p class="t-caption text-ink-muted">{{ example }}</p>
                    <button
                        type="button"
                        class="cd-btn cd-btn--secondary self-start"
                        @click="form.options.push(newOption())"
                    >
                        <Plus class="size-5" aria-hidden="true" />
                        Adicionar opção
                    </button>
                </fieldset>

                <fieldset class="flex min-w-0 flex-col gap-3">
                    <legend class="t-product-name mb-3">
                        Produtos que usam este grupo
                    </legend>
                    <p
                        v-if="categories.length === 0"
                        class="t-body text-ink-muted"
                    >
                        Nenhum produto cadastrado. Crie os produtos em Cardápio
                        e depois volte para marcá-los aqui.
                    </p>
                    <div v-for="category in categories" :key="category.id">
                        <div class="flex items-center justify-between gap-2">
                            <p class="t-label">{{ category.name }}</p>
                            <button
                                type="button"
                                class="cd-btn cd-btn--ghost"
                                :aria-label="`${isFullySelected(category) ? 'Desmarcar' : 'Marcar'} todos em ${category.name}`"
                                @click="toggleCategory(category)"
                            >
                                {{
                                    isFullySelected(category)
                                        ? 'Desmarcar todos'
                                        : 'Marcar todos'
                                }}
                            </button>
                        </div>
                        <div class="grid sm:grid-cols-2">
                            <label
                                v-for="product in category.products"
                                :key="product.id"
                                class="t-body flex min-h-(--touch-min) cursor-pointer items-center gap-3"
                            >
                                <input
                                    v-model="form.product_ids"
                                    type="checkbox"
                                    :value="product.id"
                                    class="size-5 shrink-0 accent-(--brand)"
                                />
                                <span class="min-w-0 break-words">{{
                                    product.name
                                }}</span>
                            </label>
                        </div>
                    </div>
                    <p
                        v-if="productsError"
                        class="t-caption text-(--danger-ink)"
                        role="alert"
                    >
                        {{ productsError }}
                    </p>
                </fieldset>

                <DialogFooter class="gap-2">
                    <DialogClose as-child>
                        <Button type="button" variant="secondary"
                            >Voltar</Button
                        >
                    </DialogClose>
                    <Button type="submit" :disabled="form.processing"
                        >Salvar</Button
                    >
                </DialogFooter>
            </form>
        </DialogContent>
    </Dialog>
</template>
