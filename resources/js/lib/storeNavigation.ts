import { router } from '@inertiajs/vue3';

let openedFromMenu = false;

export function markOpenedFromMenu() {
    openedFromMenu = true;
}

/** Going back in the history returns to the same point of the menu. */
export function backToMenu() {
    if (openedFromMenu) {
        window.history.back();
    } else {
        // Opened by a direct link or reloaded.
        router.visit('/', { replace: true });
    }
}

export function smoothScrollTo(element: HTMLElement) {
    const reduced = window.matchMedia('(prefers-reduced-motion: reduce)');

    element.scrollIntoView({ behavior: reduced.matches ? 'auto' : 'smooth' });
}
