import { describe, expect, it } from 'vite-plus/test';
import {
    addItem,
    cartLines,
    centsToInput,
    groupError,
    orderBlocker,
    parseMoney,
    ruleLabel,
    subtotalCents,
    toggleOption,
} from '@/lib/cart';
import type { CartItem, CatalogProduct, OptionGroup } from '@/types';

const group = (
    id: number,
    min_select: number,
    max_select: number,
    prices: number[],
): OptionGroup => ({
    id: String(id),
    name: `Grupo ${id}`,
    min_select,
    max_select,
    options: prices.map((price_cents, index) => ({
        id: String(id * 10 + index),
        name: `Opção ${id * 10 + index}`,
        price_cents,
    })),
});

const size = group(1, 1, 1, [0, 1200]);
const edge = group(2, 0, 1, [800, 900]);
const extras = group(3, 0, 2, [600, 700, 500]);

const pizza: CatalogProduct = {
    id: '7',
    name: 'Margherita',
    description: null,
    price: 'a partir de R$ 42,00',
    price_cents: 4200,
    image_url: null,
    option_groups: [size, edge, extras],
};

const item = (changes: Partial<CartItem> = {}): CartItem => ({
    product_id: '7',
    name: 'Margherita',
    option_ids: ['10'],
    quantity: 1,
    notes: '',
    ...changes,
});

describe('option limits', () => {
    it('swaps the option of a single choice group', () => {
        expect(toggleOption(size, ['10', '30'], '11')).toEqual(['30', '11']);
    });

    it('lets an optional single choice be cleared', () => {
        expect(toggleOption(edge, ['10', '20'], '20')).toEqual(['10']);
    });

    it('ignores options above the maximum', () => {
        expect(toggleOption(extras, ['30', '31'], '32')).toEqual(['30', '31']);
    });

    it('reports a group below its minimum', () => {
        expect(groupError(size, ['30'])).toBe('Escolha 1 opção.');
        expect(groupError(group(4, 2, 3, [0, 0, 0]), ['40'])).toBe(
            'Escolha pelo menos 2 opções.',
        );
        expect(groupError(size, ['10'])).toBeNull();
        expect(groupError(edge, [])).toBeNull();
    });

    it.each([
        [1, 1, 'Obrigatório'],
        [2, 2, 'Obrigatório · escolha 2'],
        [1, 3, 'Obrigatório · até 3'],
        [2, 3, 'Obrigatório · de 2 a 3'],
        [0, 3, 'Opcional · até 3'],
    ])('describes min %i and max %i', (min, max, label) => {
        expect(ruleLabel(group(1, min, max, [0]))).toBe(label);
    });
});

describe('cart', () => {
    it('merges equal items and keeps different ones apart', () => {
        const cart = addItem([item({ option_ids: ['10', '30'] })], {
            ...item({ option_ids: ['30', '10'], quantity: 2 }),
        });

        expect(cart).toHaveLength(1);
        expect(cart[0].quantity).toBe(3);
        expect(addItem(cart, item({ option_ids: ['11'] }))).toHaveLength(2);
        expect(
            addItem(
                cart,
                item({ option_ids: ['10', '30'], notes: 'sem cebola' }),
            ),
        ).toHaveLength(2);
    });

    it('caps the quantity at 99', () => {
        expect(
            addItem([item({ quantity: 98 })], item({ quantity: 5 }))[0]
                .quantity,
        ).toBe(99);
    });

    it('uses the current catalog prices', () => {
        const lines = cartLines(
            [item({ option_ids: ['11', '20'], quantity: 2 })],
            [pizza],
        );

        expect(lines[0].total_cents).toBe((4200 + 1200 + 800) * 2);
        expect(subtotalCents(lines)).toBe(12400);
    });

    it.each([
        ['the product left the menu', item({ product_id: '99' })],
        ['an option left the menu', item({ option_ids: ['10', '999'] })],
        ['a required choice is missing', item({ option_ids: [] })],
        [
            'a group is above its maximum',
            item({ option_ids: ['10', '20', '21'] }),
        ],
        ['an option is repeated', item({ option_ids: ['10', '30', '30'] })],
    ])('keeps the item out of the subtotal when %s', (_, unavailable) => {
        const lines = cartLines([unavailable, item()], [pizza]);

        expect(lines[0].is_available).toBe(false);
        expect(subtotalCents(lines)).toBe(4200);
    });

    it.each([
        ['100', 10000],
        ['100,5', 10050],
        ['R$ 1.000,00', 100000],
        ['100.50', null],
        ['abc', null],
        ['', null],
    ])('reads "%s" as %s cents', (text, cents) => {
        expect(parseMoney(text)).toBe(cents);
    });

    it.each([0, 5, 4200, 123456])('fills an input with %s cents', (cents) => {
        expect(parseMoney(centsToInput(cents))).toBe(cents);
    });

    it('tells why the order cannot be sent', () => {
        const store = {
            name: 'Loja',
            brand_color: null,
            is_open: true,
            opens_label: null,
            is_demo: false,
            min_order_cents: 5000,
        };
        const lines = (cart: CartItem[]) => cartLines(cart, [pizza]);

        expect(orderBlocker([], store)).toContain('vazio');
        expect(orderBlocker(lines([item()]), store)).toContain('mínimo');
        expect(orderBlocker(lines([item({ quantity: 2 })]), store)).toBeNull();
        expect(
            orderBlocker(lines([item({ quantity: 2 })]), {
                ...store,
                is_open: false,
            }),
        ).toContain('fechada');
        expect(
            orderBlocker(
                lines([item({ quantity: 2 }), item({ product_id: '99' })]),
                store,
            ),
        ).toContain('indisponíveis');
    });
});
