export type MenuProduct = {
    id: number;
    name: string;
    description: string | null;
    price: string;
    image_url: string | null;
};

export type MenuCategory = {
    id: number;
    name: string;
    products: MenuProduct[];
};

export type OrderSummary = {
    public_id: string;
    number: number;
    status: string;
    status_variant: 'success' | 'warning' | 'info' | 'danger';
    meta: string;
    items: string[];
    total: string;
};
