type Options = {
    fetchCount: () => Promise<number>;
    isConnected: () => boolean;
    alert: () => void;
};

/** Decides when to alert: at once for a new order, and on every tick while any order waits. */
export function watchPendingOrders({
    fetchCount,
    isConnected,
    alert,
}: Options) {
    let count = 0;
    let latest = 0;
    let isStale = true;

    async function refresh(): Promise<void> {
        const request = ++latest;
        isStale = true;

        try {
            const current = await fetchCount();

            // A slow old answer must not replace a newer one.
            if (request !== latest) {
                return;
            }

            const hasNewOrder = current > count;
            count = current;
            isStale = false;

            if (hasNewOrder) {
                alert();
            }
        } catch {
            // Still stale: the next tick asks again.
        }
    }

    /** Without the websocket, every tick asks the server, so no order is lost. */
    async function tick(): Promise<void> {
        const before = count;

        if (isStale || !isConnected()) {
            await refresh();
        }

        // A new order has already alerted in refresh().
        if (count > 0 && count <= before) {
            alert();
        }
    }

    return { refresh, tick };
}
