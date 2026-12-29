/** Sent to every public page of the store. */
export type PublicStore = {
    name: string;
    brand_color: string | null;
    is_open: boolean;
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
