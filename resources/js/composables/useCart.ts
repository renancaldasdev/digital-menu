import { useLocalStorage } from '@vueuse/core';
import type { CartItem } from '@/types';

const KEY = 'cart:v2';

/** Each store has its own subdomain, and the browser keeps localStorage apart per host. */
export function useCart() {
    return useLocalStorage<CartItem[]>(KEY, [], { initOnMounted: true });
}

/** Works after the page is gone, when the ref above no longer saves. */
export function clearCart() {
    localStorage.removeItem(KEY);
}
