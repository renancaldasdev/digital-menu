/** Sent to every public page of the store. */
export type PublicStore = {
    name: string;
    brand_color: string | null;
    is_open: boolean;
    /** "Abre hoje às 18h", only when closed by the business hours. */
    opens_label: string | null;
    is_demo: boolean;
    min_order_cents: number;
};

export type OptionGroup = {
    id: string;
    name: string;
    min_select: number;
    max_select: number;
    options: { id: string; name: string; price_cents: number }[];
};

export type CatalogProduct = {
    id: string;
    name: string;
    description: string | null;
    price: string;
    price_cents: number;
    image_url: string | null;
    option_groups: OptionGroup[];
};

export type MenuCategory = {
    id: string;
    name: string;
    products: CatalogProduct[];
};

/** Saved in the browser. Never holds prices: they come from the current catalog. */
export type CartItem = {
    product_id: string;
    /** Only used to name an item that left the menu. */
    name: string;
    option_ids: string[];
    quantity: number;
    notes: string;
};

export type OrderSummary = {
    public_id: string;
    number: number;
    status: string;
    status_variant: 'success' | 'warning' | 'info' | 'danger';
    meta: string;
    items: string[];
    details: string[];
    total: string;
    action: { status: string; label: string } | null;
    /** Null when the order can no longer be cancelled. */
    cancel_label: string | null;
};

export type PanelProduct = {
    id: string;
    category_id: string;
    name: string;
    description: string | null;
    price: string;
    price_cents: number;
    image_url: string | null;
    is_active: boolean;
    /** False when a required option group has too few active options. */
    can_be_ordered: boolean;
    option_groups: { id: string; name: string }[];
};

export type PanelCategory = {
    id: string;
    name: string;
    is_active: boolean;
    products: PanelProduct[];
};

export type PanelZone = {
    id: string;
    name: string;
    fee: string;
    fee_cents: number;
    is_active: boolean;
};

export type PanelOptionGroup = {
    id: string;
    name: string;
    min_select: number;
    max_select: number;
    can_be_fulfilled: boolean;
    options: {
        id: string;
        name: string;
        price: string;
        price_cents: number;
        is_active: boolean;
    }[];
    product_ids: string[];
};

/** Products that can use an option group. */
export type LinkableCategory = {
    id: string;
    name: string;
    products: { id: string; name: string; price_cents: number }[];
};

/** Option group that a product can use. */
export type LinkableOptionGroup = {
    id: string;
    name: string;
    min_select: number;
    max_select: number;
    options: string[];
};
