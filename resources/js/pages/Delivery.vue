<script setup lang="ts">
import { Head, router, useForm } from '@inertiajs/vue3';
import { computed } from 'vue';
import {
    destroyZone,
    update,
    updateZone,
} from '@/actions/App/Http/Controllers/DeliveryController';
import CheckoutField from '@/components/CheckoutField.vue';
import ConfirmDelete from '@/components/ConfirmDelete.vue';
import ToggleSwitch from '@/components/ToggleSwitch.vue';
import ZoneDialog from '@/components/ZoneDialog.vue';
import { centsToInput, parseMoney } from '@/lib/cart';
import { edit } from '@/routes/delivery';
import type { PanelZone } from '@/types';

defineOptions({
    layout: { breadcrumbs: [{ title: 'Entrega', href: edit() }] },
});

const props = defineProps<{
    settings: {
        accepts_delivery: boolean;
        accepts_pickup: boolean;
        min_order_cents: number;
        delivery_time_minutes: number | null;
        pickup_time_minutes: number | null;
    };
    zones: PanelZone[];
}>();

const form = useForm({
    accepts_delivery: props.settings.accepts_delivery,
    accepts_pickup: props.settings.accepts_pickup,
    min_order: centsToInput(props.settings.min_order_cents),
    delivery_time_minutes: props.settings.delivery_time_minutes ?? '',
    pickup_time_minutes: props.settings.pickup_time_minutes ?? '',
});
const errors = computed(() => form.errors as Record<string, string>);

function save() {
    form.transform(({ min_order, ...data }) => ({
        ...data,
        // Empty means no minimum.
        min_order_cents: min_order.trim() ? parseMoney(min_order) : 0,
    })).submit(update(), { preserveScroll: true });
}

function setActive(zone: PanelZone, isActive: boolean) {
    router.patch(
        updateZone.url(zone.id),
        { name: zone.name, fee_cents: zone.fee_cents, is_active: isActive },
        { preserveScroll: true },
    );
}
</script>

<template>
    <Head title="Entrega" />

    <div class="flex max-w-4xl flex-1 flex-col gap-6 p-6">
        <header>
            <h1 class="t-display">Entrega</h1>
            <p class="t-body text-ink-muted">
                Como o cliente recebe o pedido e quanto paga por isso.
            </p>
        </header>

        <form
            class="flex flex-col gap-4 rounded-(--radius-xl) border border-line bg-surface p-6"
            novalidate
            @submit.prevent="save"
        >
            <h2 class="t-title">Entrega e retirada</h2>
            <div>
                <label
                    class="t-body flex min-h-(--touch-min) cursor-pointer items-center gap-3"
                >
                    <input
                        v-model="form.accepts_delivery"
                        type="checkbox"
                        class="size-5 accent-(--brand)"
                    />
                    Fazemos entrega
                </label>
                <label
                    class="t-body flex min-h-(--touch-min) cursor-pointer items-center gap-3"
                >
                    <input
                        v-model="form.accepts_pickup"
                        type="checkbox"
                        class="size-5 accent-(--brand)"
                    />
                    O cliente pode retirar na loja
                </label>
                <p
                    v-if="errors.accepts_delivery"
                    class="t-caption text-(--danger-ink)"
                    role="alert"
                >
                    {{ errors.accepts_delivery }}
                </p>
            </div>
            <div class="grid gap-4 md:grid-cols-3">
                <CheckoutField
                    v-slot="field"
                    label="Pedido mínimo (R$)"
                    :error="errors.min_order_cents"
                >
                    <input
                        v-model="form.min_order"
                        v-bind="field"
                        type="text"
                        inputmode="decimal"
                        placeholder="Ex.: 30,00"
                    />
                </CheckoutField>
                <CheckoutField
                    v-slot="field"
                    label="Tempo de entrega (min)"
                    :error="errors.delivery_time_minutes"
                >
                    <input
                        v-model="form.delivery_time_minutes"
                        v-bind="field"
                        type="text"
                        inputmode="numeric"
                        placeholder="Ex.: 45"
                    />
                </CheckoutField>
                <CheckoutField
                    v-slot="field"
                    label="Tempo de retirada (min)"
                    :error="errors.pickup_time_minutes"
                >
                    <input
                        v-model="form.pickup_time_minutes"
                        v-bind="field"
                        type="text"
                        inputmode="numeric"
                        placeholder="Ex.: 25"
                    />
                </CheckoutField>
            </div>
            <button
                type="submit"
                class="cd-btn cd-btn--primary self-start"
                :disabled="form.processing"
            >
                Salvar
            </button>
        </form>

        <section class="flex flex-col gap-4">
            <div class="flex flex-wrap items-center justify-between gap-3">
                <div>
                    <h2 class="t-title">Bairros atendidos</h2>
                    <p class="t-body text-ink-muted">
                        A entrega só aparece para o cliente com pelo menos um
                        bairro ativo.
                    </p>
                </div>
                <ZoneDialog>
                    <button type="button" class="cd-btn cd-btn--secondary">
                        Novo bairro
                    </button>
                </ZoneDialog>
            </div>
            <p
                v-if="zones.length === 0"
                class="t-body rounded-(--radius-xl) border border-line bg-surface p-6 text-ink-muted"
            >
                Nenhum bairro cadastrado. Adicione os bairros onde você entrega.
            </p>
            <ul
                v-else
                class="rounded-(--radius-xl) border border-line bg-surface"
            >
                <li
                    v-for="zone in zones"
                    :key="zone.id"
                    class="flex flex-wrap items-center gap-3 border-b border-line px-4 py-3 last:border-b-0"
                >
                    <ToggleSwitch
                        :checked="zone.is_active"
                        :label="`Entregar em ${zone.name}`"
                        @change="setActive(zone, $event)"
                    />
                    <div class="min-w-0 flex-1">
                        <p class="t-body-strong break-words">{{ zone.name }}</p>
                        <p class="t-caption text-ink-muted">
                            {{ zone.fee_cents ? zone.fee : 'Entrega grátis'
                            }}{{ zone.is_active ? '' : ' · Pausado' }}
                        </p>
                    </div>
                    <ZoneDialog :zone="zone">
                        <button
                            type="button"
                            class="cd-btn cd-btn--secondary"
                            :aria-label="`Editar ${zone.name}`"
                        >
                            Editar
                        </button>
                    </ZoneDialog>
                    <ConfirmDelete
                        :title="`Excluir ${zone.name}?`"
                        description="Os clientes deste bairro não poderão mais pedir entrega. Os pedidos antigos não mudam."
                        :url="destroyZone.url(zone.id)"
                    >
                        <button
                            type="button"
                            class="cd-btn bg-(--danger-bg) text-(--danger-ink)"
                            :aria-label="`Excluir ${zone.name}`"
                        >
                            Excluir
                        </button>
                    </ConfirmDelete>
                </li>
            </ul>
        </section>
    </div>
</template>
