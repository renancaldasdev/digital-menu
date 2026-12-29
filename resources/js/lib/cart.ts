import type {
    CartItem,
    CatalogProduct,
    OptionGroup,
    PublicStore,
} from '@/types';

export const MAX_QUANTITY = 99;

const money = new Intl.NumberFormat('pt-BR', {
    style: 'currency',
    currency: 'BRL',
});

/** 4200 -> "R$ 42,00" */
export function formatMoney(cents: number): string {
    return money.format(cents / 100);
}

/** "100", "100,50" or "R$ 1.000,00" -> cents. Null when it is not a value. */
export function parseMoney(text: string): number | null {
    const value = text.replace(/R\$|\s/g, '');

    if (!/^(\d+|\d{1,3}(\.\d{3})+)(,\d{1,2})?$/.test(value)) {
        return null;
    }

    return Math.round(
        Number(value.replaceAll('.', '').replace(',', '.')) * 100,
    );
}

/** 4200 -> "42,00", to fill an input that parseMoney reads back. */
export function centsToInput(cents: number): string {
    return (cents / 100).toFixed(2).replace('.', ',');
}

export function ruleLabel({
    min_select: min,
    max_select: max,
}: Pick<OptionGroup, 'min_select' | 'max_select'>) {
    if (min === 0) {
        return `Opcional · até ${max}`;
    }

    if (max === 1) {
        return 'Obrigatório';
    }

    if (min === max) {
        return `Obrigatório · escolha ${max}`;
    }

    return min === 1
        ? `Obrigatório · até ${max}`
        : `Obrigatório · de ${min} a ${max}`;
}

export function selectedCount(group: OptionGroup, selected: string[]): number {
    return group.options.filter(({ id }) => selected.includes(id)).length;
}

export function toggleOption(
    group: OptionGroup,
    selected: string[],
    optionId: string,
): string[] {
    if (selected.includes(optionId)) {
        return selected.filter((id) => id !== optionId);
    }

    if (group.max_select === 1) {
        const groupIds = group.options.map(({ id }) => id);

        return [...selected.filter((id) => !groupIds.includes(id)), optionId];
    }

    return selectedCount(group, selected) < group.max_select
        ? [...selected, optionId]
        : selected;
}

export function groupError(
    group: OptionGroup,
    selected: string[],
): string | null {
    if (selectedCount(group, selected) >= group.min_select) {
        return null;
    }

    return group.min_select === 1
        ? 'Escolha 1 opção.'
        : `Escolha pelo menos ${group.min_select} opções.`;
}

export function unitPriceCents(
    product: CatalogProduct,
    selected: string[],
): number {
    return product.option_groups
        .flatMap(({ options }) => options)
        .filter(({ id }) => selected.includes(id))
        .reduce(
            (total, { price_cents }) => total + price_cents,
            product.price_cents,
        );
}

/** Same product, options and notes = same item. */
export function itemKey(item: CartItem): string {
    return JSON.stringify([
        item.product_id,
        item.option_ids.toSorted(),
        item.notes,
    ]);
}

export function addItem(cart: CartItem[], added: CartItem): CartItem[] {
    const key = itemKey(added);

    if (!cart.some((item) => itemKey(item) === key)) {
        return [...cart, added];
    }

    return cart.map((item) =>
        itemKey(item) === key
            ? {
                  ...item,
                  quantity: Math.min(
                      item.quantity + added.quantity,
                      MAX_QUANTITY,
                  ),
              }
            : item,
    );
}

function isAvailable(item: CartItem, product: CatalogProduct): boolean {
    const counts = product.option_groups.map((group) => ({
        group,
        count: selectedCount(group, item.option_ids),
    }));

    return (
        // Also false when an option is repeated or no longer exists.
        counts.reduce((total, { count }) => total + count, 0) ===
            item.option_ids.length &&
        counts.every(
            ({ group, count }) =>
                count >= group.min_select && count <= group.max_select,
        )
    );
}

/** Cart items with the names and prices of the current catalog. */
export function cartLines(cart: CartItem[], products: CatalogProduct[]) {
    return cart.map((item) => {
        const product = products.find(({ id }) => id === item.product_id);

        if (!product || !isAvailable(item, product)) {
            return {
                key: itemKey(item),
                item,
                name: product?.name ?? item.name,
                is_available: false,
                options: '',
                total_cents: 0,
            };
        }

        return {
            key: itemKey(item),
            item,
            name: product.name,
            is_available: true,
            options: product.option_groups
                .flatMap(({ options }) => options)
                .filter(({ id }) => item.option_ids.includes(id))
                .map(({ name }) => name)
                .join(' · '),
            total_cents:
                unitPriceCents(product, item.option_ids) * item.quantity,
        };
    });
}

export function subtotalCents(lines: { total_cents: number }[]): number {
    return lines.reduce((total, { total_cents }) => total + total_cents, 0);
}

/** Why this cart cannot become an order yet. The server checks everything again. */
export function orderBlocker(
    lines: { is_available: boolean; total_cents: number }[],
    store: PublicStore,
): string | null {
    if (lines.length === 0) {
        return 'Seu carrinho está vazio. Escolha um produto no cardápio.';
    }

    if (!store.is_open) {
        return `Loja fechada agora. ${store.opens_label ? `${store.opens_label}. ` : ''}Seu carrinho continua salvo.`;
    }

    if (lines.some(({ is_available }) => !is_available)) {
        return 'Remova os itens indisponíveis para continuar.';
    }

    const missing = store.min_order_cents - subtotalCents(lines);

    return missing > 0
        ? `Faltam ${formatMoney(missing)} para o pedido mínimo de ${formatMoney(store.min_order_cents)}.`
        : null;
}
