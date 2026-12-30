import { describe, expect, it, vi } from 'vite-plus/test';
import { watchPendingOrders } from '@/lib/pendingOrders';

function setup(isConnected = true) {
    const fetchCount = vi.fn<() => Promise<number>>();
    const alert = vi.fn();
    const orders = watchPendingOrders({
        fetchCount,
        isConnected: () => isConnected,
        alert,
    });

    return { fetchCount, alert, ...orders };
}

describe('pending orders', () => {
    it('alerts at once, repeats while an order waits and then stops', async () => {
        const { fetchCount, alert, refresh, tick } = setup();
        fetchCount.mockResolvedValueOnce(1).mockResolvedValueOnce(0);

        await refresh();
        expect(alert).toHaveBeenCalledTimes(1);
        await tick();
        expect(alert).toHaveBeenCalledTimes(2);

        await refresh();
        await tick();
        expect(alert).toHaveBeenCalledTimes(2);
        expect(fetchCount).toHaveBeenCalledTimes(2);
    });

    it('asks the server on every tick while the websocket is down', async () => {
        const { fetchCount, alert, tick } = setup(false);
        fetchCount.mockResolvedValueOnce(0).mockResolvedValueOnce(1);

        await tick();
        expect(alert).not.toHaveBeenCalled();
        await tick();
        expect(alert).toHaveBeenCalledTimes(1);
    });

    it('asks again after a failed request', async () => {
        const { fetchCount, alert, refresh, tick } = setup();
        fetchCount
            .mockRejectedValueOnce(new Error('offline'))
            .mockResolvedValueOnce(1);

        await refresh();
        await tick();
        expect(alert).toHaveBeenCalledTimes(1);
    });

    it('ignores an old answer that arrives late', async () => {
        const { fetchCount, alert, refresh, tick } = setup();
        let answerOld = (_count: number) => {};
        fetchCount
            .mockReturnValueOnce(
                new Promise((resolve) => (answerOld = resolve)),
            )
            .mockResolvedValueOnce(0);

        const old = refresh();
        await refresh();
        answerOld(1);
        await old;
        await tick();
        expect(alert).not.toHaveBeenCalled();
    });
});
