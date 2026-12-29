<script setup lang="ts">
import { Link, useForm } from '@inertiajs/vue3';
import { computed, ref } from 'vue';
import {
    store,
    update,
} from '@/actions/App/Http/Controllers/ProductController';
import CheckoutField from '@/components/CheckoutField.vue';
import PhotoField from '@/components/PhotoField.vue';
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
import { centsToInput, parseMoney, ruleLabel } from '@/lib/cart';
import { index as optionGroupsPage } from '@/routes/option-groups';
import type { LinkableOptionGroup, PanelCategory, PanelProduct } from '@/types';

const props = defineProps<{
    categories: PanelCategory[];
    optionGroups: LinkableOptionGroup[];
    /** Category picked for a new product. */
    categoryId: string;
    product?: PanelProduct;
}>();

const isOpen = ref(false);
const form = useForm({
    name: '',
    description: '',
    category_id: '',
    price: '',
    photo: null as File | null,
    remove_photo: false,
    option_group_ids: [] as string[],
});
// The server names the fields differently from this form.
const errors = computed(() => form.errors as Record<string, string>);
const groupsError = computed(
    () =>
        Object.entries(errors.value).find(([field]) =>
            field.startsWith('option_group_ids'),
        )?.[1],
);

function load() {
    const { product } = props;
    form.clearErrors();
    form.name = product?.name ?? '';
    form.description = product?.description ?? '';
    form.category_id = product?.category_id ?? props.categoryId;
    form.price = product ? centsToInput(product.price_cents) : '';
    form.remove_photo = false;
    form.photo = null;
    form.option_group_ids = product?.option_groups.map(({ id }) => id) ?? [];
}

function save() {
    // Files only travel in a POST, so the edit says its real method in the data.
    form.transform(({ price, ...data }) => ({
        ...data,
        price_cents: parseMoney(price),
        // An empty list would not be sent in a form with files.
        option_group_ids: data.option_group_ids.length
            ? data.option_group_ids
            : '',
        ...(props.product ? { _method: 'patch' } : {}),
    })).post(props.product ? update.url(props.product.id) : store.url(), {
        forceFormData: true,
        preserveScroll: true,
        preserveState: true,
        onSuccess: () => (isOpen.value = false),
    });
}
</script>

<template>
    <Dialog v-model:open="isOpen" @update:open="load">
        <DialogTrigger as-child><slot /></DialogTrigger>
        <DialogContent class="max-h-[calc(100dvh-2rem)] overflow-y-auto">
            <form class="flex flex-col gap-4" novalidate @submit.prevent="save">
                <DialogHeader>
                    <DialogTitle>{{
                        product ? 'Editar produto' : 'Novo produto'
                    }}</DialogTitle>
                    <DialogDescription
                        >É assim que o cliente vê o produto no
                        cardápio.</DialogDescription
                    >
                </DialogHeader>

                <PhotoField
                    v-model:photo="form.photo"
                    v-model:removed="form.remove_photo"
                    label="Foto do produto"
                    :url="product?.image_url ?? null"
                    :error="errors.photo"
                />

                <CheckoutField v-slot="field" label="Nome" :error="errors.name">
                    <input
                        v-model="form.name"
                        v-bind="field"
                        type="text"
                        maxlength="255"
                        placeholder="Ex.: Margherita"
                    />
                </CheckoutField>
                <CheckoutField
                    v-slot="field"
                    label="Descrição (opcional)"
                    :error="errors.description"
                >
                    <textarea
                        v-model="form.description"
                        v-bind="field"
                        maxlength="1000"
                        class="min-h-24 py-3"
                        placeholder="Ex.: Molho, mussarela e manjericão"
                    />
                </CheckoutField>
                <div class="grid grid-cols-2 gap-4">
                    <CheckoutField
                        v-slot="field"
                        label="Categoria"
                        :error="errors.category_id"
                    >
                        <select v-model="form.category_id" v-bind="field">
                            <option
                                v-for="category in categories"
                                :key="category.id"
                                :value="category.id"
                            >
                                {{ category.name }}
                            </option>
                        </select>
                    </CheckoutField>
                    <CheckoutField
                        v-slot="field"
                        label="Preço (R$)"
                        :error="errors.price_cents"
                    >
                        <input
                            v-model="form.price"
                            v-bind="field"
                            type="text"
                            inputmode="decimal"
                            placeholder="Ex.: 42,00"
                        />
                    </CheckoutField>
                </div>
                <fieldset class="flex min-w-0 flex-col">
                    <legend class="t-product-name mb-1">
                        Tamanhos e adicionais
                    </legend>
                    <p
                        v-if="optionGroups.length === 0"
                        class="t-caption text-ink-muted"
                    >
                        Nenhum grupo cadastrado. Crie em
                        <Link :href="optionGroupsPage()" class="underline"
                            >Tamanhos e adicionais</Link
                        >.
                    </p>
                    <label
                        v-for="group in optionGroups"
                        :key="group.id"
                        class="flex min-h-(--touch-min) cursor-pointer items-center gap-3 py-1"
                    >
                        <input
                            v-model="form.option_group_ids"
                            type="checkbox"
                            :value="group.id"
                            class="size-5 shrink-0 accent-(--brand)"
                        />
                        <span class="min-w-0">
                            <span class="t-body block break-words">{{
                                group.name
                            }}</span>
                            <span
                                class="t-caption block break-words text-ink-muted"
                                >{{ ruleLabel(group) }} ·
                                {{ group.options.join(', ') }}</span
                            >
                        </span>
                    </label>
                    <p
                        v-if="groupsError"
                        class="t-caption text-(--danger-ink)"
                        role="alert"
                    >
                        {{ groupsError }}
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
