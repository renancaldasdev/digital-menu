<script setup lang="ts">
import { router, usePage } from '@inertiajs/vue3';
import { computed, ref } from 'vue';
import StoreStatusController from '@/actions/App/Http/Controllers/StoreStatusController';
import ToggleSwitch from '@/components/ToggleSwitch.vue';

const page = usePage();
const store = computed(() => page.props.store);
const processing = ref(false);

const label = computed(() => {
    if (!store.value?.is_open) {
        return 'Loja fechada';
    }

    return store.value.is_open_now ? 'Loja aberta' : 'Fora do horário';
});

const hint = computed(() => {
    if (!store.value?.is_open) {
        return 'Não recebe pedidos';
    }

    return (
        store.value.missing_to_sell ??
        (store.value.is_open_now
            ? 'Recebendo pedidos'
            : (store.value.opens_label ?? 'Não recebe pedidos'))
    );
});

function change(isOpen: boolean) {
    router.patch(
        StoreStatusController.url(),
        { is_open: isOpen },
        {
            preserveScroll: true,
            preserveState: true,
            onStart: () => (processing.value = true),
            onFinish: () => (processing.value = false),
        },
    );
}
</script>

<template>
    <div
        v-if="store"
        class="flex items-center justify-between gap-2 rounded-(--radius-md) border border-line bg-canvas p-3 group-data-[collapsible=icon]:border-0 group-data-[collapsible=icon]:p-0"
    >
        <div class="min-w-0 group-data-[collapsible=icon]:hidden">
            <p class="t-label">{{ label }}</p>
            <p
                class="t-caption"
                :class="
                    store.missing_to_sell
                        ? 'text-(--danger-ink)'
                        : 'text-ink-muted'
                "
            >
                {{ hint }}
            </p>
        </div>
        <ToggleSwitch
            :checked="store.is_open"
            label="Loja aberta"
            :disabled="processing"
            @change="change"
        />
    </div>
</template>
