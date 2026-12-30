<script setup lang="ts">
import { router, useHttp, usePage } from '@inertiajs/vue3';
import { Volume2, VolumeX } from '@lucide/vue';
import { useIntervalFn } from '@vueuse/core';
import Echo from 'laravel-echo';
import Pusher from 'pusher-js';
import { onMounted, onUnmounted } from 'vue';
import {
    isSoundOn,
    playAlert,
    prepareSound,
    toggleSound,
} from '@/lib/alertSound';
import { watchPendingOrders } from '@/lib/pendingOrders';
import { pending } from '@/routes/orders';

const props = defineProps<{ storeId: number }>();

const http = useHttp();
const page = usePage();
let echo: Echo<'reverb'> | null = null;

const { refresh, tick } = watchPendingOrders({
    fetchCount: async () =>
        ((await http.submit(pending())) as { count: number }).count,
    isConnected: () => echo?.connectionStatus() === 'connected',
    alert: playAlert,
});

function onOrdersChanged() {
    void refresh();

    // The board is on screen: show the change now instead of on its next poll.
    if (page.component === 'Dashboard') {
        router.reload({ only: ['columns'] });
    }
}

useIntervalFn(() => void tick(), 10000);

onMounted(() => {
    prepareSound();
    void refresh();

    // Without a key there is no websocket, and the interval asks the server.
    if (!import.meta.env.VITE_REVERB_APP_KEY) {
        return;
    }

    const port = Number(import.meta.env.VITE_REVERB_PORT);
    echo = new Echo({
        broadcaster: 'reverb',
        Pusher,
        key: String(import.meta.env.VITE_REVERB_APP_KEY),
        // The websocket answers on the same host as the panel.
        wsHost: window.location.hostname,
        wsPort: port,
        wssPort: port,
        forceTLS: import.meta.env.VITE_REVERB_SCHEME === 'https',
        enabledTransports: ['ws', 'wss'],
    });
    echo.private(`stores.${props.storeId}`)
        .listen('OrdersChanged', onOrdersChanged)
        // Also runs after a reconnection, to catch what arrived meanwhile.
        .subscribed(onOrdersChanged);
});

onUnmounted(() => echo?.disconnect());
</script>

<template>
    <div class="flex items-center gap-3">
        <span v-if="!isSoundOn" class="t-caption text-ink-muted"
            >Ative o som para ouvir novos pedidos</span
        >
        <button
            type="button"
            class="cd-btn cd-btn--secondary"
            :title="isSoundOn ? 'Clique para desligar' : undefined"
            @click="toggleSound"
        >
            <component
                :is="isSoundOn ? Volume2 : VolumeX"
                class="size-5"
                aria-hidden="true"
            />
            {{ isSoundOn ? 'Som ligado' : 'Ativar som' }}
        </button>
    </div>
</template>
