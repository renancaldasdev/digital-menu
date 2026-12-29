<script setup lang="ts">
import { Head, Link, router } from '@inertiajs/vue3';
import { Plus } from '@lucide/vue';
import { computed, ref } from 'vue';
import * as CategoryController from '@/actions/App/Http/Controllers/CategoryController';
import * as ProductController from '@/actions/App/Http/Controllers/ProductController';
import CategoryDialog from '@/components/CategoryDialog.vue';
import ConfirmDelete from '@/components/ConfirmDelete.vue';
import MoveButtons from '@/components/MoveButtons.vue';
import ProductDialog from '@/components/ProductDialog.vue';
import ToggleSwitch from '@/components/ToggleSwitch.vue';
import { catalog } from '@/routes';
import { index as optionGroups } from '@/routes/option-groups';
import type { LinkableOptionGroup, PanelCategory, PanelProduct } from '@/types';

defineOptions({
    layout: { breadcrumbs: [{ title: 'Cardápio', href: catalog() }] },
});

const props = defineProps<{
    categories: PanelCategory[];
    option_groups: LinkableOptionGroup[];
}>();

/** Null shows every category. */
const selectedId = ref<string | null>(null);
// Undefined again when the selected category is deleted, which shows everything.
const selected = computed(() =>
    props.categories.find(({ id }) => id === selectedId.value),
);
const shown = computed(() =>
    selected.value ? [selected.value] : props.categories,
);
const productCount = computed(() =>
    shown.value.reduce((total, { products }) => total + products.length, 0),
);

function setAvailable(product: PanelProduct, isActive: boolean) {
    router.patch(
        ProductController.availability.url(product.id),
        { is_active: isActive },
        { preserveScroll: true },
    );
}
</script>

<template>
    <Head title="Cardápio" />

    <div class="flex flex-1 flex-col gap-6 p-6">
        <header class="flex flex-wrap items-center justify-between gap-3">
            <div>
                <h1 class="t-display">Cardápio</h1>
                <p v-if="categories.length" class="t-body text-ink-muted">
                    {{ productCount }}
                    {{ productCount === 1 ? 'produto' : 'produtos' }}
                    {{ selected ? `em ${selected.name}` : 'no total' }}
                </p>
            </div>
            <div v-if="categories.length" class="flex flex-wrap gap-2">
                <CategoryDialog>
                    <button type="button" class="cd-btn cd-btn--secondary">
                        Nova categoria
                    </button>
                </CategoryDialog>
                <ProductDialog
                    :categories="categories"
                    :option-groups="option_groups"
                    :category-id="shown[0].id"
                >
                    <button type="button" class="cd-btn cd-btn--primary">
                        <Plus class="size-5" aria-hidden="true" />
                        Novo produto
                    </button>
                </ProductDialog>
            </div>
        </header>

        <div
            v-if="categories.length === 0"
            class="flex flex-col items-start gap-4 rounded-(--radius-xl) border border-line bg-surface p-6"
        >
            <div>
                <h2 class="t-title">Monte o seu cardápio</h2>
                <p class="t-body mt-1 text-ink-muted">
                    Comece por uma categoria, como Pizzas ou Bebidas. Depois
                    adicione os produtos.
                </p>
            </div>
            <CategoryDialog>
                <button type="button" class="cd-btn cd-btn--primary">
                    Criar categoria
                </button>
            </CategoryDialog>
        </div>

        <template v-else>
            <nav class="cd-pills" aria-label="Categorias">
                <button
                    type="button"
                    class="cd-pill"
                    :aria-pressed="!selected"
                    @click="selectedId = null"
                >
                    Todos
                </button>
                <button
                    v-for="item in categories"
                    :key="item.id"
                    type="button"
                    class="cd-pill"
                    :aria-pressed="item.id === selected?.id"
                    @click="selectedId = item.id"
                >
                    {{ item.name }}{{ item.is_active ? '' : ' (oculta)' }}
                </button>
            </nav>

            <section
                v-for="category in shown"
                :key="category.id"
                class="flex flex-col gap-4 border-t border-line pt-6"
                :aria-label="`Categoria ${category.name}`"
            >
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <div class="flex items-center gap-3">
                        <h2 class="t-title">{{ category.name }}</h2>
                        <span v-if="!category.is_active" class="cd-chip"
                            >Oculta no cardápio</span
                        >
                    </div>
                    <div class="flex flex-wrap items-center gap-2">
                        <MoveButtons
                            :name="`a categoria ${category.name}`"
                            :url="CategoryController.move.url(category.id)"
                            :is-first="category.id === categories[0].id"
                            :is-last="category.id === categories.at(-1)?.id"
                        />
                        <CategoryDialog :category="category">
                            <button
                                type="button"
                                class="cd-btn cd-btn--secondary"
                            >
                                Editar categoria
                            </button>
                        </CategoryDialog>
                        <ConfirmDelete
                            :title="`Excluir a categoria ${category.name}?`"
                            description="Esta ação não pode ser desfeita. Só dá para excluir uma categoria sem produtos."
                            :url="CategoryController.destroy.url(category.id)"
                        >
                            <button
                                type="button"
                                class="cd-btn bg-(--danger-bg) text-(--danger-ink)"
                            >
                                Excluir categoria
                            </button>
                        </ConfirmDelete>
                    </div>
                </div>

                <p
                    v-if="category.products.length === 0"
                    class="t-body rounded-(--radius-xl) border border-line bg-surface p-6 text-ink-muted"
                >
                    Nenhum produto em {{ category.name }}. Use “Novo produto”
                    para adicionar o primeiro.
                </p>
                <div
                    v-else
                    class="overflow-x-auto rounded-(--radius-xl) border border-line bg-surface"
                >
                    <table
                        class="t-body w-full min-w-3xl table-fixed text-left"
                    >
                        <thead
                            class="t-label border-b border-line text-ink-muted"
                        >
                            <tr>
                                <th scope="col" class="px-4 py-3">Produto</th>
                                <th scope="col" class="w-32 px-4 py-3">
                                    Preço
                                </th>
                                <th scope="col" class="w-44 px-4 py-3">
                                    Disponível
                                </th>
                                <th scope="col" class="w-32 px-4 py-3">
                                    Ordem
                                </th>
                                <th scope="col" class="w-56 px-4 py-3">
                                    <span class="sr-only">Ações</span>
                                </th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr
                                v-for="(product, position) in category.products"
                                :key="product.id"
                                class="border-b border-line last:border-b-0"
                            >
                                <td class="px-4 py-3">
                                    <div class="flex items-center gap-3">
                                        <img
                                            v-if="product.image_url"
                                            :src="product.image_url"
                                            :alt="product.name"
                                            loading="lazy"
                                            class="size-(--touch-min) shrink-0 rounded-(--radius-sm) object-cover"
                                        />
                                        <span
                                            v-else
                                            class="t-micro flex size-(--touch-min) shrink-0 items-center justify-center rounded-(--radius-sm) bg-(--sand) text-ink-muted"
                                            >Foto</span
                                        >
                                        <div class="min-w-0">
                                            <p
                                                class="t-body-strong break-words"
                                            >
                                                {{ product.name }}
                                            </p>
                                            <p
                                                v-if="
                                                    product.option_groups.length
                                                "
                                                class="t-caption text-ink-muted"
                                            >
                                                {{
                                                    product.option_groups
                                                        .map(({ name }) => name)
                                                        .join(' · ')
                                                }}
                                            </p>
                                            <p
                                                v-if="
                                                    product.is_active &&
                                                    !product.can_be_ordered
                                                "
                                                class="t-caption text-(--danger-ink)"
                                            >
                                                Fora do cardápio: faltam opções
                                                disponíveis em
                                                <Link
                                                    :href="optionGroups()"
                                                    class="underline"
                                                    >Tamanhos e adicionais</Link
                                                >.
                                            </p>
                                        </div>
                                    </div>
                                </td>
                                <td class="t-body-strong px-4 py-3 text-nowrap">
                                    {{ product.price }}
                                </td>
                                <td class="px-4 py-3">
                                    <div class="flex items-center gap-2">
                                        <ToggleSwitch
                                            :checked="product.is_active"
                                            :label="`${product.name} disponível`"
                                            @change="
                                                setAvailable(product, $event)
                                            "
                                        />
                                        <span
                                            v-if="!product.is_active"
                                            class="cd-chip"
                                            >Pausado</span
                                        >
                                    </div>
                                </td>
                                <td class="px-4 py-3">
                                    <MoveButtons
                                        :name="product.name"
                                        :url="
                                            ProductController.move.url(
                                                product.id,
                                            )
                                        "
                                        :is-first="position === 0"
                                        :is-last="
                                            position ===
                                            category.products.length - 1
                                        "
                                    />
                                </td>
                                <td class="px-4 py-3">
                                    <div class="flex justify-end gap-2">
                                        <ProductDialog
                                            :categories="categories"
                                            :option-groups="option_groups"
                                            :category-id="category.id"
                                            :product="product"
                                        >
                                            <button
                                                type="button"
                                                class="cd-btn cd-btn--secondary"
                                                :aria-label="`Editar ${product.name}`"
                                            >
                                                Editar
                                            </button>
                                        </ProductDialog>
                                        <ConfirmDelete
                                            :title="`Excluir ${product.name}?`"
                                            description="O produto sai do cardápio e não pode ser recuperado. Os pedidos antigos não mudam. Se for só por hoje, use o botão Disponível."
                                            :url="
                                                ProductController.destroy.url(
                                                    product.id,
                                                )
                                            "
                                        >
                                            <button
                                                type="button"
                                                class="cd-btn bg-(--danger-bg) text-(--danger-ink)"
                                                :aria-label="`Excluir ${product.name}`"
                                            >
                                                Excluir
                                            </button>
                                        </ConfirmDelete>
                                    </div>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </section>
        </template>
    </div>
</template>
